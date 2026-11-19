<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    // Only the owner edits. Admins do not edit others' posts.
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    // The owner or an admin can delete posts.
    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }
}