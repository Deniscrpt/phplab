<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;

/**
 * Статистика блогу (Use Case «Переглянути статистику»).
 */
class PostStatsController extends Controller
{
    public function __construct(private readonly PostService $posts) {}

    public function summary(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->posts->statistics(),
        ], 200);
    }
}
