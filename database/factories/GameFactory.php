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
            'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/'.fake()->randomElement([
                292030, 1245620, 1091500, 1174180, 1593500, 289070, 367520, 413150, 1145360, 814380, 271590,
                1086940, 374320, 1888930, 2050650, 990080, 620, 105600, 504230, 1144200, 588650, 646570,
            ]).'/library_600x900.jpg',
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
