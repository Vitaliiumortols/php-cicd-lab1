<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

class TagPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Tag $tag): bool
    {
        return $tag->active || $user?->isAdmin() === true;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->isAdmin();
    }

    public function update(User $user, Tag $tag): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $this->create($user);
    }
}
