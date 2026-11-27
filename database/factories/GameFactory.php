<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'synopsis' => fake()->paragraph(),
            'release_year' => fake()->numberBetween(1990, 2025),
            'rating' => fake()->randomFloat(1, 1, 5),
            'playtime_hours' => fake()->numberBetween(1, 100),
            'cover_url' => 'https://picsum.photos/seed/'.fake()->numberBetween(1, 1000).'/300/450',
            'featured' => false,
            'status' => fake()->randomElement(['released', 'upcoming']),
            'category_id' => Category::factory(),
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }
}
