<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    /**
     * Shows the feed, either all posts or only those of followed users.
     * Guests can read it, logged-in users need a verified email address.
     * For JavaScript requests it answers with the next page of posts for infinite scrolling.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // The feed is public for guests, so the route can't use the verified middleware;
        // logged-in users without a verified address are sent to the notice here instead.
        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        $filter = $request->query('filter', 'for-you');
        $followingIds = $user ? $user->following()->pluck('users.id')->all() : [];

        $query = Post::with(['user', 'comments.user', 'comments.replies.user'])
            ->withCount('likes')
            ->latest();

        if ($filter === 'following' && $user) {
            $query->whereIn('user_id', $followingIds);
        }

        $posts = $query->paginate(10)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('partials.post-list', [
                    'posts' => $posts,
                    'user' => $user,
                    'followingIds' => $followingIds,
                    'emptyText' => null,
                ])->render(),
                'nextPageUrl' => $posts->nextPageUrl(),
            ]);
        }

        $latestFollowers = $user ? $user->followers()->latest('follows.created_at')->take(2)->get() : collect();

        $postableUsers = $user && $user->isAdmin()
            ? User::where('id', '!=', $user->id)->orderBy('display_name')->get()
            : collect();

        return view('feed.index', [
            'posts' => $posts,
            'user' => $user,
            'latestFollowers' => $latestFollowers,
            'filter' => $filter,
            'followingIds' => $followingIds,
            'postableUsers' => $postableUsers,
        ]);
    }
}
