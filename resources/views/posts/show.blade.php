@extends('layouts.app')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>

<div class="flex justify-center mt-10">
  <article class="rounded-xl border border-gray-100 bg-white p-4 shadow-md sm:p-6 lg:p-8 w-full max-w-lg">
    <div class="flex items-start sm:gap-8">
      <div>
        <strong class="rounded border border-indigo-500 bg-indigo-500 px-3 py-1.5 text-[10px] font-medium text-white">
          Post Details
        </strong>
        <div class="mb-6">
    @if($post->image)
        <img src="{{ asset('storage/' . $post->image) }}" 
             alt="{{ $post->title }}" 
             class="w-full max-w-2xl border-4 border-black shadow-[8px_8px_0_0_rgba(0,0,0,1)]">
    @endif
</div>

        <h3 class="mt-4 text-lg font-medium sm:text-xl">
          <p class="hover:underline">{{ $post->title }}</p>
        </h3>

        <p class="mt-1 text-sm text-gray-700">
          {{ $post->description }}
        </p>
        <p class="text-xs text-gray-500">
          {{ $post->created_at->diffForHumans() }}
          {{ $post->created_at->format('d M Y') }}
        </p>
         
        <p><strong>Post Creator:</strong> {{ $post->user->name }}</p>
          <div class="mt-4">
            <h4 class="text-md font-semibold">Comments:</h4>
            @foreach($post->comments as $comment)
                <div class="border-t border-gray-200 mt-2 pt-2">
                    <p>{{ $comment->body }}</p>
                    <p class="text-xs text-gray-500">By {{ $comment->user->name }} - {{ $comment->created_at->diffForHumans() }}</p>
                </div>
            @endforeach
          </div>
          @auth
    <form action="{{ route('posts.comments.store', $post->id) }}" method="POST" class="mt-4">
        @csrf
        <div class="mb-3">
            <label class="form-label">Add a Comment:</label>
            <textarea name="body" class="form-control" rows="3"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Submit Comment</button>
    </form>
@else
    <div class="alert alert-info mt-4">
        Please <a href="{{ route('login') }}">login</a> to add a comment.
    </div>
@endauth
        <div class="mt-4 sm:flex sm:items-center sm:gap-2">
          <a href="{{ route('posts.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
            &larr; Back to All Posts
          </a>
        </div>
      </div>
    </div>
  </article>
</div>
@endsection