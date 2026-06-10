<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostService
{
    public function __construct(private readonly TrendingService $trending) {}

    /**
     * Paginated feed of published posts. The first page is cached in Redis
     * for a short window because it is by far the most requested query.
     *
     * @param  array{category?:string,tag?:string,search?:string}  $filters
     */
    public function feed(array $filters = [], int $perPage = 9, int $page = 1): LengthAwarePaginator
    {
        $cacheable = $page === 1 && empty($filters);

        $builder = fn () => Post::published()
            ->with(['user:id,name,username,avatar', 'category'])
            ->withCount(['likes', 'comments'])
            ->when($filters['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($filters['tag'] ?? null, fn ($q, $slug) => $q->whereHas('tags', fn ($t) => $t->where('slug', $slug)))
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$term}%")
                ->orWhere('excerpt', 'like', "%{$term}%")))
            ->latest('published_at')
            ->paginate($perPage, ['*'], 'page', $page);

        if (! $cacheable) {
            return $builder();
        }

        return Cache::remember("posts:feed:p{$perPage}", now()->addMinutes(5), $builder);
    }

    /**
     * Fetch a single post by slug with its relations, and record a view.
     */
    public function show(string $slug): Post
    {
        $post = Post::published()
            ->with(['user', 'category', 'tags', 'comments.user:id,name,username,avatar'])
            ->withCount(['likes', 'comments'])
            ->where('slug', $slug)
            ->firstOrFail();

        $post->views = $this->trending->recordView($post);

        return $post;
    }

    /**
     * @param  array{title:string,body:string,excerpt?:string,category_id?:int,cover_image?:string,tags?:array<int,string>,publish?:bool}  $data
     */
    public function create(User $author, array $data): Post
    {
        return DB::transaction(function () use ($author, $data) {
            $post = $author->posts()->create([
                'title' => $data['title'],
                'slug' => Post::makeUniqueSlug($data['title']),
                'excerpt' => $data['excerpt'] ?? Str::limit(strip_tags($data['body']), 150),
                'body' => $data['body'],
                'category_id' => $data['category_id'] ?? null,
                'cover_image' => $data['cover_image'] ?? null,
                'published_at' => ($data['publish'] ?? true) ? now() : null,
            ]);

            $this->syncTags($post, $data['tags'] ?? []);
            $this->flushFeed();

            return $post->load(['user', 'category', 'tags']);
        });
    }

    /**
     * @param  array<string,mixed>  $data
     */
    public function update(Post $post, array $data): Post
    {
        return DB::transaction(function () use ($post, $data) {
            $post->fill(collect($data)->only(['title', 'body', 'excerpt', 'category_id', 'cover_image'])->toArray());

            if (array_key_exists('publish', $data)) {
                $post->published_at = $data['publish'] ? ($post->published_at ?? now()) : null;
            }

            $post->save();

            if (array_key_exists('tags', $data)) {
                $this->syncTags($post, $data['tags'] ?? []);
            }

            $this->flushFeed();

            return $post->load(['user', 'category', 'tags']);
        });
    }

    public function delete(Post $post): void
    {
        $post->delete();
        $this->flushFeed();
    }

    /**
     * @param  array<int,string>  $names
     */
    private function syncTags(Post $post, array $names): void
    {
        $ids = collect($names)
            ->filter()
            ->map(fn (string $name) => Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            )->id);

        $post->tags()->sync($ids);
    }

    public function flushFeed(): void
    {
        foreach ([6, 9, 12] as $perPage) {
            Cache::forget("posts:feed:p{$perPage}");
        }
    }
}
