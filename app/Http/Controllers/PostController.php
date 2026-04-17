<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Post;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */

   
    
  

    public function index()
    {
              $allPosts = Post::withTrashed()->latest()->paginate(5);

        
    return view('posts.posts_index', ['posts' =>  $allPosts]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
        return view('posts.create');

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
       $request->validate([
        'title'=>'required|min:5|max:100',
        'description'=>'required|min:10|max:255'
       ],
       [
       'title.required'=>'Title is required',
       'description.required'=>'Description is required',
       ]
    
       
       );

        Post::create([
            'title'=>$request->title,
            'description'=>$request->description,
        ]);
     return redirect()->route('posts.index');   
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $post=Post::with('user')->findOrFail($id);
        if(request()->ajax() || request()->wantsJson()){
            return response()->json([
                'title'=>$post->title,
                'description'=>$post->description,
                'username'    => $post->user->name ?? 'User Not Found',
            'useremail'   => $post->user->email ?? 'N/A',
            ]);
           
        }
     return view('posts.show', ['post' => $post]);   
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
                $post=Post::findOrFail($id);
                return view('posts.edit', ['post' => $post]);



    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
            $request->validate([
                'title'=>'required|min:5|max:100',
                'description'=>'required|min:10|max:255'
               ],
               [
               'title.required'=>'Title is required',
               'description.required'=>'Description is required',
               ]    );
                $post=Post::findOrFail($id);
                $post->update([
                    'title'=>$request->title,
                    'description'=>$request->description,
                ]);
                return redirect('/posts');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $post= Post::findOrFail($id);
        $post->delete();
        return redirect('/posts');
    }
    function restore($id){
        $post= Post::withTrashed()->findOrFail($id);
        $post->restore();
        return redirect('/posts');
    }
}
