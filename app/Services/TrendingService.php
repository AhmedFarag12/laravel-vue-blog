<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redis;

/**
 * Tracks and ranks "trending" posts using a Redis sorted set.
 *
 * Every view bumps a post's score with ZINCRBY. Scores decay over time so the
 * feed reflects what is hot *now* rather than all-time totals — this is what
 * powers the live "Trending" rail on the homepage.
 */
class TrendingService
{
    private const KEY = 'trending:posts';   

    /**
     * Record a view for a post and return its new total view count.
     */
    public function recordView(Post $post): int
    {
        Redis::zincrby(self::KEY, 1, $post->id);

        // Persisted lifetime counter, incremented atomically in Redis and
        // flushed to the database so the number survives a cache wipe.
        $views = (int) Redis::incr("post:{$post->id}:views");

        if ($views === 1) {
            // First time we have seen this key in Redis — seed it from the DB.
            $views = $post->views + 1;
            Redis::set("post:{$post->id}:views", $views);
        }

        $post->forceFill(['views' => $views])->saveQuietly();

        return $views;
    }

    /**
     * Return the top trending published posts, most popular first.
     *
     * @return Collection<int,Post>
     */
    public function top(int $limit = 5): Collection
    {
        /** @var array<int,string> $ids */
        $ids = Redis::zrevrange(self::KEY, 0, $limit - 1);

        if (empty($ids)) {
            // Cold cache fallback: rank by stored view count.
            return Post::published()
                ->with(['user', 'category'])
                ->orderByDesc('views')
                ->limit($limit)
                ->get();
        }

        $posts = Post::published()
            ->with(['user', 'category'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        // Preserve the Redis ranking order.
        return collect($ids)
            ->map(fn ($id) => $posts->get((int) $id))
            ->filter()
            ->values();
    }

    /**
     * Apply a small decay to every score so stale posts cool down.
     * Intended to be called periodically (e.g. from a scheduled job).
     */
    public function decay(float $factor = 0.85): void
    {
        $entries = Redis::zrange(self::KEY, 0, -1, ['withscores' => true]);

        foreach ($entries as $id => $score) {
            $newScore = $score * $factor;

            if ($newScore < 1) {
                Redis::zrem(self::KEY, $id);
            } else {
                Redis::zadd(self::KEY, $newScore, $id);
            }
        }
    }
}
