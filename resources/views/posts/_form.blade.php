{{-- Спільні поля форм створення та редагування. $post передається лише при редагуванні. --}}
@php
    $selectedTags = old('tags', isset($post) ? $post->tags->pluck('id')->all() : []);
    $selectedCategory = old('category_id', $post->category_id ?? null);
@endphp

<x-form.input name="title" label="Заголовок" :value="$post->title ?? ''" />

<x-form.textarea name="body" label="Текст" :value="$post->body ?? ''" rows="8" />

<x-form.input name="published_at" label="Дата публікації (порожньо — чернетка)" type="datetime-local"
              :value="isset($post) ? $post->published_at?->format('Y-m-d\TH:i') : ''" />

<!-- Вибір рубрики (1:M) -->
<div class="mb-3">
    <label for="category_id" class="form-label">Рубрика</label>
    <select name="category_id" id="category_id"
            class="form-select @error('category_id') is-invalid @enderror">
        <option value="">— оберіть —</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    @error('category_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<!-- Вибір тегів (M:M) -->
<div class="mb-3">
    <label class="form-label d-block">Теги</label>
    @foreach ($tags as $tag)
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="checkbox" name="tags[]" id="tag_{{ $tag->id }}"
                   value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags))>
            <label class="form-check-label" for="tag_{{ $tag->id }}">{{ $tag->name }}</label>
        </div>
    @endforeach
    @error('tags')
        <div class="text-danger small">{{ $message }}</div>
    @enderror
    @error('tags.*')
        <div class="text-danger small">{{ $message }}</div>
    @enderror
</div>
