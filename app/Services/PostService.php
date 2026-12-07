<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Сервісний шар допису: уся бізнес-логіка живе тут і не залежить від HTTP.
 * Один і той самий клас використовують Web- та Api\V1-контролери.
 */
class PostService
{
    /**
     * Стрічка опублікованих дописів.
     * Eager Loading (with) → 4 запити замість 1 + 2N (проблема N+1).
     */
    public function paginatePublished(
        ?int $categoryId = null,
        ?int $tagId = null,
        int $perPage = 15,
    ): LengthAwarePaginator {
        return Post::query()
            ->with(['category:id,name', 'tags:id,name'])
            ->where('status', 'published')
            ->when(
                $categoryId !== null,
                fn ($query) => $query->where('category_id', $categoryId)
            )
            ->when(
                $tagId !== null,
                fn ($query) => $query->whereHas(
                    'tags',
                    fn ($tagQuery) => $tagQuery->where('tags.id', $tagId)
                )
            )
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function find(int $id): ?Post
    {
        return Post::with(['category:id,name', 'tags:id,name'])->find($id);
    }

    /**
     * Створення допису з привʼязкою до рубрики (1:M) та тегів (M:M).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Post
    {
        $publishedAt = $data['published_at'] ?? null;

        $post = DB::transaction(function () use ($data, $publishedAt): Post {
            $post = Post::create([
                'user_id' => $data['user_id'] ?? null,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'slug' => $this->uniqueSlug($data['title']),
                'body' => $data['body'],
                'status' => $publishedAt === null ? 'draft' : 'published',
                'views_count' => 0,
                'published_at' => $publishedAt,
            ]);

            // Синхронізація звʼязку M:M у проміжній таблиці post_tag
            if (! empty($data['tags'])) {
                $post->tags()->sync($data['tags']);
            }

            return $post;
        });

        return $post->load(['category:id,name', 'tags:id,name']);
    }

    /**
     * Оновлення допису; якщо передано масив tags — теги синхронізуються (sync).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Post $post, array $data): Post
    {
        DB::transaction(function () use ($post, $data): void {
            $attributes = collect($data)->except('tags')->all();

            if (isset($attributes['title'])) {
                $attributes['slug'] = $this->uniqueSlug($attributes['title'], $post->id);
            }

            if (array_key_exists('published_at', $data)) {
                $attributes['status'] = $data['published_at'] === null ? 'draft' : 'published';
            }

            $post->update($attributes);

            if (array_key_exists('tags', $data)) {
                $post->tags()->sync($data['tags']);
            }
        });

        return $post->load(['category:id,name', 'tags:id,name']);
    }

    /**
     * Видалення допису разом зі звʼязками M:M в одній транзакції:
     * спершу очищається проміжна таблиця post_tag, потім видаляється сам запис.
     * Теги (інша сторона звʼязку) залишаються в БД.
     */
    public function delete(Post $post): void
    {
        DB::transaction(function () use ($post): void {
            $post->tags()->detach();
            $post->delete();
        });
    }

    /**
     * Рубрики для випадаючого списку у формі.
     *
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Теги для вибору у формі.
     *
     * @return Collection<int, Tag>
     */
    public function tags(): Collection
    {
        return Tag::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Унікальний slug: за збігу додається числовий суфікс (my-post-2).
     */
    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $suffix = 2;

        while (
            Post::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
