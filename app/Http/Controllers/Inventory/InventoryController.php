<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustInventoryRequest;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\Inventory\AdjustInventoryStock;
use App\Services\Inventory\ValidatedInventoryInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        $warehouse = Warehouse::query()
            ->where('code', Warehouse::MAIN_CODE)
            ->where('is_active', true)
            ->firstOrFail();

        return view('inventory.stock.index', [
            'warehouse' => $warehouse,
            'variants' => ProductVariant::query()
                ->with([
                    'product:id,name',
                    'inventoryStocks' => fn ($stocks) => $stocks->where('warehouse_id', $warehouse->getKey()),
                ])
                ->orderBy('sku')
                ->paginate(30),
        ]);
    }

    public function movements(): View
    {
        return view('inventory.movements.index', [
            'movements' => InventoryMovement::query()
                ->with(['stock.variant.product', 'stock.warehouse', 'actor'])
                ->latest('id')
                ->paginate(30),
        ]);
    }

    public function adjust(
        AdjustInventoryRequest $request,
        ProductVariant $variant,
        AdjustInventoryStock $adjustInventoryStock,
    ): RedirectResponse {
        $input = ValidatedInventoryInput::adjustment($request->validated());

        $adjustInventoryStock->handle(
            $request->user(),
            $variant,
            $input['quantity_delta'],
            $input['reason'],
        );

        return redirect()->route('inventory.stock.index')->with('status', __('Inventory updated.'));
    }
}
