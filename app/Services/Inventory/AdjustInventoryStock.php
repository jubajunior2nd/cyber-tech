<?php

namespace App\Services\Inventory;

use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use LogicException;

class AdjustInventoryStock
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly LockInventoryStock $lockInventoryStock,
    ) {}

    public function handle(User $actor, ProductVariant $variant, int $quantityDelta, string $reason): InventoryStock
    {
        Gate::forUser($actor)->authorize('inventory.stock.view');
        Gate::forUser($actor)->authorize('inventory.stock.adjust');

        $reason = trim($reason);

        if ($reason === '' || $quantityDelta === 0) {
            throw ValidationException::withMessages([
                $reason === '' ? 'reason' : 'quantity_delta' => $reason === ''
                    ? __('A reason is required.')
                    : __('The quantity change cannot be zero.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $variant, $quantityDelta, $reason): InventoryStock {
            Gate::forUser($actor)->authorize('inventory.stock.view');
            Gate::forUser($actor)->authorize('inventory.stock.adjust');

            $stock = $this->lockInventoryStock->forVariant((int) $variant->getKey());
            $before = $this->snapshot($stock);
            $newQuantity = $stock->quantity + $quantityDelta;

            if ($newQuantity < $stock->reserved_quantity) {
                throw ValidationException::withMessages([
                    'quantity_delta' => __('The adjustment cannot reduce stock below the reserved quantity.'),
                ]);
            }

            if ($newQuantity < 0 || $newQuantity > 4_294_967_295) {
                throw ValidationException::withMessages([
                    'quantity_delta' => __('The resulting stock quantity is outside the supported range.'),
                ]);
            }

            $stock->quantity = $newQuantity;
            $stock->save();

            $movement = InventoryMovement::query()->create([
                'inventory_stock_id' => $stock->getKey(),
                'actor_id' => $actor->getKey(),
                'type' => 'adjustment',
                'quantity_delta' => $quantityDelta,
                'reserved_delta' => 0,
                'reason' => $reason,
            ]);

            $this->auditLogger->record(
                $actor,
                'inventory.stock.adjusted',
                $movement,
                $before,
                $this->snapshot($stock),
                $reason,
            );

            return $stock;
        });
    }

    /**
     * @return array{quantity: int, reserved_quantity: int, available_quantity: int}
     */
    private function snapshot(InventoryStock $stock): array
    {
        if ($stock->reserved_quantity > $stock->quantity) {
            throw new LogicException('Reserved inventory exceeds physical stock.');
        }

        return [
            'quantity' => $stock->quantity,
            'reserved_quantity' => $stock->reserved_quantity,
            'available_quantity' => $stock->quantity - $stock->reserved_quantity,
        ];
    }
}
