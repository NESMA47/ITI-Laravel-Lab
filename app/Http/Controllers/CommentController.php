<?php

namespace App\Http\Controllers;

use App\Models\Comment; 
use Illuminate\Http\Request;
use App\Models\Post;
use App\Rules\MaxCommentRule;
class CommentController extends Controller
{
    public function store(Request $request, Post $post) 
    {
        $request->validate([
            'body' => [
                'required',
                'min:3',
                new MaxCommentRule()
            ],
        ]);

        Comment::create([
            'body' => $request->body,
            'post_id' => $post->id, 
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('posts.show', $post->id);
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();
         return back();    }
}