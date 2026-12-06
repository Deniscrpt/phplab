@extends('layouts.app')

@section('title', 'Новий допис')

@section('content')
    <div class="card mx-auto shadow-sm" style="max-width: 760px;">
        <div class="card-header bg-white">
            <h2>Новий допис</h2>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form method="POST" action="{{ route('blog.store') }}">
                @csrf

                @include('posts._form')

                <button type="submit" class="btn btn-success mt-3">Зберегти</button>
                <a href="{{ route('blog.index') }}" class="btn btn-secondary mt-3">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
