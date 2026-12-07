<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BladeViewsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Створює автора, входить під ним і повертає його опублікований допис.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function ownPost(array $attributes = []): Post
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        return Post::factory()->published()->create(['user_id' => $owner->id, ...$attributes]);
    }

    public function test_home_page_is_available(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Перейти до стрічки');
    }

    public function test_index_table_shows_relations_and_actions(): void
    {
        $category = Category::factory()->create(['name' => 'Технології']);
        $tag = Tag::factory()->create(['name' => 'Laravel']);
        $post = $this->ownPost([
            'category_id' => $category->id,
            'title' => 'Допис для таблиці',
        ]);
        $post->tags()->attach($tag->id);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Допис для таблиці')
            ->assertSee('Технології')
            ->assertSee('Laravel')
            ->assertSee('Редаг.')
            ->assertSee('value="DELETE"', false);
    }

    public function test_edit_form_is_prefilled_with_method_spoofing(): void
    {
        $category = Category::factory()->create(['name' => 'Подорожі']);
        $tag = Tag::factory()->create(['name' => 'Гори']);
        $post = $this->ownPost([
            'category_id' => $category->id,
            'title' => 'Допис для редагування',
        ]);
        $post->tags()->attach($tag->id);

        $this->get("/blog/{$post->id}/edit")
            ->assertOk()
            ->assertSee('Допис для редагування')
            ->assertSee('Подорожі')
            ->assertSee('value="PUT"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('checked', false);
    }

    public function test_update_changes_post_and_syncs_tags(): void
    {
        $post = $this->ownPost();
        $oldTag = Tag::factory()->create();
        $newTag = Tag::factory()->create();
        $post->tags()->attach($oldTag->id);

        $this->put("/blog/{$post->id}", [
            'title' => 'Оновлений заголовок',
            'body' => 'Оновлений текст допису достатньої довжини.',
            'category_id' => $post->category_id,
            'published_at' => '2026-11-11T10:00',
            'tags' => [$newTag->id],
        ])->assertRedirect(route('blog.show', $post))
            ->assertSessionHas('status', 'Допис оновлено.');

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'Оновлений заголовок']);
        $this->assertDatabaseHas('post_tag', ['post_id' => $post->id, 'tag_id' => $newTag->id]);
        $this->assertDatabaseMissing('post_tag', ['post_id' => $post->id, 'tag_id' => $oldTag->id]);
    }

    public function test_update_without_checked_tags_clears_pivot(): void
    {
        $post = $this->ownPost();
        $post->tags()->attach(Tag::factory()->create()->id);

        $this->put("/blog/{$post->id}", [
            'title' => 'Допис без тегів',
            'body' => 'Текст допису достатньої довжини.',
            'category_id' => $post->category_id,
            'published_at' => '2026-11-11T10:00',
        ])->assertRedirect();

        $this->assertDatabaseCount('post_tag', 0);
    }

    public function test_update_with_empty_date_makes_draft(): void
    {
        $post = $this->ownPost();

        $this->put("/blog/{$post->id}", [
            'title' => 'Знову чернетка',
            'body' => 'Текст допису достатньої довжини.',
            'category_id' => $post->category_id,
            'published_at' => '',
        ])->assertRedirect();

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'status' => 'draft']);
    }

    public function test_update_validation_errors_are_flashed(): void
    {
        $post = $this->ownPost();

        $this->put("/blog/{$post->id}", ['title' => '', 'body' => 'коротко'])
            ->assertSessionHasErrors(['title', 'body']);
    }

    public function test_validation_errors_are_rendered_in_form(): void
    {
        $this->actingAs(User::factory()->create());

        $this->followingRedirects()
            ->from('/blog/create')
            ->post('/blog', ['title' => 'ab'])
            ->assertSee('is-invalid', false)
            ->assertSee('Виправте помилки у формі нижче.');
    }

    public function test_old_input_is_kept_after_validation_error(): void
    {
        $this->actingAs(User::factory()->create());

        $this->followingRedirects()
            ->from('/blog/create')
            ->post('/blog', ['title' => 'Збережений заголовок', 'body' => 'коротко'])
            ->assertSee('Збережений заголовок');
    }

    public function test_flash_message_is_shown_after_delete(): void
    {
        $post = $this->ownPost();

        $this->followingRedirects()
            ->delete("/blog/{$post->id}")
            ->assertSee('alert-success', false)
            ->assertSee('Допис видалено.');
    }
}
