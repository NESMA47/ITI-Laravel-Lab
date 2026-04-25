@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold text-dark">All Posts</h1>
  @can('is-admin')
    <a href="{{ route('posts.create') }}" class="btn btn-warning fw-bold border border-2 border-dark shadow-sm">
      + Create New Post
    </a>
    @endcan
</div>

<div class="table-responsive">
    <table class="table table-striped table-bordered align-middle">
        <thead class="table-dark">
            <tr>
                <th>Title</th>
                <th>Description</th>
                <th>Actions</th>
                <th style="width: 150px;">Slug</th>
                <th style="width: 100px;">Image</th>
            </tr>
        </thead>
       <tbody>
    @foreach($posts as $post)
    <tr>
        <td>{{ $post->title }}</td>
        <td>{{ Str::limit($post->description, 50) }}</td>
        <td>
            <div class="d-flex gap-2">
                <a href="{{ route('posts.show', $post->id) }}" class="btn btn-primary btn-sm">Show</a>

                @can('update', $post)
                    <a href="{{ route('posts.edit', $post->id) }}" class="btn btn-warning btn-sm">Edit</a>
                @endcan

                @can('delete', $post)
                    <form id="delete-form-{{ $post->id }}" action="{{ route('posts.destroy', $post->id) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete({{ $post->id }})">
                            Delete
                        </button>
                    </form>
                @endcan
            </div>
        </td>
        <td>{{ $post->slug }}</td>
        <td>
            @if($post->image)
                <img src="{{ asset('storage/' . $post->image) }}" 
                     alt="Post Image" 
                     style="width: 80px; height: 80px; object-fit: cover;" 
                     class="border-2 border-black shadow-[2px_2px_0_0_rgba(0,0,0,1)]">
            @else
                <span class="text-gray-400">No Image</span>
            @endif
        </td>
    </tr>
    @endforeach
</tbody>
    </table>
</div>

<div class="mt-4">
    {{ $posts->links() }}
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function confirmDelete(postId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You can restore this post later!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + postId).submit();
            }
        })
    }
</script>
@endsection