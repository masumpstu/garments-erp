<?php

use App\Http\Controllers\Merchandising;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:merchandising.view')->group(function () {
    Route::get('/orders', [Merchandising\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [Merchandising\OrderController::class, 'create'])->name('orders.create')->middleware('perm:merchandising.create');
    Route::post('/orders', [Merchandising\OrderController::class, 'store'])->name('orders.store')->middleware('perm:merchandising.create');
    Route::get('/orders/{order}', [Merchandising\OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/edit', [Merchandising\OrderController::class, 'edit'])->name('orders.edit')->middleware('perm:merchandising.edit');
    Route::put('/orders/{order}', [Merchandising\OrderController::class, 'update'])->name('orders.update')->middleware('perm:merchandising.edit');
    Route::delete('/orders/{order}', [Merchandising\OrderController::class, 'destroy'])->name('orders.destroy')->middleware('perm:merchandising.delete');
    Route::get('/orders/{order}/costing', [Merchandising\OrderController::class, 'costing'])->name('orders.costing')->middleware('perm:merchandising.edit');
    Route::post('/orders/{order}/costing', [Merchandising\OrderController::class, 'saveCosting'])->name('orders.costing.save')->middleware('perm:merchandising.edit');
    Route::post('/orders/{order}/costing/approve', [Merchandising\OrderController::class, 'approveCosting'])->name('orders.costing.approve')->middleware('perm:merchandising.approve');
    Route::get('/orders/{order}/costing/pdf', [Merchandising\OrderController::class, 'costingPdf'])->name('orders.costing.pdf');
    Route::post('/orders/{order}/bom', [Merchandising\OrderController::class, 'generateBom'])->name('orders.bom.generate')->middleware('perm:merchandising.edit');
    Route::put('/bom/{bom}', [Merchandising\OrderController::class, 'updateBom'])->name('bom.update')->middleware('perm:merchandising.edit');
    Route::post('/orders/{order}/tna', [Merchandising\OrderController::class, 'regenerateTna'])->name('orders.tna.generate')->middleware('perm:merchandising.edit');
    Route::put('/tna-tasks/{task}', [Merchandising\OrderController::class, 'updateTask'])->name('tna-tasks.update')->middleware('perm:merchandising.edit');
    Route::get('/tna', [Merchandising\TnaController::class, 'index'])->name('tna.index');
});
