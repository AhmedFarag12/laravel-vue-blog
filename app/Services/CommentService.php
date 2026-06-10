<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

class CommentService
{
    public function create(Post $post, User $user, string $body): Comment
    {
        $comment = $post->comments()->create([
            'user_id' => $user->id,
            'body' => $body,
        ]);

        return $comment->load('user:id,name,username,avatar');
    }

    public function delete(Comment $comment): void
    {
        $comment->delete();
    }
}
