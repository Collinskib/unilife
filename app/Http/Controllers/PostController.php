<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\Story;
use App\Models\User;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'body' => 'required_without:images,video|nullable|string|max:5000',
            'images.*' => 'nullable|image|max:10240',
            'video' => 'nullable|file|mimes:mp4,mov,webm|max:102400',
        ]);

        $images = [];
        if ($request->hasFile('images')) {
            foreach (array_slice($request->file('images'), 0, 4) as $img) {
                $images[] = $img->store('posts', 'public');
            }
        }
        $video = $request->hasFile('video') ? $request->file('video')->store('posts', 'public') : null;

        $post = Post::create([
            'user_id' => $request->user()->id,
            'body' => $data['body'] ?? null,
            'images' => $images ?: null,
            'video' => $video,
        ]);

        return back()->with('status', 'Posted!');
    }

    public function like(Post $post)
    {
        $user = auth()->user();
        $user->likedPosts()->where('posts.id', $post->id)->exists()
            ? $user->likedPosts()->detach($post->id)
            : $user->likedPosts()->attach($post->id);

        return back();
    }

    public function comment(Request $request, Post $post)
    {
        $data = $request->validate(['body' => 'required|string|max:1000']);
        PostComment::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return back();
    }

    public function destroyComment(Post $post, PostComment $comment)
    {
        abort_unless($comment->post_id === $post->id, 404);
        abort_unless($comment->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        $comment->delete();

        return back();
    }

    public function destroy(Post $post)
    {
        abort_unless($post->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        $post->delete();

        return back();
    }

    public function storeStory(Request $request)
    {
        $data = $request->validate([
            'media' => 'required|file',
            'media_type' => 'required|in:image,video',
        ]);
        $file = $request->file('media');
        $rules = $data['media_type'] === 'video'
            ? 'mimes:mp4,mov,webm|max:102400'
            : 'image|max:10240';
        $request->validate(['media' => $rules]);

        Story::create([
            'user_id' => $request->user()->id,
            'media' => $file->store('stories', 'public'),
            'media_type' => $data['media_type'],
        ]);

        return back()->with('status', 'Story posted — visible for 24 hours.');
    }

    public function destroyStory(Story $story)
    {
        abort_unless($story->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        $story->delete();

        return back();
    }
}
