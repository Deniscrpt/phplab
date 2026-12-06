@extends('layouts.app')

@section('title', 'Головна')

@section('content')
    <div class="p-5 mb-4 bg-white rounded-3 shadow-sm">
        <h1 class="display-5 fw-bold">Інтернет-блог</h1>
        <p class="col-md-8 fs-4">Лабораторна робота № 7: шаблонізатор Blade, компоненти та форми (SSR).</p>
        <a href="{{ route('blog.index') }}" class="btn btn-primary btn-lg">Перейти до стрічки</a>
    </div>
@endsection
