<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(fake()->numberBetween(4, 8)), '.');
        $paragraphs = collect(fake()->paragraphs(fake()->numberBetween(4, 8)))
            ->map(fn ($p) => "<p>{$p}</p>")
            ->implode("\n");

        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'excerpt' => fake()->sentence(20),
            'body' => $paragraphs,
            'cover_image' => 'https://picsum.photos/seed/'.fake()->unique()->numberBetween(1, 99999).'/1200/630',
            'views' => fake()->numberBetween(0, 5000),
            'published_at' => fake()->dateTimeBetween('-3 months', 'now'),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['published_at' => null]);
    }
}
