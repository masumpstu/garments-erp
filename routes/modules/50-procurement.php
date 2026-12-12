<?php

use App\Http\Controllers\Inventory;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:procurement.view')->group(function () {
    Route::get('/requisitions', [Inventory\RequisitionController::class, 'index'])->name('requisitions.index');
    Route::get('/requisitions/create', [Inventory\RequisitionController::class, 'create'])->name('requisitions.create')->middleware('perm:procurement.create');
    Route::post('/requisitions', [Inventory\RequisitionController::class, 'store'])->name('requisitions.store')->middleware('perm:procurement.create');
    Route::get('/requisitions/{requisition}', [Inventory\RequisitionController::class, 'show'])->name('requisitions.show');
    Route::post('/requisitions/{requisition}/decide', [Inventory\RequisitionController::class, 'decide'])->name('requisitions.decide')->middleware('perm:procurement.approve');
    Route::delete('/requisitions/{requisition}', [Inventory\RequisitionController::class, 'destroy'])->name('requisitions.destroy')->middleware('perm:procurement.delete');

    Route::get('/purchase-orders', [Inventory\PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('/purchase-orders/create', [Inventory\PurchaseOrderController::class, 'create'])->name('purchase-orders.create')->middleware('perm:procurement.create');
    Route::post('/purchase-orders', [Inventory\PurchaseOrderController::class, 'store'])->name('purchase-orders.store')->middleware('perm:procurement.create');
    Route::get('/purchase-orders/{purchaseOrder}', [Inventory\PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
    Route::get('/purchase-orders/{purchaseOrder}/pdf', [Inventory\PurchaseOrderController::class, 'pdf'])->name('purchase-orders.pdf');
    Route::post('/purchase-orders/{purchaseOrder}/approve', [Inventory\PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve')->middleware('perm:procurement.approve');
    Route::post('/purchase-orders/{purchaseOrder}/cancel', [Inventory\PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel')->middleware('perm:procurement.approve');
});

Route::middleware('perm:inventory.view')->group(function () {
    Route::get('/grns', [Inventory\GrnController::class, 'index'])->name('grns.index');
    Route::get('/grns/create', [Inventory\GrnController::class, 'create'])->name('grns.create')->middleware('perm:inventory.create');
    Route::post('/grns', [Inventory\GrnController::class, 'store'])->name('grns.store')->middleware('perm:inventory.create');
    Route::get('/grns/{grn}', [Inventory\GrnController::class, 'show'])->name('grns.show');

    Route::get('/stock-issues', [Inventory\StockIssueController::class, 'index'])->name('stock-issues.index');
    Route::get('/stock-issues/create', [Inventory\StockIssueController::class, 'create'])->name('stock-issues.create')->middleware('perm:inventory.create');
    Route::post('/stock-issues', [Inventory\StockIssueController::class, 'store'])->name('stock-issues.store')->middleware('perm:inventory.create');
    Route::get('/stock-issues/{stockIssue}', [Inventory\StockIssueController::class, 'show'])->name('stock-issues.show');

    Route::get('/stock', [Inventory\StockController::class, 'index'])->name('stock.index');
    Route::get('/stock/ledger/{item}', [Inventory\StockController::class, 'ledger'])->name('stock.ledger');
});
