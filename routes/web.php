<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\PlatformController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WishlistController;

Route::get('/', [GameController::class, 'index'])->name('home');

Route::get('/game/{id}', [GameController::class, 'show'])
    ->whereNumber('id')
    ->name('games.show');

Route::middleware('auth')->group(function () {
    Route::resource('games', GameController::class)
        ->except(['index', 'show'])
        ->middlewareFor(['create', 'store'], 'can:create,App\Models\Game')
        ->middlewareFor(['edit', 'update'], 'can:update,game')
        ->middlewareFor('destroy', 'can:delete,game');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
    Route::post('/wishlist/{game}', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/{game}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
});

Route::middleware(['auth', 'can:admin'])->group(function () {
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('platforms', PlatformController::class)->except(['show']);
});

require __DIR__.'/auth.php';

