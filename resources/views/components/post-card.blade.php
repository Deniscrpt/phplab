@props(['post'])

<article class="card">
    <h2><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h2>

    <p class="meta">
        {{ $post->category->name }}
        · {{ $post->published_at?->format('d.m.Y') ?? 'чернетка' }}
    </p>

    <p>{{ \Illuminate\Support\Str::limit(strip_tags($post->body), 160) }}</p>

    <p>
        @foreach ($post->tags as $tag)
            <span class="tag">#{{ $tag->name }}</span>
        @endforeach
    </p>
</article>
