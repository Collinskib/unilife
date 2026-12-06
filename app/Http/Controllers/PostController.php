<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\Story;
use App\Models\StoryView;
use App\Support\ImageUploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'body' => 'required_without:images,video|nullable|string|max:5000',
            'images.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:20480',
            'video' => 'nullable|file|mimes:mp4,mov,webm,m4v,3gp|max:102400',
        ]);

        $images = [];
        if ($request->hasFile('images')) {
            foreach (array_slice($request->file('images'), 0, 4) as $img) {
                $images[] = ImageUploads::normalize($img)->store('posts', 'public');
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

    public function update(Request $request, Post $post)
    {
        abort_unless($post->user_id === $request->user()->id || $request->user()->role === 'admin', 403);

        $hasMedia = $post->images || $post->video;
        $data = $request->validate([
            'body' => $hasMedia ? 'nullable|string|max:5000' : 'required|string|max:5000',
        ]);
        $post->update(['body' => $data['body'] ?: null]);

        return back()->with('status', 'Post updated.');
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
        if ($data['media_type'] === 'image') {
            $file = ImageUploads::normalize($file);
        }
        $rules = $data['media_type'] === 'video'
            ? 'file|mimes:mp4,mov,webm,m4v,3gp|max:102400'
            : 'file|mimes:jpg,jpeg,png,webp,gif,heic,heif|max:20480';
        $request->validate(['media' => $rules]);

        Story::create([
            'user_id' => $request->user()->id,
            'media' => $file->store('stories', 'public'),
            'media_type' => $data['media_type'],
        ]);

        return back()->with('status', 'Story posted — visible for 24 hours.');
    }

    public function viewStory(Request $request, Story $story)
    {
        $user = $request->user();
        abort_unless($story->created_at >= now()->subHours(Story::TTL_HOURS), 404);
        abort_unless($story->canBeViewedBy($user), 403);

        if ($story->user_id !== $user->id) {
            StoryView::updateOrCreate(
                ['story_id' => $story->id, 'user_id' => $user->id],
                ['viewed_at' => now()]
            );
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'views_count' => $story->views()->count()]);
        }

        return back();
    }

    public function storyViewers(Request $request, Story $story)
    {
        $user = $request->user();
        abort_unless($story->user_id === $user->id || $user->role === 'admin', 403);

        $viewers = $story->viewers()->get()->map(fn ($v) => [
            'id' => $v->id,
            'name' => $v->name,
            'username' => $v->username,
            'avatar' => $v->avatar ? Storage::url($v->avatar) : null,
            'viewed_at' => $v->pivot->viewed_at,
        ]);

        return response()->json(['viewers' => $viewers]);
    }

    public function updateStoryPrivacy(Request $request)
    {
        $data = $request->validate([
            'story_privacy' => 'required|in:'.Story::PRIVACY_EVERYONE.','.Story::PRIVACY_FOLLOWERS,
        ]);
        $request->user()->update(['story_privacy' => $data['story_privacy']]);

        return back()->with('status', 'Story privacy updated.');
    }

    public function destroyStory(Story $story)
    {
        abort_unless($story->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        $story->delete();

        if (request()->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }
}
