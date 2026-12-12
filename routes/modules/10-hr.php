<?php

use App\Http\Controllers\Hr;
use Illuminate\Support\Facades\Route;

Route::get('/organogram', [Hr\OrganogramController::class, 'index'])->name('organogram')->middleware('perm:organogram.view');

Route::middleware('perm:employees.view')->group(function () {
    Route::get('/employees/id-cards', [Hr\EmployeeController::class, 'idCards'])->name('employees.id-cards');
    Route::get('/employees/template', [Hr\EmployeeController::class, 'template'])->name('employees.template');
    Route::post('/employees/import', [Hr\EmployeeController::class, 'import'])->name('employees.import')->middleware('perm:employees.create');
    Route::get('/employees', [Hr\EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [Hr\EmployeeController::class, 'create'])->name('employees.create')->middleware('perm:employees.create');
    Route::post('/employees', [Hr\EmployeeController::class, 'store'])->name('employees.store')->middleware('perm:employees.create');
    Route::get('/employees/{employee}', [Hr\EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employee}/edit', [Hr\EmployeeController::class, 'edit'])->name('employees.edit')->middleware('perm:employees.edit');
    Route::put('/employees/{employee}', [Hr\EmployeeController::class, 'update'])->name('employees.update')->middleware('perm:employees.edit');
    Route::delete('/employees/{employee}', [Hr\EmployeeController::class, 'destroy'])->name('employees.destroy')->middleware('perm:employees.delete');
    Route::post('/employees/{employee}/documents', [Hr\EmployeeController::class, 'uploadDocument'])->name('employees.documents.store')->middleware('perm:employees.edit');
    Route::delete('/employees/{employee}/documents/{document}', [Hr\EmployeeController::class, 'deleteDocument'])->name('employees.documents.delete')->middleware('perm:employees.edit');
});

Route::middleware('perm:recruitment.view')->group(function () {
    Route::get('/recruitment/{application}/letter', [Hr\RecruitmentController::class, 'letter'])->name('recruitment.letter');
    Route::get('/recruitment/{application}/join', [Hr\RecruitmentController::class, 'join'])->name('recruitment.join')->middleware('perm:recruitment.edit');
});

Route::middleware('perm:hr_actions.view')->group(function () {
    Route::get('/hr-actions', [Hr\HrActionController::class, 'index'])->name('hr-actions.index');
    Route::get('/hr-actions/create', [Hr\HrActionController::class, 'create'])->name('hr-actions.create')->middleware('perm:hr_actions.create');
    Route::post('/hr-actions', [Hr\HrActionController::class, 'store'])->name('hr-actions.store')->middleware('perm:hr_actions.create');
    Route::put('/hr-actions/{hrAction}', [Hr\HrActionController::class, 'update'])->name('hr-actions.update')->middleware('perm:hr_actions.edit');
    Route::post('/hr-actions/{hrAction}/approve', [Hr\HrActionController::class, 'approve'])->name('hr-actions.approve')->middleware('perm:hr_actions.approve');
    Route::post('/hr-actions/{hrAction}/reject', [Hr\HrActionController::class, 'reject'])->name('hr-actions.reject')->middleware('perm:hr_actions.approve');
    Route::get('/hr-actions/{hrAction}/letter', [Hr\HrActionController::class, 'letter'])->name('hr-actions.letter');
    Route::delete('/hr-actions/{hrAction}', [Hr\HrActionController::class, 'destroy'])->name('hr-actions.destroy')->middleware('perm:hr_actions.delete');
});

Route::middleware('perm:leave.view')->group(function () {
    Route::get('/leaves', [Hr\LeaveController::class, 'index'])->name('leaves.index');
    Route::get('/leaves/create', [Hr\LeaveController::class, 'create'])->name('leaves.create')->middleware('perm:leave.create');
    Route::post('/leaves', [Hr\LeaveController::class, 'store'])->name('leaves.store')->middleware('perm:leave.create');
    Route::post('/leaves/{leave}/decide', [Hr\LeaveController::class, 'decide'])->name('leaves.decide')->middleware('perm:leave.approve');
    Route::delete('/leaves/{leave}', [Hr\LeaveController::class, 'destroy'])->name('leaves.destroy')->middleware('perm:leave.delete');
    Route::get('/leave-balances', [Hr\LeaveController::class, 'balances'])->name('leaves.balances');
    Route::get('/leave-encashments', [Hr\LeaveController::class, 'encashments'])->name('leaves.encashments');
    Route::post('/leave-encashments/generate', [Hr\LeaveController::class, 'generateEncashment'])->name('leaves.encashments.generate')->middleware('perm:leave.create');
    Route::post('/leave-encashments/decide', [Hr\LeaveController::class, 'decideEncashment'])->name('leaves.encashments.decide')->middleware('perm:leave.approve');
});

Route::middleware('perm:separation.view')->group(function () {
    Route::get('/separations', [Hr\SeparationController::class, 'index'])->name('separations.index');
    Route::get('/separations/create', [Hr\SeparationController::class, 'create'])->name('separations.create')->middleware('perm:separation.create');
    Route::post('/separations', [Hr\SeparationController::class, 'store'])->name('separations.store')->middleware('perm:separation.create');
    Route::get('/separations/{separation}', [Hr\SeparationController::class, 'show'])->name('separations.show');
    Route::post('/separations/{separation}/recalc', [Hr\SeparationController::class, 'recalculate'])->name('separations.recalc')->middleware('perm:separation.edit');
    Route::post('/separations/{separation}/approve', [Hr\SeparationController::class, 'approve'])->name('separations.approve')->middleware('perm:separation.approve');
    Route::delete('/separations/{separation}', [Hr\SeparationController::class, 'destroy'])->name('separations.destroy')->middleware('perm:separation.delete');
    Route::get('/separations/{separation}/pdf', [Hr\SeparationController::class, 'pdf'])->name('separations.pdf');
});
