<?php

declare(strict_types=1);

use App\Http\Controllers\SystemController;
use App\Http\Controllers\Web\PostController;
use Illuminate\Support\Facades\Route;

// Головна сторінка (Blade)
Route::view('/', 'home')->name('home');

// Службові маршрути (методи контролера замість анонімних функцій)
Route::get('/health', [SystemController::class, 'health'])->name('health');
Route::get('/about', [SystemController::class, 'about'])->name('about');

// Веб-інтерфейс блогу: усі 7 ресурсних маршрутів (додано edit та update у ЛР № 7).
// Параметр {post} → Implicit Route Model Binding (Post $post у методах контролера).
Route::resource('blog', PostController::class)
    ->parameters(['blog' => 'post']);
