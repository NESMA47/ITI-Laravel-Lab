<?php

namespace App\Http\Controllers;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests; 
class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */


    use AuthorizesRequests;
   
    
  

    public function index()
    {
    $allPosts = Post::latest()->paginate(5);

        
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
  public function store(StorePostRequest $request)
{
    $data = $request->validated();
    $data['user_id'] = auth()->id();

    if($request->hasFile('image')){
        $path = $request->file('image')->store('posts', 'public');
        $data['image'] = $path; 
    }

    Post::create($data); 
    return redirect()->route('posts.index');   
}
    
    public function show(string $id)
    {
        $post=Post::with('user')->findOrFail($id);
        if(request()->ajax() || request()->wantsJson()){
            return response()->json([
                'title'=>$post->title,
                'description'=>$post->description,
                'username'    => $post->user->name ?? 'User Not Found',
            'useremail'   => $post->user->email ?? 'N/A',
'image' => $post->image ? asset('storage/' . $post->image) : null,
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
                $this->authorize('update', $post);
                return view('posts.edit', ['post' => $post]);



    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePostRequest $request, string $id)
{
    $data = $request->validated();
    $post = Post::findOrFail($id);

    if($request->hasFile('image')){
        if($post->image){
            Storage::disk('public')->delete($post->image);
        }
        $data['image'] = $request->file('image')->store('posts', 'public');
    }

    $post->update($data);
    return redirect('/posts');
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $post= Post::findOrFail($id);
        $this->authorize('delete', $post);
        $post->delete();
        if($post->image){
            Storage::delete($post->image);
        }
        return redirect('/posts');
    }
    function restore($id){
        $post= Post::withTrashed()->findOrFail($id);
        $post->restore();
        return redirect('/posts');
    }
}
