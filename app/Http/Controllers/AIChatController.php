<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use OpenAI;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AIChatController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $conversations = $user->conversations()->latest()->get();

        $activeConversation = null;
        if ($request->filled('conversation')) {
            $activeConversation = $user->conversations()
                ->with('messages')
                ->find($request->integer('conversation'));
        }

        if (! $request->boolean('new') && ! $activeConversation && $conversations->isNotEmpty()) {
            $activeConversation = $user->conversations()
                ->with('messages')
                ->find($conversations->first()->id);
        }

        return view('chat', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'history' => $activeConversation?->messages ?? collect(),
            'selectedProvider' => old('provider', $activeConversation?->provider ?? 'openai'),
        ]);
    }

    public function send(Request $request)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'provider' => ['required', 'in:openai,ollama,huggingface'],
            'conversation_id' => ['nullable', 'integer'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $user = $request->user();
        $conversation = null;

        if (! empty($validated['conversation_id'])) {
            $conversation = $user->conversations()->find($validated['conversation_id']);
        }

        if (! $conversation) {
            $conversation = $user->conversations()->create([
                'title' => Str::limit($validated['message'], 60),
                'provider' => $validated['provider'],
            ]);
        } else {
            $conversation->update(['provider' => $validated['provider']]);
        }

        $conversation->messages()->create([
            'role' => 'user',
            'content' => $validated['message'],
        ]);

        $history = $conversation->messages()
            ->orderBy('id')
            ->get(['role', 'content'])
            ->map(fn ($message) => [
                'role' => $message->role,
                'content' => $message->content,
            ])->all();

        try {
            if (in_array($validated['provider'], ['openai', 'ollama'], true)) {
                return $this->streamProviderResponse(
                    $validated['provider'],
                    $history,
                    $conversation->id
                );
            }

            $assistantReply = $this->sendToHuggingFace(
                $history,
                $request->hasFile('image'),
                $request->file('image')
            );

            if ($assistantReply === '') {
                $assistantReply = 'I could not generate a response. Please try again.';
            }

            $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $assistantReply,
            ]);

            $conversation->touch();
        } catch (\Throwable $e) {
            $providerLabel = match ($validated['provider']) {
                'ollama' => 'Ollama',
                'huggingface' => 'Hugging Face',
                default => 'OpenAI',
            };

            return redirect()->route('chat.index', ['conversation' => $conversation->id])
                ->withErrors(['message' => 'Failed to contact '.$providerLabel.': '.$e->getMessage()])
                ->withInput();
        }

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'reply' => $assistantReply,
                'conversation_id' => $conversation->id,
            ]);
        }

        return redirect()->route('chat.index', ['conversation' => $conversation->id]);
    }

    public function clear(Request $request): RedirectResponse
    {
        $conversationId = $request->integer('conversation_id');
        $conversation = $request->user()->conversations()->find($conversationId);

        if ($conversation) {
            $conversation->delete();
        }

        return redirect()->route('chat.index')->with('status', 'Conversation deleted.');
    }

    private function sendToOpenAI(array $history): string
    {
        $apiKey = config('services.openai.api_key');

        if (blank($apiKey)) {
            throw new \RuntimeException('OPENAI_API_KEY is not configured.');
        }

        $client = OpenAI::client($apiKey);
        $response = $client->chat()->create([
            'model' => config('services.openai.model', 'gpt-4o-mini'),
            'messages' => $history,
        ]);

        return trim($response->choices[0]->message->content ?? '');
    }

    private function streamProviderResponse(string $provider, array $history, int $conversationId): StreamedResponse
    {
        return response()->stream(function () use ($provider, $history, $conversationId): void {
            $assistantReply = '';

            try {
                $chunks = $provider === 'ollama'
                    ? $this->streamOllamaChunks($history)
                    : $this->streamOpenAIChunks($history);

                foreach ($chunks as $chunk) {
                    if ($chunk === '') {
                        continue;
                    }

                    $assistantReply .= $chunk;
                    echo $chunk;
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }
            } catch (\Throwable $e) {
                echo "\n[[ERROR]]".$e->getMessage();
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
                return;
            }

            if (trim($assistantReply) === '') {
                $assistantReply = 'I could not generate a response. Please try again.';
            }

            $conversation = auth()->user()?->conversations()->find($conversationId);
            if ($conversation) {
                $conversation->messages()->create([
                    'role' => 'assistant',
                    'content' => $assistantReply,
                ]);
                $conversation->touch();
            }
        }, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'X-Conversation-Id' => (string) $conversationId,
        ]);
    }

    private function streamOpenAIChunks(array $history): \Generator
    {
        $apiKey = config('services.openai.api_key');

        if (blank($apiKey)) {
            throw new \RuntimeException('OPENAI_API_KEY is not configured.');
        }

        $client = OpenAI::client($apiKey);
        $stream = $client->chat()->createStreamed([
            'model' => config('services.openai.model', 'gpt-4o-mini'),
            'messages' => $history,
            'stream' => true,
        ]);

        foreach ($stream as $response) {
            yield $response->choices[0]->delta->content ?? '';
        }
    }

    private function streamOllamaChunks(array $history): \Generator
    {
        $messages = array_map(static function (array $message): array {
            return [
                'role' => $message['role'],
                'content' => $message['content'],
            ];
        }, $history);

        $response = Http::timeout(120)
            ->withOptions(['stream' => true])
            ->post('http://localhost:11434/api/chat', [
                'model' => 'llama3.2:1b',
                'messages' => $messages,
                'stream' => true,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Ollama request failed with status '.$response->status().'.');
        }

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';

        while (! $body->eof()) {
            $buffer .= $body->read(1024);

            while (($newlinePos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newlinePos));
                $buffer = substr($buffer, $newlinePos + 1);

                if ($line === '') {
                    continue;
                }

                $payload = json_decode($line, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    continue;
                }

                yield $payload['message']['content'] ?? '';
            }
        }
    }

    private function sendToOllama(array $history): string
    {
        $messages = array_map(static function (array $message): array {
            return [
                'role' => $message['role'],
                'content' => $message['content'],
            ];
        }, $history);

        $response = Http::timeout(120)->post('http://localhost:11434/api/chat', [
            'model' => 'llama3.2:1b',
            'messages' => $messages,
            'stream' => false,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Ollama request failed with status '.$response->status().'.');
        }

        $responseData = $response->json();

        return trim((string) ($responseData['message']['content'] ?? ''));
    }

    private function sendToHuggingFace(array $history, bool $hasImage, ?UploadedFile $image): string
    {
        $apiKey = config('services.huggingface.key');
        if (blank($apiKey)) {
            throw new \RuntimeException('HUGGINGFACE_API_KEY is not configured.');
        }

        $imageUrl = 'https://api-inference.huggingface.co/models/Salesforce/blip-image-captioning-large';
        $textUrl = 'https://api-inference.huggingface.co/models/mistralai/Mistral-7B-Instruct-v0.3';

        $messages = array_map(static function (array $message): array {
            return [
                'role' => $message['role'],
                'content' => $message['content'],
            ];
        }, $history);

        $historyText = collect($messages)
            ->map(function (array $message): string {
                $speaker = $message['role'] === 'assistant' ? 'Assistant' : 'User';

                return $speaker.': '.$message['content'];
            })
            ->implode("\n");

        $requestBuilder = Http::timeout(120)
            ->acceptJson()
            ->withHeaders([
                'Authorization' => 'Bearer '.$apiKey,
            ]);

        if ($hasImage && $image) {
            $binaryData = file_get_contents($image->getRealPath());
            if ($binaryData === false) {
                throw new \RuntimeException('Failed to read uploaded image.');
            }

            $response = $requestBuilder
                ->withHeaders(['Content-Type' => $image->getMimeType() ?: 'application/octet-stream'])
                ->withBody($binaryData, $image->getMimeType() ?: 'application/octet-stream')
                ->post($imageUrl);
        } else {
            $response = $requestBuilder->post($textUrl, [
                'inputs' => $historyText,
                // Keep role/content history explicit for endpoints that support chat payloads.
                'messages' => $messages,
                'parameters' => [
                    'max_new_tokens' => 300,
                    'return_full_text' => false,
                ],
            ]);
        }

        if (! $response->successful()) {
            throw new \RuntimeException('Hugging Face request failed with status '.$response->status().'.');
        }

        $responseData = $response->json();

        $reply = '';
        if (is_array($responseData)) {
            $reply = $responseData['generated_text']
                ?? $responseData['content']
                ?? $responseData[0]['generated_text']
                ?? $responseData[0]['content']
                ?? '';
        }

        return trim((string) $reply);
    }
}
