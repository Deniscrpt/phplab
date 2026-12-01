@extends('layouts.app')

@section('title', 'Стрічка')

@section('content')
    <h1>Стрічка дописів</h1>

    @forelse ($posts as $post)
        <x-post-card :post="$post" />
    @empty
        <p>Опублікованих дописів ще немає.</p>
    @endforelse

    {{ $posts->links('pagination::simple-default') }}
@endsection
