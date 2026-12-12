<?php

use App\Http\Controllers\ComplianceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SelfServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/reports', [ReportController::class, 'index'])->middleware('perm:reports.view')->name('reports.index');

Route::middleware('perm:compliance.view')->group(function () {
    Route::get('/compliance', [ComplianceController::class, 'index'])->name('compliance.index');
    Route::get('/compliance/audit-pack', [ComplianceController::class, 'pack'])->name('compliance.pack');
});

Route::middleware('perm:self_service.view')->group(function () {
    Route::get('/my', [SelfServiceController::class, 'home'])->name('my.home');
    Route::get('/my/payslip/{item}', [SelfServiceController::class, 'payslip'])->name('my.payslip');
    Route::post('/my/leave', [SelfServiceController::class, 'leave'])->name('my.leave');
});
