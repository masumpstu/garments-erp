<?php

use App\Http\Controllers\Accounts;
use App\Http\Controllers\Commercial\CommercialController;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:commercial.view')->group(function () {
    Route::get('/commercial', [CommercialController::class, 'index'])->name('commercial.index');
    Route::get('/commercial/pi/{pi}', [CommercialController::class, 'pi'])->name('commercial.pi');
    Route::get('/commercial/invoice/{invoice}', [CommercialController::class, 'invoice'])->name('commercial.invoice');
    Route::get('/commercial/packing/{invoice}', [CommercialController::class, 'packing'])->name('commercial.packing');
});

Route::middleware('perm:accounts.view')->group(function () {
    Route::get('/vouchers', [Accounts\VoucherController::class, 'index'])->name('vouchers.index');
    Route::get('/vouchers/create', [Accounts\VoucherController::class, 'create'])->name('vouchers.create')->middleware('perm:accounts.create');
    Route::post('/vouchers', [Accounts\VoucherController::class, 'store'])->name('vouchers.store')->middleware('perm:accounts.create');
    Route::get('/vouchers/{voucher}', [Accounts\VoucherController::class, 'show'])->name('vouchers.show');
    Route::delete('/vouchers/{voucher}', [Accounts\VoucherController::class, 'destroy'])->name('vouchers.destroy')->middleware('perm:accounts.delete');
    Route::get('/accounts/ledger', [Accounts\AccountReportController::class, 'ledger'])->name('accounts.ledger');
    Route::get('/accounts/trial-balance', [Accounts\AccountReportController::class, 'trialBalance'])->name('accounts.trial-balance');
    Route::get('/accounts/order-pl', [Accounts\AccountReportController::class, 'orderPl'])->name('accounts.order-pl');
});
