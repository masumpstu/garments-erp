<?php

use App\Http\Controllers\Attendance;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:attendance.view')->group(function () {
    Route::get('/attendance', [Attendance\AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/job-card', [Attendance\AttendanceController::class, 'jobCard'])->name('attendance.job-card');
    Route::get('/attendance/import', [Attendance\AttendanceController::class, 'importForm'])->name('attendance.import')->middleware('perm:attendance.create');
    Route::post('/attendance/import', [Attendance\AttendanceController::class, 'import'])->name('attendance.import.store')->middleware('perm:attendance.create');
    Route::get('/attendance/template', [Attendance\AttendanceController::class, 'template'])->name('attendance.template');
    Route::get('/attendance/process', [Attendance\AttendanceController::class, 'processForm'])->name('attendance.process')->middleware('perm:attendance.edit');
    Route::post('/attendance/process', [Attendance\AttendanceController::class, 'process'])->name('attendance.process.run')->middleware('perm:attendance.edit');

    Route::get('/attendance/corrections', [Attendance\CorrectionController::class, 'index'])->name('attendance.corrections');
    Route::get('/attendance/corrections/create', [Attendance\CorrectionController::class, 'create'])->name('attendance.corrections.create')->middleware('perm:attendance.edit');
    Route::post('/attendance/corrections', [Attendance\CorrectionController::class, 'store'])->name('attendance.corrections.store')->middleware('perm:attendance.edit');
    Route::post('/attendance/corrections/{correction}/decide', [Attendance\CorrectionController::class, 'decide'])->name('attendance.corrections.decide')->middleware('perm:attendance.approve');

    Route::get('/ot-approvals', [Attendance\OtApprovalController::class, 'index'])->name('ot-approvals.index');
    Route::post('/ot-approvals', [Attendance\OtApprovalController::class, 'store'])->name('ot-approvals.store')->middleware('perm:attendance.create');
    Route::post('/ot-approvals/{otApproval}/decide', [Attendance\OtApprovalController::class, 'decide'])->name('ot-approvals.decide')->middleware('perm:attendance.approve');
    Route::delete('/ot-approvals/{otApproval}', [Attendance\OtApprovalController::class, 'destroy'])->name('ot-approvals.destroy')->middleware('perm:attendance.delete');

    Route::get('/attendance/reports', [Attendance\ReportController::class, 'index'])->name('attendance.reports');
    Route::get('/attendance/reports/{type}', [Attendance\ReportController::class, 'show'])->name('attendance.report');
});

Route::middleware('perm:shifts.view')->group(function () {
    Route::get('/rosters', [Attendance\RosterController::class, 'index'])->name('rosters.index');
    Route::post('/rosters', [Attendance\RosterController::class, 'store'])->name('rosters.store')->middleware('perm:shifts.create');
    Route::delete('/rosters/{roster}', [Attendance\RosterController::class, 'destroy'])->name('rosters.destroy')->middleware('perm:shifts.delete');
});
