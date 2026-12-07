@extends('layouts.app')

@section('title', $post->title)

@section('content')
    <article class="card">
        <h1>{{ $post->title }}</h1>

        <p class="meta">
            {{ $post->category->name }}
            · {{ $post->published_at?->format('d.m.Y H:i') ?? 'чернетка' }}
            · переглядів: {{ $post->views_count }}
        </p>

        {{-- e() екранує HTML (захист від XSS), nl2br зберігає переноси рядків --}}
        <p>{!! nl2br(e($post->body)) !!}</p>

        <p>
            @foreach ($post->tags as $tag)
                <span class="tag">#{{ $tag->name }}</span>
            @endforeach
        </p>

        {{-- Браузерна форма підтримує лише GET/POST, тому DELETE емулюється через @method --}}
        @can('delete', $post)
            <form method="POST" action="{{ route('blog.destroy', $post) }}"
                  onsubmit="return confirm('Видалити допис?')">
                @csrf
                @method('DELETE')
                <button type="submit">Видалити</button>
            </form>
        @endcan
    </article>
@endsection
