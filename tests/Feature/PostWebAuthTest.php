<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Автентифікація та авторизація вебінтерфейсу (сесії, PostPolicy, @auth / @can).
 */
class PostWebAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(User $owner): Post
    {
        return Post::factory()->published()->create([
            'user_id' => $owner->id,
            'category_id' => Category::factory()->create()->id,
        ]);
    }

    public function test_guest_is_redirected_to_login_when_accessing_create_page(): void
    {
        $this->get('/blog/create')->assertRedirect('/login');
    }

    public function test_guest_cannot_delete_post(): void
    {
        $post = $this->makePost(User::factory()->create());

        $this->delete("/blog/{$post->id}")->assertRedirect('/login');
        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    public function test_authenticated_user_cannot_edit_another_users_post_via_web(): void
    {
        $post = $this->makePost(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get("/blog/{$post->id}/edit")
            ->assertStatus(403);
    }

    public function test_authenticated_user_cannot_delete_another_users_post_via_web(): void
    {
        $post = $this->makePost(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->delete("/blog/{$post->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    public function test_owner_can_open_edit_form(): void
    {
        $owner = User::factory()->create();
        $post = $this->makePost($owner);

        $this->actingAs($owner)->get("/blog/{$post->id}/edit")->assertOk();
    }

    public function test_guest_does_not_see_management_buttons(): void
    {
        $this->makePost(User::factory()->create());

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Увійти')
            ->assertDontSee('Редаг.')
            ->assertDontSee('value="DELETE"', false);
    }

    public function test_buttons_are_visible_only_for_own_posts(): void
    {
        $owner = User::factory()->create();
        $this->makePost($owner);

        $this->actingAs($owner)->get('/blog')->assertSee('Редаг.');
        $this->actingAs(User::factory()->create())->get('/blog')->assertDontSee('Редаг.');
    }

    public function test_user_can_login_and_logout_via_web_forms(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('blog.index'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_login_with_wrong_password_shows_error(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_creates_user_and_logs_in(): void
    {
        $this->post('/register', [
            'name' => 'Новий Автор',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('blog.index'));

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
        $this->assertAuthenticated();
    }
}
