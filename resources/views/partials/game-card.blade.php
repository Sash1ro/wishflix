<article class="card movie-card game-card" aria-label="Jeu {{ $game->title }}">
  <a href="{{ route('games.show', $game->id) }}">
    <figure class="game-card__cover">
      <img
        src="{{ $game->cover_url }}"
        alt="Affiche de {{ $game->title }}"
        width="300"
        height="450"
      />
    </figure>
  </a>

  <div class="card-body game-card__body">
    <div class="game-card__badges">
      <span class="badge badge-secondary">{{ $game->category->name }}</span>
      <span class="badge badge-success">Disponible</span>
    </div>

    <h3 class="card-title game-card__title">
      <a href="{{ route('games.show', $game->id) }}">{{ $game->title }}</a>
    </h3>
    <p class="game-card__meta">
      {{ $game->release_year }} - {{ $game->platforms->pluck('name')->implode(', ') }}
    </p>

    <div class="game-card__rating" aria-label="Note moyenne">
      <span class="game-card__rating-value">{{ $game->rating }}</span>
      <span class="game-card__rating-max">/5</span>
    </div>

    <p class="game-card__synopsis">{{ $game->synopsis }}</p>

    <div class="card-actions game-card__actions">
      <a
        class="btn btn-sm btn-ghost"
        href="{{ route('games.show', $game->id) }}"
        aria-label="Voir les details de {{ $game->title }}"
      >
        Details
      </a>
      @if ($inWishlist ?? false)
        <form method="POST" action="{{ route('wishlist.destroy', $game) }}">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-sm btn-secondary">Retirer</button>
        </form>
      @else
        @auth
          @if (in_array($game->id, $wishlistIds ?? []))
            <span class="badge badge-success badge-sm">Dans ma wishlist</span>
          @else
            <form method="POST" action="{{ route('wishlist.store', $game) }}">
              @csrf
              <button type="submit" class="btn btn-sm btn-outline">Ajouter</button>
            </form>
          @endif
        @endauth
      @endif
    </div>
  </div>
</article>
