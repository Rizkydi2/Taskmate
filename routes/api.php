<?php

use App\Http\Controllers\Api\MoodleApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// API Integrasi Moodle LMS (siap untuk testing Postman & integrasi klien)
Route::prefix('moodle')->group(function () {
    Route::get('/status', [MoodleApiController::class, 'status'])->name('api.moodle.status');
    Route::post('/auth', [MoodleApiController::class, 'authenticate'])->name('api.moodle.auth');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/connect', [MoodleApiController::class, 'connect'])->name('api.moodle.connect');
        Route::post('/sync', [MoodleApiController::class, 'sync'])->name('api.moodle.sync');
        Route::get('/tasks', [MoodleApiController::class, 'tasks'])->name('api.moodle.tasks');
    });
});
