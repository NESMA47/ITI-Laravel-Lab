@extends('layouts.app')

@section('content')

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-900">All Posts</h1>
    <a href="/posts/create" class="inline-block border-2 border-black bg-yellow-300 px-6 py-2 text-sm font-bold text-black shadow-[4px_4px_0_0] shadow-black hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-none transition-all">
      + Create New Post
    </a>
</div>

<table class="table table-striped">
    <thead>
        <tr>
            <th>Title</th>
            <th>Description</th>
            <th>View Old</th>
            <th>View (Ajax)</th>
            <th>Edit</th>
            <th>Delete</th>
            <th>Restore</th>
        </tr>
    </thead>
    <tbody>
        @foreach($posts as $post)
        <tr>
            <td>{{ $post['title'] }}</td>
            <td>{{ $post['description'] }}</td>
            
            <td><a href="/posts/show/{{ $post['id'] }}" class="btn btn-primary">Show Old</a></td>

            <td>
                <view-ajax :id="{{ $post['id'] }}"></view-ajax>
            </td>

            <td><a href="/posts/{{ $post['id'] }}/edit" class="btn btn-warning">Edit</a></td>
            
            <td>
                <button 
                    onclick="document.getElementById('confirm-{{ $post->id }}').classList.remove('hidden')" 
                    class="border-2 border-black bg-red-100 px-3 py-1 text-sm font-bold text-red-900 shadow-[2px_2px_0_0] shadow-black hover:bg-red-200">
                    Delete
                </button>

                <div id="confirm-{{ $post->id }}" class="hidden fixed inset-0 flex items-center justify-center bg-black/60 backdrop-blur-sm z-[9999]">
                    <div class="border-4 border-black bg-white p-8 shadow-[10px_10px_0_0_rgba(0,0,0,1)] max-w-sm w-full mx-4 text-center">
                        <strong class="block text-xl font-black mb-4 uppercase">Confirm Delete</strong>
                        <p class="mb-6 font-medium">Are you sure you want to delete this post?</p>
                        
                        <div class="flex gap-4 justify-center">
                            <form action="/posts/{{ $post->id }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="border-2 border-black bg-red-600 px-4 py-2 font-bold text-white shadow-[4px_4px_0_0_rgba(0,0,0,1)] active:translate-y-1 active:shadow-none">
                                    Yes, Delete
                                </button>
                            </form>

                            <button 
                                onclick="document.getElementById('confirm-{{ $post->id }}').classList.add('hidden')" 
                                class="border-2 border-black bg-gray-200 px-4 py-2 font-bold shadow-[4px_4px_0_0_rgba(0,0,0,1)] active:translate-y-1 active:shadow-none">
                                No, Cancel
                            </button>
                        </div>
                    </div>
                </div>
            </td>

            <td>
                @if($post->trashed())
                    <form action="/posts/{{$post->id}}/restore" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="border-2 border-black bg-green-300 px-3 py-1 text-xs font-bold shadow-[2px_2px_0_0] shadow-black hover:bg-green-400">
                            Restore
                        </button>
                    </form>
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="mt-6">
    {{$posts->links()}}
</div>
@endsection