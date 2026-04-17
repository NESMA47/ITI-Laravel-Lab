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