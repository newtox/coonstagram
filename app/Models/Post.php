<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'body', 'image_path'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The top-level comments of the post. Replies hang off their parent comment.
     */
    public function comments()
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id');
    }

    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    /**
     * Whether the user has liked the post. Always false for guests.
     */
    public function isLikedBy(?User $user): bool
    {
        return $user ? $this->likes()->where('user_id', $user->id)->exists() : false;
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Whether the user has already reported the post. Always false for guests.
     */
    public function isReportedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->reports()->where('user_id', $user->id)->exists();
    }
}
