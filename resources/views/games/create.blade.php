@extends('layouts.app')

@section('title', 'Nouveau jeu')

@section('content')
<section class="max-w-2xl mx-auto py-6">
  <div class="card bg-base-200 shadow-xl">
    <div class="card-body">
      <h1 class="card-title text-2xl">Nouveau jeu</h1>

      <form method="POST" action="{{ route('games.store') }}" class="grid gap-3">
        @csrf
        <fieldset class="fieldset">
          <legend class="fieldset-legend">Titre</legend>
          <input type="text" name="title" class="input w-full" />
        </fieldset>

        <fieldset class="fieldset">
          <legend class="fieldset-legend">Synopsis</legend>
          <textarea name="synopsis" class="textarea w-full h-28"></textarea>
        </fieldset>

        <div class="grid sm:grid-cols-3 gap-3">
          <fieldset class="fieldset">
            <legend class="fieldset-legend">Année de sortie</legend>
            <input type="number" name="release_year" class="input w-full" />
          </fieldset>

          <fieldset class="fieldset">
            <legend class="fieldset-legend">Note (sur 10)</legend>
            <input type="number" step="0.1" name="rating" class="input w-full" />
          </fieldset>

          <fieldset class="fieldset">
            <legend class="fieldset-legend">Durée (heures)</legend>
            <input type="number" name="playtime_hours" class="input w-full" />
          </fieldset>
        </div>

        <fieldset class="fieldset">
          <legend class="fieldset-legend">URL de la jaquette</legend>
          <input type="text" name="cover_url" class="input w-full" placeholder="https://…" />
        </fieldset>

        <div class="grid sm:grid-cols-2 gap-3">
          <fieldset class="fieldset">
            <legend class="fieldset-legend">Statut</legend>
            <select name="status" class="select w-full">
              <option value="released">Sorti</option>
              <option value="upcoming">À venir</option>
              <option value="early_access">Accès anticipé</option>
            </select>
          </fieldset>

          <fieldset class="fieldset">
            <legend class="fieldset-legend">Catégorie</legend>
            <select name="category_id" class="select w-full">
              @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
              @endforeach
            </select>
          </fieldset>
        </div>

        <fieldset class="fieldset bg-base-100 border border-base-300 rounded-box p-4">
          <legend class="fieldset-legend">Plateformes</legend>
          <div class="flex flex-wrap gap-4">
            @foreach ($platforms as $platform)
              <label class="label">
                <input type="checkbox" name="platform_ids[]" value="{{ $platform->id }}" class="checkbox checkbox-primary" />
                {{ $platform->name }}
              </label>
            @endforeach
          </div>
        </fieldset>

        <fieldset class="fieldset">
          <label class="label">
            <input type="checkbox" name="featured" value="1" class="toggle toggle-primary" />
            À la une
          </label>
        </fieldset>

        <div class="card-actions justify-end mt-2">
          <a href="{{ route('home') }}" class="btn btn-ghost">Annuler</a>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
