<?php

namespace App\Services\Inventory;

use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\InventoryStock;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class ReserveInventory
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly LockInventoryStock $lockInventoryStock,
    ) {}

    public function handle(
        ProductVariant $variant,
        int $quantity,
        DateTimeInterface $expiresAt,
        string $reason,
        ?User $actor = null,
    ): InventoryReservation {
        $reason = trim($reason);

        if ($quantity < 1 || $reason === '' || $expiresAt <= now()) {
            throw ValidationException::withMessages([
                'reservation' => __('A positive quantity, a future expiry time, and a reason are required.'),
            ]);
        }

        return DB::transaction(function () use ($variant, $quantity, $expiresAt, $reason, $actor): InventoryReservation {
            $stock = $this->lockInventoryStock->forVariant((int) $variant->getKey());
            $this->assertStockInvariant($stock);

            if ($stock->quantity - $stock->reserved_quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('There is not enough available stock to create this reservation.'),
                ]);
            }

            $reservation = InventoryReservation::query()->create([
                'inventory_stock_id' => $stock->getKey(),
                'quantity' => $quantity,
                'status' => 'active',
                'expires_at' => $expiresAt,
            ]);

            $stock->reserved_quantity += $quantity;
            $stock->save();

            InventoryMovement::query()->create([
                'inventory_stock_id' => $stock->getKey(),
                'inventory_reservation_id' => $reservation->getKey(),
                'actor_id' => $actor?->getKey(),
                'type' => 'reserved',
                'quantity_delta' => 0,
                'reserved_delta' => $quantity,
                'reason' => $reason,
            ]);

            $this->auditLogger->record(
                $actor,
                'inventory.reservation.created',
                $reservation,
                null,
                [
                    'inventory_stock_id' => $stock->getKey(),
                    'quantity' => $quantity,
                    'status' => 'active',
                    'expires_at' => $reservation->expires_at->toIso8601String(),
                ],
                $reason,
            );

            return $reservation;
        });
    }

    private function assertStockInvariant(InventoryStock $stock): void
    {
        if ($stock->quantity < 0 || $stock->reserved_quantity < 0 || $stock->reserved_quantity > $stock->quantity) {
            throw new LogicException('Inventory stock quantity invariants are not satisfied.');
        }
    }
}
