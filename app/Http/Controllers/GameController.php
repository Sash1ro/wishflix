<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Game;
use App\Models\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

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
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'synopsis' => ['required', 'string'],
            'release_year' => ['required', 'integer', 'between:1970,2100'],
            'rating' => ['required', 'numeric', 'between:0,10'],
            'playtime_hours' => ['required', 'integer', 'min:0'],
            'cover_url' => ['required', 'url'],
            'status' => ['required', Rule::in(['released', 'upcoming', 'early_access'])],
            'category_id' => ['required', 'exists:categories,id'],
            'platform_ids' => ['nullable', 'array'],
            'platform_ids.*' => ['exists:platforms,id'],
            'featured' => ['boolean'],
        ]);

        $game = Game::create(Arr::except($validated, 'platform_ids'));
        $game->platforms()->sync($validated['platform_ids'] ?? []);

        return redirect()->route('games.show', $game)->with('success', 'Jeu créé !');
    }

    public function edit(int $id)
    {
        $game = Game::findOrFail($id);

        return view('games.edit', [
            'game' => $game,
            'categories' => Category::all(),
            'platforms' => Platform::all(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $game = Game::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'synopsis' => ['required', 'string'],
            'release_year' => ['required', 'integer', 'between:1970,2100'],
            'rating' => ['required', 'numeric', 'between:0,10'],
            'playtime_hours' => ['required', 'integer', 'min:0'],
            'cover_url' => ['required', 'url'],
            'status' => ['required', Rule::in(['released', 'upcoming', 'early_access'])],
            'category_id' => ['required', 'exists:categories,id'],
            'platform_ids' => ['nullable', 'array'],
            'platform_ids.*' => ['exists:platforms,id'],
            'featured' => ['boolean'],
        ]);

        $game->update(Arr::except($validated, 'platform_ids'));
        $game->platforms()->sync($validated['platform_ids'] ?? []);

        return redirect()->route('games.show', $game)->with('success', 'Jeu mis à jour !');
    }

    public function destroy(int $id)
    {
        $game = Game::findOrFail($id);

        $game->platforms()->detach();
        $game->delete();

        return redirect()->route('home')->with('success', 'Jeu supprimé !');
    }
}
