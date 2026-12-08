<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class AboutController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'project' => 'Інтернет-блог',
            'laboratory' => 9,
            'author' => 'Гошовський Д. М., КН-41',
        ]);
    }
}
