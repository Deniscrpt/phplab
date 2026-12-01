@extends('layouts.app')

@section('title', 'Новий допис')

@section('content')
    <h1>Новий допис</h1>

    @if ($errors->any())
        <div class="errors">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('blog.store') }}" class="card">
        @csrf

        <label for="title">Заголовок</label>
        <input type="text" id="title" name="title" value="{{ old('title') }}">

        <label for="category_id">Рубрика</label>
        <select id="category_id" name="category_id">
            <option value="">— оберіть —</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <label for="body">Текст</label>
        <textarea id="body" name="body" rows="8">{{ old('body') }}</textarea>

        <label for="published_at">Дата публікації (порожньо — чернетка)</label>
        <input type="datetime-local" id="published_at" name="published_at" value="{{ old('published_at') }}">

        <label>Теги</label>
        @foreach ($tags as $tag)
            <label style="font-weight: normal; display: inline-block; margin-right: 12px;">
                <input type="checkbox" name="tags[]" value="{{ $tag->id }}"
                    @checked(in_array($tag->id, old('tags', [])))>
                {{ $tag->name }}
            </label>
        @endforeach

        <button type="submit">Зберегти</button>
    </form>
@endsection
