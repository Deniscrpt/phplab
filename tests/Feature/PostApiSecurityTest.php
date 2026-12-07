<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Безпека REST API: автентифікація (Sanctum, 401) та авторизація (PostPolicy, 403).
 */
class PostApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(User $owner): Post
    {
        return Post::factory()->published()->create([
            'user_id' => $owner->id,
            'category_id' => Category::factory()->create()->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'title' => 'Новий допис про Sanctum',
            'body' => 'Текст допису достатньої довжини для валідації.',
            'category_id' => Category::factory()->create()->id,
            'published_at' => '2026-11-10 09:00:00',
        ];
    }

    public function test_guest_can_read_posts_list(): void
    {
        $this->makePost(User::factory()->create());

        $this->getJson('/api/v1/posts')->assertOk();
    }

    public function test_unauthenticated_user_cannot_create_post(): void
    {
        $this->postJson('/api/v1/posts', $this->validPayload())->assertStatus(401);
    }

    public function test_unauthenticated_request_gets_json_401_without_accept_header(): void
    {
        $this->post('/api/v1/posts', [])->assertStatus(401);
    }

    public function test_authenticated_user_can_create_post_and_becomes_owner(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/posts', $this->validPayload())
            ->assertStatus(201)
            ->assertJsonPath('data.owner_id', $user->id);

        $this->assertDatabaseHas('posts', ['title' => 'Новий допис про Sanctum', 'user_id' => $user->id]);
    }

    public function test_user_cannot_update_another_users_post(): void
    {
        $post = $this->makePost(User::factory()->create());
        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/v1/posts/{$post->id}", ['title' => 'Злам заголовка'])
            ->assertStatus(403);

        $this->assertDatabaseMissing('posts', ['id' => $post->id, 'title' => 'Злам заголовка']);
    }

    public function test_user_cannot_delete_another_users_post(): void
    {
        $post = $this->makePost(User::factory()->create());
        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson("/api/v1/posts/{$post->id}")->assertStatus(403);
        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    public function test_owner_can_update_and_delete_own_post(): void
    {
        $owner = User::factory()->create();
        $post = $this->makePost($owner);
        Sanctum::actingAs($owner);

        $this->putJson("/api/v1/posts/{$post->id}", ['title' => 'Мій новий заголовок'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Мій новий заголовок');

        $this->deleteJson("/api/v1/posts/{$post->id}")->assertOk();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_post_without_owner_cannot_be_changed(): void
    {
        $post = Post::factory()->published()->create(['user_id' => null]);
        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson("/api/v1/posts/{$post->id}")->assertStatus(403);
    }

    public function test_login_returns_token_and_token_works(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $token = $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/posts', $this->validPayload())
            ->assertStatus(201);
    }

    public function test_login_with_wrong_password_returns_422(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}
