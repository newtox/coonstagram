<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserProfileController extends Controller
{
    /**
     * Shows a user's profile with their posts.
     * For JavaScript requests it answers with the next page of posts for infinite scrolling.
     */
    public function show(Request $request, User $user)
    {
        $authUser = $request->user();
        $followingIds = $authUser ? $authUser->following()->pluck('users.id')->all() : [];

        $posts = $user->posts()
            ->with(['user', 'comments.user', 'comments.replies.user'])
            ->withCount('likes')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('partials.post-list', [
                    'posts' => $posts,
                    'user' => $authUser,
                    'followingIds' => $followingIds,
                    'emptyText' => null,
                ])->render(),
                'nextPageUrl' => $posts->nextPageUrl(),
            ]);
        }

        $isFollowing = $authUser ? in_array($user->id, $followingIds) : false;
        $latestFollowers = $user->followers()->latest('follows.created_at')->take(2)->get();

        return view('profile.show', [
            'profileUser' => $user,
            'user' => $authUser,
            'posts' => $posts,
            'isFollowing' => $isFollowing,
            'followingIds' => $followingIds,
            'latestFollowers' => $latestFollowers,
        ]);
    }

    /**
     * Lists the users who follow this user.
     * For JavaScript requests it answers with just the list items.
     */
    public function followers(Request $request, User $user)
    {
        $authUser = $request->user();
        $followingIds = $authUser->following()->pluck('users.id')->all();

        $users = $user->followers()->orderBy('display_name')->paginate(50);

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('partials.user-list-items', [
                    'users' => $users,
                    'user' => $authUser,
                    'followingIds' => $followingIds,
                ])->render(),
            ]);
        }

        return view('profile.user-list', [
            'profileUser' => $user,
            'user' => $authUser,
            'users' => $users,
            'followingIds' => $followingIds,
            'listTitle' => __('profile.followers_label'),
        ]);
    }

    /**
     * Lists the users this user follows.
     * For JavaScript requests it answers with just the list items.
     */
    public function following(Request $request, User $user)
    {
        $authUser = $request->user();
        $followingIds = $authUser->following()->pluck('users.id')->all();

        $users = $user->following()->orderBy('display_name')->paginate(50);

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('partials.user-list-items', [
                    'users' => $users,
                    'user' => $authUser,
                    'followingIds' => $followingIds,
                ])->render(),
            ]);
        }

        return view('profile.user-list', [
            'profileUser' => $user,
            'user' => $authUser,
            'users' => $users,
            'followingIds' => $followingIds,
            'listTitle' => __('profile.following_label'),
        ]);
    }
}
