<?php

use App\Http\Controllers\Production;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:production.view')->group(function () {
    Route::get('/production/wip', [Production\ProductionController::class, 'wip'])->name('production.wip');
    Route::get('/production/hourly', [Production\ProductionController::class, 'hourly'])->name('production.hourly');
    Route::post('/production/hourly', [Production\ProductionController::class, 'saveHourly'])->name('production.hourly.save')->middleware('perm:production.create');
    Route::get('/production/entries', [Production\ProductionController::class, 'entries'])->name('production.entries');
    Route::post('/production/entries', [Production\ProductionController::class, 'storeEntry'])->name('production.entries.store')->middleware('perm:production.create');
    Route::delete('/production/entries/{entry}', [Production\ProductionController::class, 'destroyEntry'])->name('production.entries.destroy')->middleware('perm:production.delete');

    Route::get('/line-plans', [Production\LinePlanController::class, 'index'])->name('line-plans.index');
    Route::post('/line-plans', [Production\LinePlanController::class, 'save'])->name('line-plans.save')->middleware('perm:production.create');
    Route::post('/line-plans/copy', [Production\LinePlanController::class, 'copy'])->name('line-plans.copy')->middleware('perm:production.create');

    Route::get('/cuttings', [Production\CuttingController::class, 'index'])->name('cuttings.index');
    Route::get('/cuttings/create', [Production\CuttingController::class, 'create'])->name('cuttings.create')->middleware('perm:production.create');
    Route::post('/cuttings', [Production\CuttingController::class, 'store'])->name('cuttings.store')->middleware('perm:production.create');
    Route::get('/cuttings/{cutting}', [Production\CuttingController::class, 'show'])->name('cuttings.show');
    Route::get('/cuttings/{cutting}/cards', [Production\CuttingController::class, 'cards'])->name('cuttings.cards');
    Route::delete('/cuttings/{cutting}', [Production\CuttingController::class, 'destroy'])->name('cuttings.destroy')->middleware('perm:production.delete');
    Route::post('/bundles/scan', [Production\CuttingController::class, 'scan'])->name('bundles.scan')->middleware('perm:production.create');
});

Route::middleware('perm:qc.view')->group(function () {
    Route::get('/qc', [Production\QcController::class, 'index'])->name('qc.index');
    Route::post('/qc', [Production\QcController::class, 'store'])->name('qc.store')->middleware('perm:qc.create');
    Route::delete('/qc/{inspection}', [Production\QcController::class, 'destroy'])->name('qc.destroy')->middleware('perm:qc.delete');
    Route::get('/final-inspections', [Production\QcController::class, 'finals'])->name('final-inspections.index');
    Route::get('/final-inspections/plan', [Production\QcController::class, 'aqlPlan'])->name('final-inspections.plan');
    Route::post('/final-inspections', [Production\QcController::class, 'storeFinal'])->name('final-inspections.store')->middleware('perm:qc.create');
    Route::get('/final-inspections/{inspection}', [Production\QcController::class, 'showFinal'])->name('final-inspections.show');
});
