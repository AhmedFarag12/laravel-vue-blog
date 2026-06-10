<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent: if the database already has users, do nothing. This makes
        // the seeder safe to run on every container start-up.
        if (User::query()->exists()) {
            return;
        }

        // A known demo account you can log straight into.
        $demo = User::factory()->create([
            'name' => 'Ada Lovelace',
            'username' => 'ada',
            'email' => 'demo@blog.test',
            'bio' => 'Writing about code, computation and the occasional analytical engine.',
            'password' => 'password123',
        ]);

        $authors = User::factory(7)->create()->push($demo);

        $categories = collect([
            ['name' => 'Engineering', 'color' => '#6366f1'],
            ['name' => 'Design', 'color' => '#ec4899'],
            ['name' => 'Product', 'color' => '#f59e0b'],
            ['name' => 'Career', 'color' => '#10b981'],
            ['name' => 'AI', 'color' => '#8b5cf6'],
        ])->map(fn ($c) => Category::create([
            'name' => $c['name'],
            'slug' => Str::slug($c['name']),
            'color' => $c['color'],
        ]));

        $tags = collect(['laravel', 'vue', 'redis', 'php', 'javascript', 'css', 'ux', 'startups', 'testing', 'devops'])
            ->map(fn ($t) => Tag::create(['name' => Str::title($t), 'slug' => Str::slug($t)]));

        Post::factory(35)
            ->recycle($authors)
            ->recycle($categories)
            ->create()
            ->each(function (Post $post) use ($tags, $authors) {
                $post->tags()->attach($tags->random(rand(1, 3))->pluck('id'));

                Comment::factory(rand(0, 6))
                    ->recycle($authors)
                    ->create(['post_id' => $post->id]);

                // Random likes from distinct users.
                $authors->random(rand(0, $authors->count()))->each(function (User $user) use ($post) {
                    $post->likes()->firstOrCreate(['user_id' => $user->id]);
                });
            });
    }
}
