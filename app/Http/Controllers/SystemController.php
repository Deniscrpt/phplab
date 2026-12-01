<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class SystemController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'OK',
            'timestamp' => now(),
        ]);
    }

    public function about(): JsonResponse
    {
        return response()->json([
            'project' => 'Інтернет-блог',
            'laboratory' => 6,
            'author' => 'Гошовський Д. М., КН-41',
        ]);
    }
}
