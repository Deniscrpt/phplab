<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

/**
 * Правила доступу до допису: читати можуть усі, створювати — автентифіковані,
 * змінювати й видаляти — лише власник. Один клас для Web та Api\V1.
 */
class PostPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Post $post): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Post $post): bool
    {
        return $this->isOwner($user, $post);
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->isOwner($user, $post);
    }

    private function isOwner(User $user, Post $post): bool
    {
        // Дописи без власника (user_id = null) не належать нікому
        return $post->user_id !== null && (int) $post->user_id === (int) $user->id;
    }
}
