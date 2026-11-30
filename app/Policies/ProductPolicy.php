<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Product $product): bool
    {
        return $product->active && (
            $product->category_id === null
            || $product->category()->where('active', true)->exists()
        );
    }

    public function create(User $user): bool
    {
        return $user->active && $user->isManagerOrAdmin();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->active && $user->isManagerOrAdmin();
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }
}
