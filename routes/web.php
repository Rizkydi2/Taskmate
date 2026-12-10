<?php

use App\Http\Controllers\Admin\AiLogController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MoodleController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// Halaman publik
Route::get('/', [HomeController::class, 'beranda'])->name('beranda');

// Autentikasi tamu (TM-01 & TM-02)
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'masuk'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'masukProses'])->name('masuk.proses');
    Route::get('/daftar', [AuthController::class, 'daftar'])->name('daftar');
    Route::post('/daftar', [AuthController::class, 'daftarProses'])->name('daftar.proses');
    Route::post('/masuk/moodle', [MoodleController::class, 'loginWithMoodle'])->name('moodle.login');
});

// Logout (TM-02)
Route::post('/keluar', [AuthController::class, 'keluar'])
    ->middleware('auth')
    ->name('keluar');

// Halaman pengguna (TM-03 s.d. TM-14, FR-02 s.d. FR-07)
Route::prefix('pengguna')
    ->middleware(['auth', 'role:user'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/tugas', [TaskController::class, 'index'])->name('tugas.index');
        Route::get('/tugas/tambah', [TaskController::class, 'create'])->name('tugas.tambah');
        Route::get('/tugas/saran-ai', [AiAssistantController::class, 'saran'])->name('tugas.saran');
        Route::get('/tugas/tinjau-saran-ai', [AiAssistantController::class, 'tinjau'])->name('tugas.tinjau');
        Route::post('/tugas', [TaskController::class, 'store'])->name('tugas.simpan');
        Route::get('/tugas/{task}', [TaskController::class, 'show'])->whereNumber('task')->name('tugas.detail');
        Route::get('/tugas/{task}/ubah', [TaskController::class, 'edit'])->whereNumber('task')->name('tugas.ubah');
        Route::put('/tugas/{task}', [TaskController::class, 'update'])->whereNumber('task')->name('tugas.perbarui');
        Route::patch('/tugas/{task}/selesai', [TaskController::class, 'toggleComplete'])->whereNumber('task')->name('tugas.toggle');
        Route::delete('/tugas/{task}', [TaskController::class, 'destroy'])->whereNumber('task')->name('tugas.hapus');

        // Sinkronisasi Moodle LMS
        Route::post('/moodle/hubungkan', [MoodleController::class, 'connect'])->name('moodle.connect');
        Route::post('/moodle/sinkron', [MoodleController::class, 'sync'])->name('moodle.sync');
    });

// Endpoint Saran AI sesuai SDD Tabel 3.1 (TM-10 s.d. TM-14)
Route::prefix('ai')
    ->middleware(['auth', 'role:user'])
    ->group(function () {
        Route::post('/suggest-tags', [AiAssistantController::class, 'suggestTags'])->name('ai.suggest_tags');
        Route::post('/suggest-priority', [AiAssistantController::class, 'suggestPriority'])->name('ai.suggest_priority');
        Route::post('/weekly-summary', [AiAssistantController::class, 'weeklySummary'])->name('ai.weekly_summary');
    });

// Halaman admin (TM-03 & TM-15 / FR-08)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/log-ai', [AiLogController::class, 'index'])->name('admin.log');
});
