<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PostService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Unit-тест чистої бізнес-логіки: без БД, без HTTP, без запуску ядра Laravel.
 */
class PostServiceMetricsTest extends TestCase
{
    private PostService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PostService;
    }

    public function test_short_text_takes_one_minute(): void
    {
        $this->assertSame(1, $this->service->estimateReadingMinutes('Один два три'));
    }

    public function test_reading_time_is_rounded_up(): void
    {
        $text = implode(' ', array_fill(0, 201, 'слово'));

        $this->assertSame(2, $this->service->estimateReadingMinutes($text));
    }

    public function test_exact_multiple_of_speed_is_not_rounded_up(): void
    {
        $text = implode(' ', array_fill(0, 400, 'слово'));

        $this->assertSame(2, $this->service->estimateReadingMinutes($text));
    }

    public function test_empty_text_takes_zero_minutes(): void
    {
        $this->assertSame(0, $this->service->estimateReadingMinutes('   '));
    }

    public function test_throws_exception_for_invalid_speed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->estimateReadingMinutes('Текст', 0);
    }
}
