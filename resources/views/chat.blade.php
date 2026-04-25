@extends('layouts.app')

@section('title', 'AI Chat')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Conversations</span>
                <a href="{{ route('chat.index', ['new' => 1]) }}" class="btn btn-sm btn-outline-primary">New</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($conversations as $conversation)
                    <a href="{{ route('chat.index', ['conversation' => $conversation->id]) }}"
                       class="list-group-item list-group-item-action {{ $activeConversation && $activeConversation->id === $conversation->id ? 'active' : '' }}">
                        <div class="fw-semibold">{{ $conversation->title ?: 'Untitled conversation' }}</div>
                        <small class="{{ $activeConversation && $activeConversation->id === $conversation->id ? 'text-white-50' : 'text-muted' }}">
                            {{ strtoupper($conversation->provider) }} - {{ $conversation->updated_at->diffForHumans() }}
                        </small>
                    </a>
                @empty
                    <div class="list-group-item text-muted">No conversations yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0">AI Chat</h2>
            @if($activeConversation)
                <form action="{{ route('chat.clear') }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="conversation_id" value="{{ $activeConversation->id }}">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete Conversation</button>
                </form>
            @endif
        </div>

        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card mb-3">
            <div id="chat-history" class="card-body" style="max-height: 420px; overflow-y: auto;">
                @forelse($history as $message)
                    <div class="mb-3">
                        <span class="badge {{ $message->role === 'user' ? 'text-bg-primary' : 'text-bg-secondary' }}">
                            {{ $message->role === 'user' ? 'You' : 'Assistant' }}
                        </span>
                        <p class="mt-2 mb-0">{{ $message->content }}</p>
                    </div>
                @empty
                    <p class="text-muted mb-0">No messages yet. Start the conversation below.</p>
                @endforelse
            </div>
        </div>

        <form id="chat-form" action="{{ route('chat.send') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($activeConversation)
                <input id="conversation-id" type="hidden" name="conversation_id" value="{{ $activeConversation->id }}">
            @else
                <input id="conversation-id" type="hidden" name="conversation_id" value="">
            @endif
            <div class="mb-3">
                <label for="provider" class="form-label">Provider</label>
                <select id="provider" name="provider" class="form-select" required>
                    <option value="openai" {{ old('provider', $selectedProvider) === 'openai' ? 'selected' : '' }}>OpenAI</option>
                    <option value="ollama" {{ old('provider', $selectedProvider) === 'ollama' ? 'selected' : '' }}>Ollama</option>
                    <option value="huggingface" {{ old('provider', $selectedProvider) === 'huggingface' ? 'selected' : '' }}>Hugging Face</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="message" class="form-label">Your Message</label>
                <textarea
                    id="message"
                    name="message"
                    rows="4"
                    class="form-control"
                    placeholder="Type your prompt..."
                    required
                >{{ old('message') }}</textarea>
            </div>
            <div class="mb-3">
                <label for="image" class="form-label">Image (optional)</label>
                <input
                    id="image"
                    name="image"
                    type="file"
                    accept="image/*"
                    class="form-control"
                >
                <div class="form-text">
                    For Hugging Face, upload an image to get a caption from the model.
                </div>
            </div>
            <button id="send-button" type="submit" class="btn btn-dark">Send</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('chat-form');
    const history = document.getElementById('chat-history');
    const sendButton = document.getElementById('send-button');
    const messageInput = document.getElementById('message');
    const conversationIdInput = document.getElementById('conversation-id');

    if (!form || !history || !sendButton || !messageInput) return;

    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const prompt = messageInput.value.trim();
        if (!prompt) return;

        const formData = new FormData(form);
        const provider = formData.get('provider');
        const csrfToken = form.querySelector('input[name="_token"]')?.value || '';

        const userBlock = document.createElement('div');
        userBlock.className = 'mb-3';
        userBlock.innerHTML = '<span class="badge text-bg-primary">You</span><p class="mt-2 mb-0">'
            + escapeHtml(prompt) + '</p>';
        history.appendChild(userBlock);

        const aiBlock = document.createElement('div');
        aiBlock.className = 'mb-3';
        aiBlock.innerHTML = '<span class="badge text-bg-secondary">Assistant</span><p class="mt-2 mb-0" id="live-assistant"></p>';
        history.appendChild(aiBlock);

        const liveAssistant = aiBlock.querySelector('#live-assistant');
        let fullReply = '';

        sendButton.disabled = true;
        sendButton.textContent = 'Typing...';
        history.scrollTop = history.scrollHeight;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'text/plain, application/json'
                },
                body: formData
            });

            const newConversationId = response.headers.get('X-Conversation-Id');
            if (newConversationId && conversationIdInput) {
                conversationIdInput.value = newConversationId;
            }

            if (provider === 'huggingface') {
                const payload = await response.json();
                fullReply = payload.reply || '';
                if (payload.conversation_id && conversationIdInput) {
                    conversationIdInput.value = payload.conversation_id;
                }
                liveAssistant.textContent = fullReply || 'I could not generate a response. Please try again.';
            } else {
                const reader = response.body.getReader();
                const decoder = new TextDecoder();

                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;

                    const chunk = decoder.decode(value, { stream: true });
                    if (!chunk) continue;

                    if (chunk.includes('[[ERROR]]')) {
                        const errorText = chunk.split('[[ERROR]]').pop();
                        throw new Error(errorText || 'Streaming failed.');
                    }

                    fullReply += chunk;
                    liveAssistant.textContent = fullReply;
                    history.scrollTop = history.scrollHeight;
                }
            }

            form.querySelector('input[name="image"]').value = '';
            messageInput.value = '';
            history.scrollTop = history.scrollHeight;
        } catch (error) {
            liveAssistant.textContent = 'Error: ' + (error.message || 'Failed to stream response.');
        } finally {
            sendButton.disabled = false;
            sendButton.textContent = 'Send';
        }
    });
});
</script>
@endsection
