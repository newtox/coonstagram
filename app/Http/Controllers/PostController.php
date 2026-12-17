<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    /**
     * Creates a post with text, an image or both.
     * Admins can also post as another account, e.g. for a character.
     */
    public function store(Request $request)
    {
        $rules = [
            'body' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];

        if ($request->user()->isAdmin()) {
            $rules['post_as'] = ['nullable', 'exists:users,id'];
        }

        $data = $request->validate($rules);

        if (! $request->filled('body') && ! $request->hasFile('image')) {
            return back()->withErrors(['body' => 'Post braucht Text oder ein Bild.']);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('posts', 'public');
        }

        $authorId = $request->user()->id;

        // Admins can post as any character account, see "post as" in the feed form.
        if ($request->user()->isAdmin() && $request->filled('post_as')) {
            $authorId = $data['post_as'];
        }

        Post::create([
            'user_id' => $authorId,
            'body' => $data['body'] ?? null,
            'image_path' => $imagePath,
        ]);

        return back()->with('status', 'Post erstellt!');
    }

    /**
     * Deletes the post and its image. Only the author or an admin may do this.
     */
    public function destroy(Request $request, Post $post)
    {
        if ($post->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403);
        }

        if ($post->image_path) {
            Storage::disk('public')->delete($post->image_path);
        }

        $post->delete($post->id);

        return back()->with('status', 'Post gelöscht.');
    }
}
