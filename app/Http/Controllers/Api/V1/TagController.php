<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\TagService;
use Illuminate\Http\JsonResponse;

class TagController extends Controller
{
    public function __construct(private readonly TagService $tags) {}

    public function index(): JsonResponse
    {
        $tags = $this->tags->listWithPostCounts();

        return response()->json([
            'status' => 'success',
            'count' => $tags->count(),
            'data' => $tags,
        ], 200);
    }

    public function show(Tag $tag): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->tags->withPublishedPosts($tag),
        ], 200);
    }
}
