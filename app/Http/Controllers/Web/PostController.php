<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Models\Post;
use App\Services\PostService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Веб-інтерфейс блогу (Blade). Використовує той самий PostService,
 * що й Api\V1\PostController, тому бізнес-логіка не дублюється.
 * Параметр {post} розвʼязується через Implicit Route Model Binding.
 */
class PostController extends Controller
{
    public function __construct(private readonly PostService $posts) {}

    public function index(): View
    {
        return view('posts.index', [
            'posts' => $this->posts->paginatePublished(null, null, 9),
        ]);
    }

    public function create(): View
    {
        return view('posts.create', [
            'categories' => $this->posts->categories(),
            'tags' => $this->posts->tags(),
        ]);
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $post = $this->posts->create($data);

        return redirect()
            ->route('blog.show', $post)
            ->with('status', 'Допис створено.');
    }

    public function show(Post $post): View
    {
        return view('posts.show', [
            'post' => $this->posts->withRelations($post),
        ]);
    }

    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        return view('posts.edit', [
            // Прив'язані теги потрібні для відмітки чекбоксів (lazy loading заборонено)
            'post' => $this->posts->withRelations($post),
            'categories' => $this->posts->categories(),
            'tags' => $this->posts->tags(),
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $this->authorize('update', $post);

        $data = $request->validated();
        // Якщо жоден чекбокс не відмічено, поле tags не надсилається — це означає «без тегів»
        $data['tags'] ??= [];

        $this->posts->update($post, $data);

        return redirect()
            ->route('blog.show', $post)
            ->with('status', 'Допис оновлено.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        $this->posts->delete($post);

        return redirect()
            ->route('blog.index')
            ->with('status', 'Допис видалено.');
    }
}
