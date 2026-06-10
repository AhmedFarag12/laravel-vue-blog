<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Post */
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            // Full body only when a single post is loaded (its tags are eager-loaded).
            'body' => $this->when($this->relationLoaded('tags'), $this->body),
            'cover_image' => $this->cover_image,
            'views' => $this->views,
            'reading_time' => $this->reading_time,
            'likes_count' => $this->whenCounted('likes'),
            'comments_count' => $this->whenCounted('comments'),
            'liked' => $this->when(
                $request->user() !== null,
                fn () => $this->likes()->where('user_id', $request->user()->id)->exists(),
            ),
            'is_owner' => $request->user()?->id === $this->user_id,
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'author' => new UserResource($this->whenLoaded('user')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($t) => [
                'name' => $t->name,
                'slug' => $t->slug,
            ])),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
        ];
    }
}
