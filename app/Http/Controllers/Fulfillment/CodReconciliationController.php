<?php

namespace App\Http\Controllers\Fulfillment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fulfillment\ReconcileCodCollectionRequest;
use App\Models\CodCollection;
use App\Services\Fulfillment\ReconcileCodCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CodReconciliationController extends Controller
{
    public function index(): View
    {
        return view('admin.cod-reconciliation.index', [
            'collections' => CodCollection::query()
                ->whereDoesntHave('reconciliation')
                ->with(['order:id,order_number,currency,grand_total', 'collector:id,name'])
                ->latest('id')
                ->paginate(30),
        ]);
    }

    public function reconcile(
        ReconcileCodCollectionRequest $request,
        CodCollection $collection,
        ReconcileCodCollection $reconcileCodCollection,
    ): RedirectResponse {
        $reconcileCodCollection->handle(
            $request->user(),
            (int) $collection->getKey(),
            $request->validated('amount'),
            $request->validated('reason'),
        );

        return redirect()->route('admin.cod-reconciliation.index')
            ->with('status', __('COD collection reconciled.'));
    }
}
