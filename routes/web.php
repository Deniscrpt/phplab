<?php

declare(strict_types=1);

use App\Http\Controllers\SystemController;
use App\Http\Controllers\Web\PostController;
use Illuminate\Support\Facades\Route;

// Route::view — вбудований декларативний маршрут (не Closure, кешується)
Route::view('/', 'welcome');

// Службові маршрути (методи контролера замість анонімних функцій)
Route::get('/health', [SystemController::class, 'health'])->name('health');
Route::get('/about', [SystemController::class, 'about'])->name('about');

// Веб-інтерфейс блогу: Route::resource генерує 5 із 7 CRUD-маршрутів.
// Параметр {post} → Implicit Route Model Binding (Post $post у методах контролера).
Route::resource('blog', PostController::class)
    ->only(['index', 'create', 'store', 'show', 'destroy'])
    ->parameters(['blog' => 'post']);
