<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST API v1 для допису. «Тонкий» контролер: приймає запит,
 * передає дані в PostService, формує JSON-відповідь.
 */
class PostController extends Controller
{
    public function __construct(private readonly PostService $posts) {}

    public function index(Request $request): JsonResponse
    {
        $posts = $this->posts->paginatePublished(
            $request->filled('category_id') ? $request->integer('category_id') : null,
            $request->filled('tag_id') ? $request->integer('tag_id') : null,
        );

        return response()->json([
            'status' => 'success',
            'count' => $posts->count(),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
            'data' => $posts->items(),
        ], 200);
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $this->posts->create($request->validated());

        return response()->json([
            'status' => 'created',
            'data' => $post,
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $post = $this->posts->find((int) $id);

        if ($post === null) {
            return $this->notFound();
        }

        return response()->json(['status' => 'success', 'data' => $post], 200);
    }

    public function update(UpdatePostRequest $request, string $id): JsonResponse
    {
        $post = $this->posts->find((int) $id);

        if ($post === null) {
            return $this->notFound();
        }

        $post = $this->posts->update($post, $request->validated());

        return response()->json(['status' => 'updated', 'data' => $post], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $post = $this->posts->find((int) $id);

        if ($post === null) {
            return $this->notFound();
        }

        $this->posts->delete($post);

        return response()->json(['status' => 'deleted'], 200);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Допис із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }
}
