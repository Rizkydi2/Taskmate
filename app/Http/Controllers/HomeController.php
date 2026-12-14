<?php

namespace App\Http\Controllers;

use App\Models\Task;

class HomeController extends Controller
{
    public function beranda()
    {
        $now = now('Asia/Jakarta');
        $d = fn (int $hari, int $jam = 23, int $menit = 59) => $now->copy()->addDays($hari)->setTime($jam, $menit);

        // Data pratinjau untuk mockup dashboard pada halaman landing publik
        $semua = collect([
            ['matkul' => 'Basis Data', 'deadline' => $d(-3), 'status' => 'Sedang Dikerjakan', 'prioritas' => 'High'],
            ['matkul' => 'Jaringan Komputer', 'deadline' => $d(2, 9, 0), 'status' => 'Belum Dikerjakan', 'prioritas' => 'Medium'],
            ['matkul' => 'Software Management', 'deadline' => $d(5, 13, 0), 'status' => 'Belum Dikerjakan', 'prioritas' => 'Medium'],
            ['matkul' => 'Image Processing', 'deadline' => $d(6), 'status' => 'Sedang Dikerjakan', 'prioritas' => 'High'],
            ['matkul' => 'Sistem Terdistribusi', 'deadline' => $d(14), 'status' => 'Belum Dikerjakan', 'prioritas' => 'Low'],
            ['matkul' => 'Basis Data', 'deadline' => $d(-5), 'status' => 'Selesai', 'prioritas' => 'Medium'],
        ])->map(function (array $item) {
            $obj = (object) $item;
            $obj->terlambat = $obj->status !== 'Selesai' && $obj->deadline->isPast();

            return $obj;
        });

        $aktif = $semua->where('status', '!=', 'Selesai');
        $mingguIni = $aktif->filter(fn ($t) => $t->deadline->between($now, $now->copy()->addDays(7)));

        return view('beranda', [
            'statistik' => [
                ['label' => 'Total tugas', 'angka' => $semua->count(), 'kelas' => ''],
                ['label' => 'Belum selesai', 'angka' => $aktif->count(), 'kelas' => ''],
                ['label' => 'Selesai', 'angka' => $semua->count() - $aktif->count(), 'kelas' => ''],
                ['label' => 'Jatuh tempo 7 hari', 'angka' => $mingguIni->count(), 'kelas' => ''],
                ['label' => 'Terlambat', 'angka' => $semua->where('terlambat', true)->count(), 'kelas' => 'text-warn'],
            ],
            'perPrioritas' => $semua->countBy('prioritas'),
            'perMatkul' => $aktif->countBy('matkul'),
            'perStatus' => collect(Task::STATUSES)->mapWithKeys(
                fn (string $st) => [$st => $semua->where('status', $st)->count()]
            ),
        ]);
    }
}
