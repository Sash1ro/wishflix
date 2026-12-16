<?php

namespace App\Services;

use App\Models\Game;
use Illuminate\Support\Arr;

class GameService
{
    public function create(array $data): Game
    {
        $game = Game::create($this->attributes($data));

        return $this->afterSave($game, $data);
    }

    public function update(Game $game, array $data): Game
    {
        $game->update($this->attributes($data));

        return $this->afterSave($game, $data);
    }

    private function attributes(array $data): array
    {
        if (isset($data['cover'])) {
            $data['cover_url'] = url('storage/'.$data['cover']->store('covers', 'public'));
        }

        return Arr::except($data, ['platform_ids', 'cover']);
    }

    private function afterSave(Game $game, array $data): Game
    {
        $game->platforms()->sync($data['platform_ids'] ?? []);

        if ($game->featured) {
            Game::whereKeyNot($game->id)->update(['featured' => false]);
        }

        return $game;
    }
}
