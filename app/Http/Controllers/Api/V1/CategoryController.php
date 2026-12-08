<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(): JsonResponse
    {
        $categories = $this->categories->listWithPostCounts();

        return response()->json([
            'status' => 'success',
            'count' => $categories->count(),
            'data' => $categories,
        ], 200);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->categories->withPublishedPosts($category),
        ], 200);
    }
}
