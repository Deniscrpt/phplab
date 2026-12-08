<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

/**
 * Бізнес-логіка рубрик (1:M із дописами).
 */
class CategoryService
{
    /**
     * Перелік рубрик із кількістю дописів (один запит завдяки withCount).
     *
     * @return Collection<int, Category>
     */
    public function listWithPostCounts(): Collection
    {
        return Category::query()->withCount('posts')->orderBy('name')->get();
    }

    /**
     * Рубрика з опублікованими дописами (зворотний бік зв'язку 1:M).
     */
    public function withPublishedPosts(Category $category): Category
    {
        return $category->load([
            'posts' => fn ($query) => $query
                ->where('status', 'published')
                ->latest('published_at')
                ->select('id', 'category_id', 'title', 'slug', 'published_at'),
        ]);
    }
}
