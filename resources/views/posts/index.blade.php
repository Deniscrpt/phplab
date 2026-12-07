@extends('layouts.app')

@section('title', 'Стрічка')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Стрічка дописів</h1>
        @auth
            <a href="{{ route('blog.create') }}" class="btn btn-primary">Додати новий допис</a>
        @endauth
    </div>

    <table class="table table-bordered table-striped align-middle bg-white">
        <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Заголовок</th>
            <th>Рубрика</th>
            <th>Теги</th>
            <th>Публікація</th>
            <th>Дії</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($posts as $post)
            <tr>
                <td>{{ $post->id }}</td>
                <td>{{ $post->title }}</td>
                <td>{{ $post->category->name ?? 'Немає' }}</td>
                <td>
                    @forelse ($post->tags as $tag)
                        <span class="badge bg-secondary">{{ $tag->name }}</span>
                    @empty
                        <span class="text-muted small">—</span>
                    @endforelse
                </td>
                <td>{{ $post->published_at?->format('d.m.Y H:i') ?? '—' }}</td>
                <td class="text-nowrap">
                    <a href="{{ route('blog.show', $post) }}" class="btn btn-sm btn-info">Перегляд</a>

                    @can('update', $post)
                        <a href="{{ route('blog.edit', $post) }}" class="btn btn-sm btn-warning">Редаг.</a>
                    @endcan

                    @can('delete', $post)
                        <!-- Видалення: POST + Method Spoofing -->
                        <form action="{{ route('blog.destroy', $post) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Дійсно видалити?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">Видалити</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center">Опублікованих дописів ще немає.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    {{ $posts->links('pagination::bootstrap-5') }}
@endsection
