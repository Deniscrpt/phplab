<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;

/**
 * Бізнес-логіка тегів (M:M із дописами).
 */
class TagService
{
    /**
     * Перелік тегів із кількістю дописів.
     *
     * @return Collection<int, Tag>
     */
    public function listWithPostCounts(): Collection
    {
        return Tag::query()->withCount('posts')->orderBy('name')->get();
    }

    /**
     * Тег з опублікованими дописами (зворотний бік зв'язку M:M).
     */
    public function withPublishedPosts(Tag $tag): Tag
    {
        return $tag->load([
            'posts' => fn ($query) => $query
                ->where('status', 'published')
                ->latest('published_at')
                ->select('posts.id', 'posts.title', 'posts.slug', 'posts.published_at'),
        ]);
    }
}
