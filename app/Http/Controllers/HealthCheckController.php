<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Invokable-контролер перевірки стану сервісу (замість замикання в routes).
 */
class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'OK',
            'timestamp' => now(),
        ]);
    }
}
