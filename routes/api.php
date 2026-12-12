<?php

use App\Http\Controllers\Api\AttendancePushController;
use Illuminate\Support\Facades\Route;

// Attendance devices / middleware push punches here (header X-Device-Token).
Route::post('/attendance/push', [AttendancePushController::class, 'push'])->middleware('throttle:120,1');
