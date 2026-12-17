<?php

use App\Http\Controllers\AdjustmentController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\ConsumerController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisconnectionController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\TariffController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'role:CS,AD'])->group(function () {
    Route::get('/cashier', [CashierController::class, 'index'])->name('cashier.index');
    Route::post('/cashier/collect-billing', [CashierController::class, 'collectBilling'])->name('cashier.collect-billing');
    Route::post('/cashier/collect-receivable', [CashierController::class, 'collectReceivable'])->name('cashier.collect-receivable');
    Route::post('/cashier/collect-deferred', [CashierController::class, 'collectDeferred'])->name('cashier.collect-deferred');
    Route::post('/cashier/collect-other', [CashierController::class, 'collectOther'])->name('cashier.collect-other');
    Route::get('/cashier/receipt/{key}', [CashierController::class, 'receipt'])->name('cashier.receipt');

    Route::get('/disconnections', [DisconnectionController::class, 'index'])->name('disconnections.index');
    Route::post('/disconnections/{consumer}/disconnect', [DisconnectionController::class, 'disconnect'])->name('disconnections.disconnect');
    Route::post('/disconnections/{consumer}/reconnect', [DisconnectionController::class, 'reconnect'])->name('disconnections.reconnect');
});

Route::middleware(['auth', 'role:CS,AD'])->group(function () {
    Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');
    Route::post('/materials/charge-extra', [MaterialController::class, 'chargeExtra'])->name('materials.charge-extra');
});

Route::middleware('auth')->group(function () {
    Route::get('/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
    Route::get('/credits', [CreditController::class, 'index'])->name('credits.index');
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/reports/collections.csv', [ReportsController::class, 'collectionsCsv'])->name('reports.collections-csv');
});

Route::middleware(['auth', 'role:AD'])->group(function () {
    Route::post('/receivables', [ReceivableController::class, 'store'])->name('receivables.store');
    Route::patch('/receivables/{receivable}', [ReceivableController::class, 'update'])->name('receivables.update');
    Route::delete('/receivables/{receivable}', [ReceivableController::class, 'destroy'])->name('receivables.destroy');
    Route::post('/receivables/registration-fees', [ReceivableController::class, 'storeFee'])->name('registration-fees.store');
    Route::patch('/receivables/registration-fees/{fee}', [ReceivableController::class, 'updateFee'])->name('registration-fees.update');
    Route::patch('/receivables/registration-fees/{fee}/toggle', [ReceivableController::class, 'toggleFee'])->name('registration-fees.toggle');

    Route::post('/credits', [CreditController::class, 'store'])->name('credits.store');
    Route::patch('/credits/{credit}', [CreditController::class, 'update'])->name('credits.update');
    Route::delete('/credits/{credit}', [CreditController::class, 'destroy'])->name('credits.destroy');

    Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
    Route::patch('/materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
    Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');
    Route::post('/materials/stock', [MaterialController::class, 'storeStock'])->name('materials.stock.store');
    Route::patch('/materials/stock/{stock}/void', [MaterialController::class, 'voidStock'])->name('materials.stock.void');
    Route::patch('/materials/emat/{credit}/void', [MaterialController::class, 'voidEmat'])->name('materials.emat.void');

    Route::resource('consumers', ConsumerController::class)->only(['create', 'store', 'edit', 'update']);
    Route::patch('/consumers/{consumer}/toggle', [ConsumerController::class, 'toggle'])->name('consumers.toggle');

    Route::post('/tariffs', [TariffController::class, 'store'])->name('tariffs.store');
    Route::patch('/tariffs/{tariff}', [TariffController::class, 'update'])->name('tariffs.update');
    Route::delete('/tariffs/{tariff}', [TariffController::class, 'destroy'])->name('tariffs.destroy');

    Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
    Route::post('/imports', [ImportController::class, 'store'])->name('imports.store');
    Route::get('/imports/template/{type}', [ImportController::class, 'template'])->name('imports.template');

    Route::get('/readings', [ReadingController::class, 'index'])->name('readings.index');
    Route::post('/readings/save-entered', [ReadingController::class, 'storeEntered'])->name('readings.save-entered');
    Route::patch('/readings/{billing}', [ReadingController::class, 'store'])->name('readings.store');
    Route::post('/readings/{billing}/preview', [ReadingController::class, 'preview'])->name('readings.preview');

    Route::get('/adjustments', [AdjustmentController::class, 'index'])->name('adjustments.index');
    Route::patch('/adjustments/{billing}', [AdjustmentController::class, 'update'])->name('adjustments.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/generate', [BillingController::class, 'generate'])->name('billing.generate');
    Route::get('/billing/batch-invoice', [BillingController::class, 'batchInvoice'])->name('billing.batch-invoice');
    Route::get('/billing/{billing}/invoice', [BillingController::class, 'invoice'])->name('billing.invoice');
});

Route::middleware('auth')->group(function () {
    Route::resource('consumers', ConsumerController::class)->only(['index', 'show']);
    Route::get('/tariffs', [TariffController::class, 'index'])->name('tariffs.index');
});

require __DIR__.'/auth.php';
