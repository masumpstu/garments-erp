<?php

use App\Http\Controllers\Payroll;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:payroll.view')->group(function () {
    Route::get('/payroll', [Payroll\PayrollController::class, 'index'])->name('payroll.index');
    Route::post('/payroll', [Payroll\PayrollController::class, 'store'])->name('payroll.store')->middleware('perm:payroll.create');
    Route::get('/payroll-reports', [Payroll\PayrollReportController::class, 'index'])->name('payroll.reports');
    Route::get('/payroll-reports/{type}', [Payroll\PayrollReportController::class, 'show'])->name('payroll.report');
    Route::get('/payroll/{payroll}', [Payroll\PayrollController::class, 'show'])->name('payroll.show');
    Route::get('/payroll/{payroll}/progress', [Payroll\PayrollController::class, 'progress'])->name('payroll.progress');
    Route::post('/payroll/{payroll}/recalculate', [Payroll\PayrollController::class, 'recalculate'])->name('payroll.recalc')->middleware('perm:payroll.edit');
    Route::post('/payroll/{payroll}/to/{to}', [Payroll\PayrollController::class, 'transition'])->name('payroll.transition')->whereIn('to', ['draft', 'review', 'approved', 'locked']);
    Route::delete('/payroll/{payroll}', [Payroll\PayrollController::class, 'destroy'])->name('payroll.destroy')->middleware('perm:payroll.delete');
    Route::get('/payroll/{payroll}/payslips', [Payroll\PayrollController::class, 'payslips'])->name('payroll.payslips');
    Route::get('/payroll/{payroll}/sheet', [Payroll\PayrollController::class, 'sheet'])->name('payroll.sheet');
    Route::get('/payroll/{payroll}/cash-sheet', [Payroll\PayrollController::class, 'cashSheet'])->name('payroll.cash');
    Route::get('/payroll/{payroll}/advice/{method}', [Payroll\PayrollController::class, 'advice'])->name('payroll.advice')->whereIn('method', ['bank', 'bkash', 'nagad', 'rocket']);

    Route::get('/festival-bonus', [Payroll\BonusController::class, 'index'])->name('bonus.index');
    Route::post('/festival-bonus', [Payroll\BonusController::class, 'store'])->name('bonus.store')->middleware('perm:payroll.create');
    Route::get('/festival-bonus/{bonus}', [Payroll\BonusController::class, 'show'])->name('bonus.show');
    Route::post('/festival-bonus/{bonus}/regenerate', [Payroll\BonusController::class, 'regenerate'])->name('bonus.regenerate')->middleware('perm:payroll.edit');
    Route::post('/festival-bonus/{bonus}/approve', [Payroll\BonusController::class, 'approve'])->name('bonus.approve')->middleware('perm:payroll.approve');
    Route::delete('/festival-bonus/{bonus}', [Payroll\BonusController::class, 'destroy'])->name('bonus.destroy')->middleware('perm:payroll.delete');

    Route::get('/increments', [Payroll\IncrementController::class, 'index'])->name('increments.index');
    Route::post('/increments', [Payroll\IncrementController::class, 'store'])->name('increments.store')->middleware('perm:payroll.create');
    Route::get('/increments/{increment}', [Payroll\IncrementController::class, 'show'])->name('increments.show');
    Route::post('/increments/{increment}/regenerate', [Payroll\IncrementController::class, 'regenerate'])->name('increments.regenerate')->middleware('perm:payroll.edit');
    Route::post('/increments/{increment}/approve', [Payroll\IncrementController::class, 'approve'])->name('increments.approve')->middleware('perm:payroll.approve');
    Route::delete('/increments/{increment}', [Payroll\IncrementController::class, 'destroy'])->name('increments.destroy')->middleware('perm:payroll.delete');

    Route::get('/piece-works', [Payroll\PieceWorkController::class, 'index'])->name('piece-works.index');
    Route::get('/piece-works/template', [Payroll\PieceWorkController::class, 'template'])->name('piece-works.template');
    Route::post('/piece-works', [Payroll\PieceWorkController::class, 'store'])->name('piece-works.store')->middleware('perm:payroll.create');
    Route::post('/piece-works/import', [Payroll\PieceWorkController::class, 'import'])->name('piece-works.import')->middleware('perm:payroll.create');
    Route::delete('/piece-works/{pieceWork}', [Payroll\PieceWorkController::class, 'destroy'])->name('piece-works.destroy')->middleware('perm:payroll.delete');
});

Route::middleware('perm:wage_grades.view')->group(function () {
    Route::get('/wage-grades', [Payroll\WageGradeController::class, 'index'])->name('wage-grades.index');
    Route::post('/wage-grades', [Payroll\WageGradeController::class, 'storeGrade'])->name('wage-grades.store')->middleware('perm:wage_grades.create');
    Route::put('/wage-grades/{grade}', [Payroll\WageGradeController::class, 'updateGrade'])->name('wage-grades.update')->middleware('perm:wage_grades.edit');
    Route::post('/wage-grades/{grade}/versions', [Payroll\WageGradeController::class, 'storeVersion'])->name('wage-grades.versions.store')->middleware('perm:wage_grades.edit');
    Route::put('/wage-grade-versions/{version}', [Payroll\WageGradeController::class, 'updateVersion'])->name('wage-grades.versions.update')->middleware('perm:wage_grades.edit');
    Route::delete('/wage-grade-versions/{version}', [Payroll\WageGradeController::class, 'destroyVersion'])->name('wage-grades.versions.destroy')->middleware('perm:wage_grades.delete');
});
