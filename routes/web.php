<?php

use App\Http\Controllers\Catalog\BrandController;
use App\Http\Controllers\Catalog\CategoryController;
use App\Http\Controllers\Catalog\ProductController;
use App\Http\Controllers\Catalog\ProductMediaController;
use App\Http\Controllers\Catalog\ProductVariantController;
use App\Http\Controllers\Checkout\CartController;
use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Checkout\CheckoutSettingsController;
use App\Http\Controllers\Checkout\TaxCategoryController;
use App\Http\Controllers\Customers\CustomerAddressController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Fulfillment\CodReconciliationController;
use App\Http\Controllers\Fulfillment\FulfillmentController;
use App\Http\Controllers\Identity\CoreUserController;
use App\Http\Controllers\Identity\StaffController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Orders\AdminOrderController;
use App\Http\Controllers\Orders\OrdersController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health/ready', function () {
    $databaseAvailable = true;
    $cacheAvailable = true;

    try {
        DB::select('SELECT 1');
    } catch (Throwable) {
        $databaseAvailable = false;
    }

    $cacheKey = 'health.ready.'.bin2hex(random_bytes(8));

    try {
        Cache::store()->put($cacheKey, true, 10);
        $cacheAvailable = Cache::store()->get($cacheKey) === true;
        Cache::store()->forget($cacheKey);
    } catch (Throwable) {
        $cacheAvailable = false;
    }

    $healthy = $databaseAvailable && $cacheAvailable;

    return response()->json([
        'status' => $healthy ? 'ready' : 'unavailable',
        'checks' => [
            'database' => $databaseAvailable,
            'cache' => $cacheAvailable,
        ],
    ], $healthy ? 200 : 503);
})->name('health.ready');

Route::get('/', [StorefrontController::class, 'index'])->name('home');
Route::get('/products/{slug}', [StorefrontController::class, 'show'])
    ->where('slug', '[A-Za-z0-9-]+')
    ->name('storefront.products.show');
Route::get('/orders/lookup', [OrdersController::class, 'lookupForm'])->name('orders.lookup');
Route::post('/orders/lookup', [OrdersController::class, 'lookup'])
    ->middleware('throttle:5,1')
    ->name('orders.lookup.store');
Route::get('/orders', [OrdersController::class, 'index'])
    ->middleware(['auth', 'account.active'])
    ->name('orders.index');
Route::get('/orders/{orderNumber}', [OrdersController::class, 'show'])
    ->middleware('account.active')
    ->where('orderNumber', '[A-Za-z0-9-]+')
    ->name('orders.show');

Route::get('/cart', [CartController::class, 'index'])->middleware('account.active')->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])
    ->middleware(['account.active', 'throttle:30,1'])
    ->name('cart.items.store');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])
    ->middleware(['account.active', 'throttle:60,1'])
    ->whereNumber('item')
    ->name('cart.items.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])
    ->middleware(['account.active', 'throttle:60,1'])
    ->whereNumber('item')
    ->name('cart.items.destroy');
Route::get('/checkout', [CheckoutController::class, 'show'])->middleware('account.active')->name('checkout.show');
Route::post('/checkout/validate', [CheckoutController::class, 'validate'])
    ->middleware(['account.active', 'throttle:10,1'])
    ->name('checkout.validate');
Route::post('/checkout/orders', [CheckoutController::class, 'store'])
    ->middleware(['account.active', 'throttle:5,1'])
    ->name('checkout.orders.store');

Route::middleware(['auth', 'account.active', 'staff.mfa'])
    ->prefix('account/addresses')
    ->name('account.addresses.')
    ->controller(CustomerAddressController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::get('/{address}/edit', 'edit')->whereNumber('address')->name('edit');
        Route::put('/{address}', 'update')->whereNumber('address')->name('update');
        Route::delete('/{address}', 'destroy')->whereNumber('address')->name('destroy');
    });

