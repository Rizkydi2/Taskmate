<?php

use App\Http\Controllers\TaskmateController;
use Illuminate\Support\Facades\Route;

Route::controller(TaskmateController::class)->group(function () {
    // Halaman publik
    Route::get('/', 'beranda')->name('beranda');
    Route::get('/masuk', 'masuk')->name('masuk');
    Route::post('/masuk', 'masukProses')->name('masuk.proses');
    Route::get('/daftar', 'daftar')->name('daftar');
    Route::post('/daftar', 'daftarProses')->name('daftar.proses');
    Route::post('/keluar', 'keluar')->name('keluar');

    // Halaman pengguna
    Route::prefix('pengguna')->group(function () {
        Route::get('/dashboard', 'dashboard')->name('dashboard');
        Route::get('/tugas', 'tugasIndex')->name('tugas.index');
        Route::get('/tugas/tambah', 'tugasTambah')->name('tugas.tambah');
        Route::get('/tugas/saran-ai', 'tugasSaran')->name('tugas.saran');
        Route::get('/tugas/tinjau-saran-ai', 'tugasTinjau')->name('tugas.tinjau');
        Route::post('/tugas', 'tugasSimpan')->name('tugas.simpan');
        Route::get('/tugas/{id}', 'tugasDetail')->whereNumber('id')->name('tugas.detail');
        Route::get('/tugas/{id}/ubah', 'tugasUbah')->whereNumber('id')->name('tugas.ubah');
        Route::put('/tugas/{id}', 'tugasPerbarui')->whereNumber('id')->name('tugas.perbarui');
        Route::patch('/tugas/{id}/selesai', 'tugasToggle')->whereNumber('id')->name('tugas.toggle');
        Route::delete('/tugas/{id}', 'tugasHapus')->whereNumber('id')->name('tugas.hapus');
    });

    // Halaman admin
    Route::get('/admin/log-ai', 'logAi')->name('admin.log');
});