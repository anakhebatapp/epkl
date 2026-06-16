<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\JournalController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PermissionPklController;
use App\Http\Controllers\Api\MasterDataController;

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/public/tracking', [App\Http\Controllers\Api\PublicTrackingController::class, 'track']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/password', [AuthController::class, 'changePassword']);
    Route::post('/auth/update-profile', [AuthController::class, 'updateProfile']);

    // Options for dropdowns
    Route::get('/options/companies', [MasterDataController::class, 'getCompanyOptions']);
    Route::get('/options/gurus', [MasterDataController::class, 'getGuruOptions']);

    // Dashboard
    Route::get('/dashboard/student', [DashboardController::class, 'student']);
    Route::get('/dashboard/admin', [DashboardController::class, 'admin'])
        ->middleware('role:admin');
    Route::get('/dashboard/teacher-monitoring', [DashboardController::class, 'teacherMonitoring'])
        ->middleware('role:admin,guru');

    // Attendance
    Route::post('/attendances/check-in', [AttendanceController::class, 'checkIn'])
        ->middleware('role:siswa');
    Route::get('/attendances', [AttendanceController::class, 'index']);
    Route::get('/attendances/monthly', [AttendanceController::class, 'monthlyGrid']);
    Route::get('/attendances/monthly/export', [AttendanceController::class, 'exportMonthly']);
    Route::get('/attendances/{id}', [AttendanceController::class, 'show']);
    Route::put('/attendances/{id}/manual', [AttendanceController::class, 'manualEdit'])
        ->middleware('role:admin,guru');

    // Permissions (Sakit/Ijin)
    Route::post('/permissions', [PermissionPklController::class, 'store'])
        ->middleware('role:admin,guru');
    Route::get('/permissions', [PermissionPklController::class, 'index']);
    Route::delete('/permissions/{id}', [PermissionPklController::class, 'destroy'])
        ->middleware('role:admin,guru');

    // Journals
    Route::get('/journals', [JournalController::class, 'index']);
    Route::get('/journals/monthly', [JournalController::class, 'monthlyGrid']);
    Route::put('/journals/review-all', [JournalController::class, 'reviewAll'])
        ->middleware('role:admin,guru,perusahaan');
    Route::post('/journals', [JournalController::class, 'store'])
        ->middleware('role:siswa');
    Route::get('/journals/{id}', [JournalController::class, 'show']);
    Route::put('/journals/{id}', [JournalController::class, 'update'])
        ->middleware('role:siswa,admin');
    Route::delete('/journals/{id}', [JournalController::class, 'destroy'])
        ->middleware('role:siswa,admin');
    Route::put('/journals/{id}/review', [JournalController::class, 'review'])
        ->middleware('role:admin,guru,perusahaan');

    // Master Data (Shared Read Access)
    Route::get('/master/students', [MasterDataController::class, 'getStudents'])
        ->middleware('role:admin,guru,perusahaan');
    Route::get('/master/classes', [MasterDataController::class, 'getClasses'])
        ->middleware('role:admin,guru,perusahaan');

    // Master Data (Admin Only)
    Route::middleware('role:admin')->prefix('master')->group(function () {
        Route::post('/students', [MasterDataController::class, 'storeStudent']);
        Route::put('/students/{id}', [MasterDataController::class, 'updateStudent']);
        Route::delete('/students/{id}', [MasterDataController::class, 'destroyUser']);
        Route::post('/students/import', [MasterDataController::class, 'importStudents']);

        Route::get('/teachers', [MasterDataController::class, 'getTeachers']);
        Route::post('/teachers', [MasterDataController::class, 'storeTeacher']);
        Route::put('/teachers/{id}', [MasterDataController::class, 'updateTeacher']);
        Route::delete('/teachers/{id}', [MasterDataController::class, 'destroyUser']);
        Route::post('/teachers/import', [MasterDataController::class, 'importTeachers']);

        Route::get('/companies', [MasterDataController::class, 'getCompanies']);
        Route::post('/companies', [MasterDataController::class, 'storeCompany']);
        Route::put('/companies/{id}', [MasterDataController::class, 'updateCompany']);
        Route::delete('/companies/{id}', [MasterDataController::class, 'destroyCompany']);
        Route::post('/companies/import', [MasterDataController::class, 'importCompanies']);

        Route::post('/classes', [MasterDataController::class, 'storeClass']);
        Route::put('/classes/{id}', [MasterDataController::class, 'updateClass']);
        Route::delete('/classes/{id}', [MasterDataController::class, 'destroyClass']);

        Route::get('/settings', [MasterDataController::class, 'getSettings']);
        Route::put('/settings', [MasterDataController::class, 'updateSettings']);
    });
});
