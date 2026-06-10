<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;

class LikeService
{
    /**
     * Toggle a user's like on a post.
     *
     * @return array{liked:bool,likes_count:int}
     */
    public function toggle(Post $post, User $user): array
    {
        $existing = $post->likes()->where('user_id', $user->id)->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            $post->likes()->create(['user_id' => $user->id]);
            $liked = true;
        }

        return [
            'liked' => $liked,
            'likes_count' => $post->likes()->count(),
        ];
    }
}
