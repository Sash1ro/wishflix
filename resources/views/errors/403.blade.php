@extends('layouts.app')

@section('title', 'Accès refusé')

@section('styles')
  @vite('resources/css/404.css')
@endsection

@section('content')
  <section class="wish-not-found" aria-labelledby="forbidden-title">
    <h1 id="forbidden-title">403</h1>
    <p>Oups, cette page est réservée aux administrateurs.</p>
    <a class="btn btn-primary" href="{{ route('home') }}">Retourner au catalogue</a>
  </section>
@endsection
