<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendPostCreatedNotificationJob;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\PostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Рефакторинг ЛР № 9: атомарне збереження зв'язків, черги (Queue::fake())
 * та ідентичність результату Web- та API-контролерів (спільний PostService).
 */
class PostCrudRefactoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_post_with_tags_and_dispatch_job(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/posts', [
            'title' => 'Архітектурний курс Laravel',
            'body' => 'Текст допису про чисту архітектуру та сервісний шар.',
            'published_at' => '2026-11-10 09:00:00',
            'category_id' => $category->id,
            'tags' => $tags->pluck('id')->toArray(),
        ])->assertStatus(201)
            ->assertJsonPath('data.title', 'Архітектурний курс Laravel');

        $this->assertDatabaseHas('posts', [
            'title' => 'Архітектурний курс Laravel',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseCount('post_tag', 2);

        Queue::assertPushed(SendPostCreatedNotificationJob::class);
    }

    public function test_job_is_not_dispatched_when_validation_fails(): void
    {
        Queue::fake();

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/posts', ['title' => 'ab'])->assertStatus(422);

        $this->assertDatabaseCount('posts', 0);
        Queue::assertNothingPushed();
    }

    public function test_web_and_api_controllers_produce_identical_database_state(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();
        $payload = [
            'body' => 'Текст допису достатньої довжини для валідації.',
            'published_at' => '2026-11-10 09:00:00',
            'category_id' => $category->id,
        ];

        // 1. Web-маршрут (сесійна автентифікація)
        $this->actingAs($user)
            ->post('/blog', ['title' => 'Допис через Web', ...$payload])
            ->assertRedirect();

        // 2. API-маршрут (токен Sanctum)
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/posts', ['title' => 'Допис через API', ...$payload])
            ->assertStatus(201);

        $this->assertDatabaseCount('posts', 2);
        $this->assertDatabaseHas('posts', ['title' => 'Допис через Web', 'status' => 'published', 'user_id' => $user->id]);
        $this->assertDatabaseHas('posts', ['title' => 'Допис через API', 'status' => 'published', 'user_id' => $user->id]);

        Queue::assertPushed(SendPostCreatedNotificationJob::class, 2);
    }

    public function test_job_handle_runs_without_errors(): void
    {
        $post = Post::factory()->published()->create();

        (new SendPostCreatedNotificationJob($post))->handle(new PostService);

        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }
}
