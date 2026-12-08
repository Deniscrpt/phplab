<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use RuntimeException;

/**
 * Діагностичний сценарій для перевірки інтеграції Sentry (ЛР № 9).
 * Працює лише в локальному середовищі й лише для автентифікованого користувача —
 * тоді у Sentry разом зі Stack Trace потрапляє секція User (ID, email).
 */
class SentryTestController extends Controller
{
    public function __invoke(): never
    {
        abort_unless(app()->isLocal(), 404);

        throw new RuntimeException('Тестовий виняток для перевірки інтеграції Sentry (ЛР №9)');
    }
}
