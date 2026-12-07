<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebPostTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_page_lists_published_posts(): void
    {
        Post::factory()->published()->create(['title' => 'Привіт Blade']);
        Post::factory()->draft()->create(['title' => 'Прихована чернетка']);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Привіт Blade')
            ->assertDontSee('Прихована чернетка');
    }

    public function test_show_page_uses_route_model_binding(): void
    {
        $post = Post::factory()->published()->create(['title' => 'Окремий допис']);

        $this->get('/blog/'.$post->id)->assertOk()->assertSee('Окремий допис');
        $this->get('/blog/999')->assertNotFound();
    }

    public function test_create_form_contains_csrf_token(): void
    {
        Category::factory()->create(['name' => 'Новини']);

        $this->actingAs(User::factory()->create())
            ->get('/blog/create')
            ->assertOk()
            ->assertSee('_token', false)
            ->assertSee('Новини');
    }

    public function test_store_creates_post_and_redirects(): void
    {
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/blog', [
            'title' => 'Допис із веб-форми',
            'body' => 'Текст допису достатньої довжини.',
            'category_id' => $category->id,
            'published_at' => '2026-11-10 09:00:00',
            'tags' => [$tag->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('posts', ['title' => 'Допис із веб-форми', 'status' => 'published', 'user_id' => $user->id]);
        $this->assertDatabaseCount('post_tag', 1);
    }

    public function test_store_validation_errors_are_flashed_to_session(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/blog', [])
            ->assertSessionHasErrors(['title', 'body', 'category_id']);
    }

    public function test_destroy_removes_post_and_pivot_rows(): void
    {
        $owner = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $owner->id]);
        $post->tags()->attach(Tag::factory()->create());

        $this->actingAs($owner)->delete('/blog/'.$post->id)->assertRedirect('/blog');

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        $this->assertDatabaseCount('post_tag', 0);
    }

    public function test_web_and_api_channels_produce_identical_state(): void
    {
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();
        $payload = [
            'body' => 'Текст допису достатньої довжини.',
            'category_id' => $category->id,
            'published_at' => '2026-11-10 09:00:00',
            'tags' => [$tag->id],
        ];

        $user = User::factory()->create();

        $this->actingAs($user)->post('/blog', ['title' => 'Через веб', ...$payload])->assertRedirect();

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/posts', ['title' => 'Через API', ...$payload])
            ->assertCreated();

        $web = Post::where('title', 'Через веб')->firstOrFail();
        $api = Post::where('title', 'Через API')->firstOrFail();

        $this->assertSame($web->status, $api->status);
        $this->assertSame($web->category_id, $api->category_id);
        $this->assertSame(
            $web->tags()->pluck('tags.id')->all(),
            $api->tags()->pluck('tags.id')->all()
        );
    }
}