Route::middleware(['auth', 'account.active', 'staff.mfa'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
])->prefix('catalog')->name('catalog.')->group(function () {
    Route::middleware('can:catalog.products.view')->group(function () {
        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::get('products/{product}/variants', [ProductVariantController::class, 'index'])
            ->name('products.variants.index');
    });

    Route::middleware('can:catalog.products.create')->group(function () {
        Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('products', [ProductController::class, 'store'])->name('products.store');
    });

    Route::middleware('can:catalog.products.update')->group(function () {
        Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('products/{product}/media', [ProductMediaController::class, 'store'])
            ->name('products.media.store');
        Route::delete('products/{product}/media/{media}', [ProductMediaController::class, 'destroy'])
            ->scopeBindings()
            ->name('products.media.destroy');
        Route::get('products/{product}/variants/create', [ProductVariantController::class, 'create'])
            ->middleware('can:catalog.prices.update')
            ->name('products.variants.create');
        Route::post('products/{product}/variants', [ProductVariantController::class, 'store'])
            ->middleware('can:catalog.prices.update')
            ->name('products.variants.store');
        Route::get('products/{product}/variants/{variant}/edit', [ProductVariantController::class, 'edit'])
            ->middleware('can:catalog.prices.update')
            ->scopeBindings()
            ->name('products.variants.edit');
        Route::put('products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])
            ->middleware('can:catalog.prices.update')
            ->scopeBindings()
            ->name('products.variants.update');
    });

    Route::middleware('can:catalog.categories.manage')->group(function () {
        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    });

    Route::middleware('can:catalog.brands.manage')->group(function () {
        Route::get('brands', [BrandController::class, 'index'])->name('brands.index');
        Route::get('brands/create', [BrandController::class, 'create'])->name('brands.create');
        Route::post('brands', [BrandController::class, 'store'])->name('brands.store');
        Route::get('brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
        Route::put('brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
    });
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
])->prefix('inventory')->name('inventory.')->group(function () {
    Route::middleware('can:inventory.stock.view')->group(function () {
        Route::get('stock', [InventoryController::class, 'index'])->name('stock.index');
        Route::get('movements', [InventoryController::class, 'movements'])->name('movements.index');
    });

    Route::post('stock/{variant}/adjust', [InventoryController::class, 'adjust'])
        ->middleware(['can:inventory.stock.view', 'can:inventory.stock.adjust'])
        ->name('stock.adjust');
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
])->prefix('identity/users')->name('identity.users.')->group(function () {
    Route::middleware('can:identity.users.view')->group(function () {
        Route::get('/', [CoreUserController::class, 'index'])->name('index');
        Route::get('/create', [CoreUserController::class, 'create'])->name('create');
        Route::post('/', [CoreUserController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('store');
        Route::delete('/{user}', [CoreUserController::class, 'destroy'])
            ->whereNumber('user')
            ->middleware('can:identity.customers.delete')
            ->name('destroy');
    });
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
])->prefix('identity/staff')->name('identity.staff.')->group(function () {
    Route::middleware('can:identity.staff.view')->group(function () {
        Route::get('/', [StaffController::class, 'index'])->name('index');
        Route::get('{staff}', [StaffController::class, 'show'])->name('show');
        Route::put('{staff}/roles', [StaffController::class, 'updateRoles'])
            ->middleware('can:identity.roles.assign')
            ->name('roles.update');
        Route::patch('{staff}/status', [StaffController::class, 'updateStatus'])
            ->name('status.update');
    });
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
])->prefix('admin/checkout')->name('admin.checkout.')->group(function () {
    Route::middleware('can:checkout.settings.manage')->group(function () {
        Route::get('settings', [CheckoutSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [CheckoutSettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('can:checkout.tax.manage')->group(function () {
        Route::get('tax-categories', [TaxCategoryController::class, 'index'])->name('tax-categories.index');
        Route::get('tax-categories/create', [TaxCategoryController::class, 'create'])->name('tax-categories.create');
        Route::post('tax-categories', [TaxCategoryController::class, 'store'])->name('tax-categories.store');
        Route::get('tax-categories/{taxCategory}/edit', [TaxCategoryController::class, 'edit'])
            ->name('tax-categories.edit');
        Route::put('tax-categories/{taxCategory}', [TaxCategoryController::class, 'update'])
            ->name('tax-categories.update');
    });
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
])->prefix('admin/orders')->name('admin.orders.')->group(function () {
    Route::middleware('can:orders.view')->group(function () {
        Route::get('/', [AdminOrderController::class, 'index'])->name('index');
        Route::get('{orderNumber}', [AdminOrderController::class, 'show'])
            ->where('orderNumber', '[A-Za-z0-9-]+')
            ->name('show');
    });

    Route::post('{orderNumber}/cancel', [AdminOrderController::class, 'cancel'])
        ->middleware('can:orders.cancel')
        ->where('orderNumber', '[A-Za-z0-9-]+')
        ->name('cancel');
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
])->prefix('admin/fulfillment')->name('admin.fulfillment.')->group(function () {
    Route::get('shipments', [FulfillmentController::class, 'index'])
        ->middleware('can:fulfillment.shipments.view')
        ->name('index');
    Route::post('shipments/{shipment}/assignment', [FulfillmentController::class, 'assign'])
        ->middleware('can:fulfillment.shipments.assign')
        ->whereNumber('shipment')
        ->name('assign');
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
    'can:fulfillment.shipments.view',
])->prefix('delivery/shipments')->name('delivery.shipments.')->group(function () {
    Route::get('/', [FulfillmentController::class, 'agentIndex'])->name('index');
    Route::get('{shipment}', [FulfillmentController::class, 'agentShow'])
        ->whereNumber('shipment')
        ->name('show');
    Route::post('{shipment}/status', [FulfillmentController::class, 'update'])
        ->middleware('can:fulfillment.shipments.update')
        ->whereNumber('shipment')
        ->name('update');
});

Route::middleware([
    'auth',
    'account.active',
    'staff.member',
    'staff.mfa',
])->prefix('admin/cod-reconciliation')->name('admin.cod-reconciliation.')->group(function () {
    Route::get('/', [CodReconciliationController::class, 'index'])
        ->middleware('can:fulfillment.cod.view')
        ->name('index');
    Route::post('{collection}/reconcile', [CodReconciliationController::class, 'reconcile'])
        ->middleware(['can:fulfillment.cod.view', 'can:fulfillment.cod.reconcile'])
        ->whereNumber('collection')
        ->name('reconcile');
});

require __DIR__.'/settings.php';
