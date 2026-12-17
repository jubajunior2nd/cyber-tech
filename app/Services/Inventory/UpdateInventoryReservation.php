<?php

namespace App\Services\Inventory;

use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\InventoryStock;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class UpdateInventoryReservation
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly LockInventoryStock $lockInventoryStock,
    ) {}

    public function release(int $reservationId, User $actor, string $reason): bool
    {
        return $this->transition($reservationId, $actor, $reason, 'released');
    }

    public function consume(int $reservationId, User $actor, string $reason): bool
    {
        return $this->transition($reservationId, $actor, $reason, 'consumed');
    }

    public function expire(int $reservationId): bool
    {
        return $this->transition($reservationId, null, __('Reservation expired.'), 'expired');
    }

    /**
     * @param  'released'|'consumed'|'expired'  $targetStatus
     */
    private function transition(
        int $reservationId,
        ?User $actor,
        string $reason,
        string $targetStatus,
    ): bool {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('A reason is required.')]);
        }

        $initialReservation = InventoryReservation::query()->findOrFail($reservationId);
        $initialStock = InventoryStock::query()->findOrFail($initialReservation->inventory_stock_id);

        return DB::transaction(function () use (
            $reservationId,
            $initialStock,
            $actor,
            $reason,
            $targetStatus,
        ): bool {
            $stock = $this->lockInventoryStock->forVariant((int) $initialStock->product_variant_id);

            if ($stock->getKey() !== $initialStock->getKey()) {
                throw new LogicException('Reservation stock changed unexpectedly.');
            }

            $reservation = InventoryReservation::query()->lockForUpdate()->findOrFail($reservationId);

            if ($reservation->status !== 'active') {
                return false;
            }

            if ($targetStatus === 'expired' && $reservation->expires_at->isFuture()) {
                return false;
            }

            if ($stock->quantity < 0 || $stock->reserved_quantity < 0 || $stock->reserved_quantity > $stock->quantity) {
                throw new LogicException('Inventory stock quantity invariants are not satisfied.');
            }

            if ($stock->reserved_quantity < $reservation->quantity) {
                throw new LogicException('Reserved inventory is lower than its active reservations.');
            }

            $before = [
                'status' => $reservation->status,
                'quantity' => $reservation->quantity,
                'stock_quantity' => $stock->quantity,
                'reserved_quantity' => $stock->reserved_quantity,
            ];
            $stock->reserved_quantity -= $reservation->quantity;

            $quantityDelta = 0;

            if ($targetStatus === 'consumed') {
                if ($stock->quantity < $reservation->quantity) {
                    throw new LogicException('A reserved quantity exceeds physical stock.');
                }

                $stock->quantity -= $reservation->quantity;
                $quantityDelta = -$reservation->quantity;
            }

            $stock->save();
            $reservation->status = $targetStatus;
            $reservation->save();

            $movement = InventoryMovement::query()->create([
                'inventory_stock_id' => $stock->getKey(),
                'inventory_reservation_id' => $reservation->getKey(),
                'actor_id' => $actor?->getKey(),
                'type' => $targetStatus,
                'quantity_delta' => $quantityDelta,
                'reserved_delta' => -$reservation->quantity,
                'reason' => $reason,
            ]);

            $this->auditLogger->record(
                $actor,
                "inventory.reservation.{$targetStatus}",
                $reservation,
                $before,
                [
                    'status' => $reservation->status,
                    'quantity' => $reservation->quantity,
                    'stock_quantity' => $stock->quantity,
                    'reserved_quantity' => $stock->reserved_quantity,
                    'movement_id' => $movement->getKey(),
                ],
                $reason,
            );

            return true;
        });
    }
}
