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
        $games = [
            [
                'title' => 'The Witcher 3',
                'synopsis' => 'Incarnez Geralt de Riv, un chasseur de monstres professionnel, dans un monde ouvert fantastique rempli de quêtes épiques et de choix moraux difficiles.',
                'release_year' => 2015,
                'rating' => 4.8,
                'playtime_hours' => 100,
                'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/292030/library_600x900.jpg',
                'featured' => true,
                'status' => 'released',
                'category' => 'RPG',
                'platforms' => ['PC', 'PS5', 'Xbox'],
            ],
            [
                'title' => 'Elden Ring',
                'synopsis' => "Un RPG d'action en monde ouvert développé par FromSoftware et George R.R. Martin.",
                'release_year' => 2022,
                'rating' => 4.9,
                'playtime_hours' => 80,
                'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1245620/library_600x900.jpg',
                'status' => 'released',
                'category' => 'Action',
                'platforms' => ['PC', 'PS5', 'Xbox'],
            ],
            [
                'title' => 'Cyberpunk 2077',
                'synopsis' => 'Un RPG en monde ouvert dans la mégalopole futuriste de Night City, où pouvoir, luxe et modifications corporelles dominent.',
                'release_year' => 2020,
                'rating' => 4.5,
                'playtime_hours' => 60,
                'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/library_600x900.jpg',
                'status' => 'released',
                'category' => 'RPG',
                'platforms' => ['PC', 'PS5', 'Xbox'],
            ],
            [
                'title' => 'Red Dead Redemption 2',
                'synopsis' => "L'épopée du hors-la-loi Arthur Morgan et de la bande de Dutch van der Linde.",
                'release_year' => 2018,
                'rating' => 4.7,
                'playtime_hours' => 60,
                'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1174180/library_600x900.jpg',
                'status' => 'released',
                'category' => 'Aventure',
                'platforms' => ['PC', 'Xbox'],
            ],
            [
                'title' => 'God of War',
                'synopsis' => 'Kratos et son fils Atreus entreprennent un voyage épique dans les royaumes nordiques.',
                'release_year' => 2018,
                'rating' => 4.8,
                'playtime_hours' => 25,
                'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1593500/library_600x900.jpg',
                'status' => 'released',
                'category' => 'Action',
                'platforms' => ['PC', 'PS5'],
            ],
            [
                'title' => 'Civilization VI',
                'synopsis' => "Bâtissez un empire capable de résister à l'épreuve du temps, de l'âge de pierre à l'ère de l'information.",
                'release_year' => 2016,
                'rating' => 4.4,
                'playtime_hours' => 150,
                'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/289070/library_600x900.jpg',
                'status' => 'released',
                'category' => 'Stratégie',
                'platforms' => ['PC', 'Switch'],
            ],
        ];

        foreach ($games as $data) {
            $game = Game::create([
                ...collect($data)->except(['category', 'platforms'])->all(),
                'category_id' => Category::where('name', $data['category'])->value('id'),
            ]);

            $game->platforms()->attach(
                Platform::whereIn('name', $data['platforms'])->pluck('id')
            );
        }
    }
}
