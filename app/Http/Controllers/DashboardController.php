<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * TM-09 / FR-04: Dashboard ringkas khusus milik pengguna yang sedang login.
     */
    public function index(Request $request): View
    {
        $now = now('Asia/Jakarta');

        $semua = $request->user()
            ->tasks()
            ->with('tags')
            ->orderBy('deadline')
            ->get();

        $aktif = $semua->where('status', '!=', 'Selesai')->values();
        $selesai = $semua->where('status', 'Selesai')->values();
        $terlambat = $semua->where('terlambat', true)->values();
        $mingguIni = $aktif
            ->filter(fn ($t) => $t->deadline->copy()->timezone('Asia/Jakarta')->between($now, $now->copy()->addDays(7)))
            ->sortBy('deadline')
            ->values();

        $urut = fn ($collection) => $collection->sortBy('deadline')->values();

        $statistik = [
            [
                'key' => 'total',
                'label' => 'Total tugas',
                'angka' => $semua->count(),
                'kelas' => '',
                'ikon' => 'ti-list-details',
                'desk' => 'Semua tugas yang tercatat di akunmu.',
                'items' => $urut($semua),
            ],
            [
                'key' => 'belum',
                'label' => 'Belum selesai',
                'angka' => $aktif->count(),
                'kelas' => '',
                'ikon' => 'ti-hourglass',
                'desk' => 'Tugas berstatus Belum Dikerjakan atau Sedang Dikerjakan.',
                'items' => $urut($aktif),
            ],
            [
                'key' => 'selesai',
                'label' => 'Selesai',
                'angka' => $selesai->count(),
                'kelas' => '',
                'ikon' => 'ti-circle-check',
                'desk' => 'Tugas yang sudah kamu tandai selesai.',
                'items' => $urut($selesai),
            ],
            [
                'key' => 'minggu',
                'label' => 'Jatuh tempo 7 hari',
                'angka' => $mingguIni->count(),
                'kelas' => '',
                'ikon' => 'ti-calendar-time',
                'desk' => 'Tugas belum selesai dengan deadline dalam 7 hari ke depan.',
                'items' => $mingguIni,
            ],
            [
                'key' => 'terlambat',
                'label' => 'Terlambat',
                'angka' => $terlambat->count(),
                'kelas' => 'text-warn',
                'ikon' => 'ti-alarm',
                'desk' => 'Tugas belum selesai yang deadline-nya sudah lewat.',
                'items' => $urut($terlambat),
            ],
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
