<?php

namespace App\Services\Inventory;

use App\Models\InventoryReservation;

class ExpireInventoryReservations
{
    public function __construct(private readonly UpdateInventoryReservation $updateReservation) {}

    public function run(): int
    {
        $expiredCount = 0;

        InventoryReservation::query()
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($reservations) use (&$expiredCount): void {
                foreach ($reservations as $reservation) {
                    if ($this->updateReservation->expire((int) $reservation->getKey())) {
                        $expiredCount++;
                    }
                }
            });

        return $expiredCount;
    }
}
