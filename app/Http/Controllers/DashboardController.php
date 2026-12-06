<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * FR-04: Dashboard ringkas khusus milik pengguna yang sedang login.
     */
    public function index(Request $request): View
    {
        $now = now('Asia/Jakarta');

        $semua = $request->user()
            ->tasks()
            ->with('tags')
            ->orderBy('deadline')
            ->get();

        $aktif = $semua->where('status', '!=', 'Selesai');
        $mingguIni = $aktif
            ->filter(fn ($t) => $t->deadline->copy()->timezone('Asia/Jakarta')->between($now, $now->copy()->addDays(7)))
            ->sortBy('deadline')
            ->values();

        $statistik = [
            ['label' => 'Total tugas', 'angka' => $semua->count(), 'kelas' => ''],
            ['label' => 'Belum selesai', 'angka' => $aktif->count(), 'kelas' => ''],
            ['label' => 'Selesai', 'angka' => $semua->count() - $aktif->count(), 'kelas' => ''],
            ['label' => 'Jatuh tempo 7 hari', 'angka' => $mingguIni->count(), 'kelas' => ''],
            ['label' => 'Terlambat', 'angka' => $semua->where('terlambat', true)->count(), 'kelas' => 'text-warn'],
        ];

        return view('pengguna.dashboard', [
            'semua' => $semua,
            'semuaTugas' => $semua,
            'statistik' => $statistik,
            'perPrioritas' => $semua->countBy('prioritas'),
            'perMatkul' => $aktif->countBy('matkul'),
            'mingguIni' => $mingguIni,
        ]);
    }
}
