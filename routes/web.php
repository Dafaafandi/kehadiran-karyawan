<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AttendanceController::class, 'index'])->name('attendance.index');
Route::post('/absensi', [AttendanceController::class, 'store'])->name('attendance.store');

Route::get('/riwayat', [AttendanceController::class, 'history'])->name('attendance.history');
Route::get('/riwayat/export', [AttendanceController::class, 'export'])->name('attendance.export');

Route::get('/karyawan', [EmployeeController::class, 'index'])->name('employees.index');
Route::post('/karyawan', [EmployeeController::class, 'store'])->name('employees.store');
Route::put('/karyawan/{employee}', [EmployeeController::class, 'update'])->name('employees.update');

Route::post('/site', [SiteController::class, 'store'])->name('sites.store');
