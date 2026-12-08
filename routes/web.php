<?php

declare(strict_types=1);

use App\Http\Controllers\AboutController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\SentryTestController;
use App\Http\Controllers\Web\PostController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

// Головна сторінка (Blade)
Route::view('/', 'home')->name('home');

// Службові маршрути (методи контролера замість анонімних функцій)
Route::get('/health', HealthCheckController::class)->name('health');
Route::get('/about', AboutController::class)->name('about');

// Автентифікація на сесіях: форми для гостей
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Захищені маршрути зміни даних (гостей перенаправить на /login).
// Реєструються ПЕРШИМИ, щоб /blog/create не потрапляв під /blog/{post}.
Route::middleware('auth')->group(function (): void {
    // Діагностика Sentry: виняток від імені авторизованого користувача
    Route::get('/debug-sentry', SentryTestController::class)->name('debug.sentry');

    Route::resource('blog', PostController::class)
        ->parameters(['blog' => 'post'])
        ->except(['index', 'show']);
});

// Публічні маршрути перегляду. Параметр {post} → Route Model Binding.
Route::resource('blog', PostController::class)
    ->parameters(['blog' => 'post'])
    ->only(['index', 'show']);
