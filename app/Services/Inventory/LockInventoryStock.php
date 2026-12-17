<?php

namespace App\Services\Inventory;

use App\Models\InventoryStock;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use LogicException;

class LockInventoryStock
{
    public function forVariant(int $variantId): InventoryStock
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Inventory stock must be locked inside a database transaction.');
        }

        ProductVariant::query()->lockForUpdate()->findOrFail($variantId);

        $warehouse = Warehouse::query()
            ->where('code', Warehouse::MAIN_CODE)
            ->where('is_active', true)
            ->firstOrFail();

        $stock = InventoryStock::query()
            ->where('product_variant_id', $variantId)
            ->where('warehouse_id', $warehouse->getKey())
            ->lockForUpdate()
            ->first();

        if ($stock !== null) {
            return $stock;
        }

        return InventoryStock::query()->create([
            'product_variant_id' => $variantId,
            'warehouse_id' => $warehouse->getKey(),
            'quantity' => 0,
            'reserved_quantity' => 0,
        ]);
    }
}
