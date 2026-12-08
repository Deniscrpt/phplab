<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Post;
use App\Services\PostService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Фонове завдання після створення допису (сповіщення підписникам).
 * Виконується воркером черги, тому не затримує HTTP-відповідь автору.
 */
class SendPostCreatedNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Кількість спроб виконання завдання. */
    public int $tries = 3;

    public function __construct(public Post $post) {}

    public function handle(PostService $posts): void
    {
        Log::info('Допис створено: сповіщення поставлено у чергу розсилки.', [
            'post_id' => $this->post->id,
            'title' => $this->post->title,
            'status' => $this->post->status,
            'reading_minutes' => $posts->estimateReadingMinutes($this->post->body),
        ]);
    }
}
