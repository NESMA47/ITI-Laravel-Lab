@extends('lab1.app')
@section('content' )
 <table class="table table-striped">
        <thead>
            <tr>
                <th>Title </th>
                <th>Description </th>
                <th>View </th>
                <th>Edit </th>
                <th>Delete </th>
            </tr>
        </thead>
        <tbody>
            @foreach($posts as $post)
            <tr>
                <td>{{ $post['title'] }} </td>
                <td>{{ $post['description'] }} </td>
                <td><a href="/posts/show/{{ $post['id'] }}" class="btn btn-primary">Show</a></td>
                <td><button class="btn btn-warning">Edit</button></td>
                <td><button class="btn btn-danger">Delete</button></td>
            </tr>
            @endforeach
        </tbody>
    </table>
@endsection