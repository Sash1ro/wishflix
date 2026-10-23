<?php

namespace App\Http\Controllers;

class GameController extends Controller
{
    private array $games = [
        1 => [
            'title' => 'The Witcher 3',
            'synopsis' => 'Incarnez Geralt de Riv, un chasseur de monstres professionnel, dans un monde ouvert fantastique rempli de quêtes épiques et de choix moraux difficiles.',
            'release_year' => 2015,
            'rating' => 4.8,
            'category' => 'RPG',
            'platforms' => ['PC', 'PS5', 'Xbox'],
            'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/292030/library_600x900.jpg',
            'backdrop_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/292030/library_hero.jpg',
        ],
        2 => [
            'title' => 'Elden Ring',
            'synopsis' => "Un RPG d'action en monde ouvert développé par FromSoftware et George R.R. Martin.",
            'release_year' => 2022,
            'rating' => 4.9,
            'category' => 'Action',
            'platforms' => ['PC', 'PS5', 'Xbox'],
            'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1245620/library_600x900.jpg',
            'backdrop_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1245620/library_hero.jpg',
        ],
        3 => [
            'title' => 'Cyberpunk 2077',
            'synopsis' => 'Plongez dans Night City, une mégalopole obsédée par le pouvoir, le glamour et les modifications corporelles.',
            'release_year' => 2020,
            'rating' => 4.5,
            'category' => 'RPG',
            'platforms' => ['PC', 'PS5', 'Xbox'],
            'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/library_600x900.jpg',
            'backdrop_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/library_hero.jpg',
        ],
        4 => [
            'title' => 'Red Dead Redemption 2',
            'synopsis' => "L'épopée du hors-la-loi Arthur Morgan et de la bande de Dutch van der Linde.",
            'release_year' => 2018,
            'rating' => 4.7,
            'category' => 'Aventure',
            'platforms' => ['PC', 'PS4', 'Xbox One'],
            'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1174180/library_600x900.jpg',
            'backdrop_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1174180/library_hero.jpg',
        ],
        5 => [
            'title' => 'God of War',
            'synopsis' => 'Kratos et son fils Atreus entreprennent un voyage épique dans les royaumes nordiques.',
            'release_year' => 2018,
            'rating' => 4.8,
            'category' => 'Action',
            'platforms' => ['PC', 'PS5'],
            'cover_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1593500/library_600x900.jpg',
            'backdrop_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1593500/library_hero.jpg',
        ],
    ];

    public function index()
    {
        return view('home', ['games' => $this->games]);
    }

    public function show(int $id)
    {
        abort_unless(isset($this->games[$id]), 404);

        return view('game-detail', ['game' => $this->games[$id], 'id' => $id]);
    }

    public function wishlist()
    {
        return view('wishlist');
    }
}
