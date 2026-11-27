<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Game;
use App\Models\Platform;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $games = Game::query()
            ->with(['category', 'platforms'])
            ->when($request->query('search'), fn ($query, $search) =>
                $query->where('title', 'like', "%{$search}%"))
            ->when($request->query('category'), fn ($query, $id) =>
                $query->where('category_id', $id))
            ->paginate(9)
            ->withQueryString();

        return view('home', [
            'games' => $games,
            'categories' => Category::withCount('games')->get(),
            'featured' => Game::with(['category', 'platforms'])->where('featured', true)->first(),
            'topRated' => Game::with(['category', 'platforms'])->orderByDesc('rating')->limit(6)->get(),
        ]);
    }

    public function show(int $id)
    {
        return view('game-detail', ['game' => Game::findOrFail($id)]);
    }

    public function wishlist()
    {
        return view('wishlist');
    }

    public function create()
    {
        return view('games.create', [
            'categories' => Category::all(),
            'platforms' => Platform::all(),
        ]);
    }

    public function store(Request $request)
    {
        $game = Game::create($request->only([
            'title', 'synopsis', 'release_year', 'rating',
            'playtime_hours', 'cover_url', 'status', 'category_id', 'featured',
        ]));

        $game->platforms()->sync($request->input('platform_ids', []));

        return redirect()->route('games.show', $game)->with('success', 'Jeu créé !');
    }
}
