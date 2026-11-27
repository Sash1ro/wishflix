<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Game;
use App\Models\Platform;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::all();
        $platforms = Platform::all();

        $games = Game::factory()->count(19)->recycle($categories)->create()
            ->merge(Game::factory()->count(1)->featured()->recycle($categories)->create());

        $games->each(function ($game) use ($platforms) {
            $game->platforms()->attach($platforms->random(rand(1, 3))->pluck('id')->toArray());
        });
    }
}
