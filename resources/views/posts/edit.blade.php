@extends('layouts.app')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>

@if($errors->any())
    <div class="mx-auto max-w-md bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mt-10" role="alert">
        <strong class="font-bold">Error!</strong>
        <span class="block sm:inline">Please fix the following issues:</span>
        <ul class="mt-2 list-disc list-inside">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="/posts/{{$post->id}}" enctype="multipart/form-data" class="mx-auto max-w-md space-y-4 rounded-lg border border-gray-300 bg-white p-6 shadow-sm mt-10">
  @csrf 
  @method('PUT')

  <div class="mb-4">
      <label class="block text-sm font-medium text-gray-900 mb-2">Current Image:</label>
      @if($post->image)
          <img src="{{ asset('storage/' . $post->image) }}" width="150" class="mb-2 border-2 border-black rounded shadow-sm">
      @endif
      
      <input type="file" name="image" class="mt-1 w-full rounded-lg border-gray-300 p-2 border focus:border-indigo-500 focus:outline-none file:mr-4 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-sm file:bg-indigo-50 file:text-indigo-700">
  </div>

  <div>
    <label class="block text-sm font-medium text-gray-900" for="title">Title</label>
    <input 
      class="mt-1 w-full rounded-lg border-gray-300 p-2 border focus:border-indigo-500 focus:outline-none" 
      id="title" 
      name="title" 
      type="text" 
      value="{{ old('title', $post->title) }}"
      placeholder="Enter post title"
      required
    >
  </div>

  <div>
    <label class="block text-sm font-medium text-gray-900" for="description">Description</label>
    <textarea 
      class="mt-1 w-full rounded-lg border-gray-300 p-2 border focus:border-indigo-500 focus:outline-none" 
      id="description" 
      name="description" 
      rows="4"
      placeholder="Enter description"
      required
    >{{ old('description', $post->description) }}</textarea>
  </div>

  <button 
    class="block w-full rounded-lg bg-indigo-600 px-12 py-3 text-sm font-medium text-white transition-colors hover:bg-indigo-700 font-bold" 
    type="submit">
    Update Post
  </button>
</form>
@endsection