<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Cart;
use App\Models\User;

class CartPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Cart $cart): bool
    {
        return $user->active && $cart->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Cart $cart): bool
    {
        return $this->view($user, $cart);
    }

    public function delete(User $user, Cart $cart): bool
    {
        return $this->view($user, $cart);
    }
}
