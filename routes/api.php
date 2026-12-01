<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\PostStatsController;
use App\Http\Controllers\Api\V1\TagController;
use Illuminate\Support\Facades\Route;

// Префікс /api додає Laravel (bootstrap/app.php), префікс версії — тут: /api/v1/...
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware('throttle:60,1')
    ->group(function (): void {
        // Службовий маршрут оголошено ДО apiResource, щоб /posts/stats
        // не перехоплювався маршрутом /posts/{id}
        Route::get('posts/stats', [PostStatsController::class, 'summary'])->name('posts.stats');

        // apiResource: index, store, show, update, destroy (без create/edit).
        // post.access — middleware ролі Author/Admin; перевіряє лише небезпечні методи.
        Route::apiResource('posts', PostController::class)
            ->parameters(['posts' => 'id'])
            ->middleware('post.access');

        // Довідники — лише читання
        Route::apiResource('categories', CategoryController::class)
            ->only(['index', 'show'])
            ->parameters(['categories' => 'id']);

        Route::apiResource('tags', TagController::class)
            ->only(['index', 'show'])
            ->parameters(['tags' => 'id']);
    });
