<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Services\PostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_delete_detaches_tags_and_removes_post(): void
    {
        $post = Post::factory()->create();
        $tags = Tag::factory()->count(2)->create();
        $post->tags()->sync($tags->pluck('id'));

        app(PostService::class)->delete($post);

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        $this->assertDatabaseMissing('post_tag', ['post_id' => $post->id]);
        // Інша сторона звʼязку M:M не зачіпається
        $this->assertDatabaseCount('tags', 2);
    }

    public function test_delete_does_not_touch_links_of_other_posts(): void
    {
        $removed = Post::factory()->create();
        $kept = Post::factory()->create();
        $tag = Tag::factory()->create();
        $removed->tags()->attach($tag);
        $kept->tags()->attach($tag);

        app(PostService::class)->delete($removed);

        $this->assertDatabaseHas('post_tag', ['post_id' => $kept->id, 'tag_id' => $tag->id]);
        $this->assertDatabaseCount('post_tag', 1);
    }

    public function test_create_generates_unique_slug_and_syncs_tags(): void
    {
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();
        $data = [
            'title' => 'Однакова назва',
            'body' => 'Текст допису достатньої довжини.',
            'category_id' => $category->id,
            'published_at' => '2026-11-10 09:00:00',
            'tags' => $tags->pluck('id')->all(),
        ];

        $service = app(PostService::class);
        $first = $service->create($data);
        $second = $service->create($data);

        $this->assertNotSame($first->slug, $second->slug);
        $this->assertCount(2, $first->tags);
        $this->assertSame('published', $first->status);
    }
}
