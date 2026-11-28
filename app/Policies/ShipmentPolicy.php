<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isManagerOrAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $user->active && $shipment->order()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return false;
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return false;
    }
}
