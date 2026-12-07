<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * REST API v1 для допису. «Тонкий» контролер: приймає запит,
 * перевіряє права (PostPolicy), передає дані в PostService,
 * формує JSON-відповідь через PostResource.
 */
class PostController extends Controller
{
    public function __construct(private readonly PostService $posts) {}

    #[OA\Get(
        path: '/posts',
        summary: 'Отримати список опублікованих дописів із пагінацією',
        tags: ['Posts'],
        parameters: [
            new OA\Parameter(name: 'category_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'tag_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [new OA\Response(response: 200, description: 'Успішне отримання списку')]
    )]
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
            'data' => PostResource::collection($posts->items()),
        ], 200);
    }

    #[OA\Post(
        path: '/posts',
        summary: 'Створити новий допис',
        security: [['bearerAuth' => []]],
        tags: ['Posts'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'body', 'category_id'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Вступ до Laravel'),
                    new OA\Property(property: 'body', type: 'string', example: 'Текст допису достатньої довжини.'),
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'published_at', type: 'string', format: 'date-time', nullable: true),
                    new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'integer'), example: [1, 2]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Допис успішно створено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ (відсутній токен)'),
            new OA\Response(response: 422, description: 'Помилка валідації вхідних даних'),
        ]
    )]
    public function store(StorePostRequest $request): JsonResponse
    {
        $this->authorize('create', Post::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $post = $this->posts->create($data);

        return response()->json([
            'status' => 'created',
            'data' => new PostResource($post),
        ], 201);
    }

    #[OA\Get(
        path: '/posts/{id}',
        summary: 'Отримати допис за ідентифікатором',
        tags: ['Posts'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Допис знайдено'),
            new OA\Response(response: 404, description: 'Допис не знайдено'),
        ]
    )]
    public function show(string $id): JsonResponse
    {
        $post = $this->posts->find((int) $id);

        if ($post === null) {
            return $this->notFound();
        }

        return response()->json(['status' => 'success', 'data' => new PostResource($post)], 200);
    }

    #[OA\Put(
        path: '/posts/{id}',
        summary: 'Оновити власний допис',
        security: [['bearerAuth' => []]],
        tags: ['Posts'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Оновлений заголовок'),
                    new OA\Property(property: 'body', type: 'string', example: 'Оновлений текст допису.'),
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'integer'), example: [1]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Допис оновлено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено: допис належить іншому користувачу'),
            new OA\Response(response: 404, description: 'Допис не знайдено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(UpdatePostRequest $request, string $id): JsonResponse
    {
        $post = $this->posts->find((int) $id);

        if ($post === null) {
            return $this->notFound();
        }

        $this->authorize('update', $post);

        $post = $this->posts->update($post, $request->validated());

        return response()->json(['status' => 'updated', 'data' => new PostResource($post)], 200);
    }

    #[OA\Delete(
        path: '/posts/{id}',
        summary: 'Видалити власний допис',
        security: [['bearerAuth' => []]],
        tags: ['Posts'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Допис видалено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено: допис належить іншому користувачу'),
            new OA\Response(response: 404, description: 'Допис не знайдено'),
        ]
    )]
    public function destroy(string $id): JsonResponse
    {
        $post = $this->posts->find((int) $id);

        if ($post === null) {
            return $this->notFound();
        }

        $this->authorize('delete', $post);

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
