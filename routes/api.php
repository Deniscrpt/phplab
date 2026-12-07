<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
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
        // Автентифікація (Sanctum): публічні маршрути
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');

        // Службовий маршрут оголошено ДО apiResource, щоб /posts/stats
        // не перехоплювався маршрутом /posts/{id}
        Route::get('posts/stats', [PostStatsController::class, 'summary'])->name('posts.stats');

        // Читання дописів — публічне
        Route::apiResource('posts', PostController::class)
            ->only(['index', 'show'])
            ->parameters(['posts' => 'id']);

        // Зміна даних — лише з Bearer-токеном Sanctum; права власника перевіряє PostPolicy
        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');

            Route::apiResource('posts', PostController::class)
                ->only(['store', 'update', 'destroy'])
                ->parameters(['posts' => 'id']);
        });

        // Довідники — лише читання
        Route::apiResource('categories', CategoryController::class)
            ->only(['index', 'show'])
            ->parameters(['categories' => 'id']);

        Route::apiResource('tags', TagController::class)
            ->only(['index', 'show'])
            ->parameters(['tags' => 'id']);
    });
