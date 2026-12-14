<?php

namespace Database\Seeders;

use App\Models\AiLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data awal TaskMate (1 Admin, 2 Pengguna untuk uji isolasi data, tugas contoh, & log AI).
     */
    public function run(): void
    {
        $now = now('Asia/Jakarta');
        $d = fn (int $hari, int $jam = 23, int $menit = 59) => $now->copy()->addDays($hari)->setTime($jam, $menit);

        // Akun Admin (hanya dapat mengakses Log AI, tidak dapat mengakses tugas pengguna)
        User::updateOrCreate(
            ['email' => 'admin@taskmate.id'],
            [
                'name' => 'Admin TaskMate',
                'password' => 'password123',
                'role' => User::ROLE_ADMIN,
            ]
        );

        // Akun Pengguna 1 (Mahasiswa)
        $mahasiswa = User::updateOrCreate(
            ['email' => 'mahasiswa@taskmate.id'],
            [
                'name' => 'Mahasiswa Demo',
                'password' => 'password123',
                'role' => User::ROLE_USER,
            ]
        );

        // Akun Pengguna 2 (untuk pengujian isolasi otorisasi data TM-03 / FR-01 AC5)
        $budi = User::updateOrCreate(
            ['email' => 'budi@taskmate.id'],
            [
                'name' => 'Budi Santoso',
                'password' => 'password123',
                'role' => User::ROLE_USER,
            ]
        );

        if ($mahasiswa->tasks()->count() === 0) {
            $contohTugas = [
                [
                    'title' => 'Laporan Praktikum Normalisasi',
                    'course_name' => 'Basis Data',
                    'deadline' => $d(-3),
                    'status' => 'Sedang Dikerjakan',
                    'priority' => 'High',
                    'description' => 'Normalisasi 1NF sampai 3NF untuk studi kasus toko buku.',
                    'completed_at' => null,
                    'tags' => ['laporan', 'praktikum'],
                ],
                [
                    'title' => 'Kuis 2 Bab Routing',
                    'course_name' => 'Jaringan Komputer',
                    'deadline' => $d(2, 9, 0),
                    'status' => 'Belum Dikerjakan',
                    'priority' => 'Medium',
                    'description' => null,
                    'completed_at' => null,
                    'tags' => ['kuis', 'routing'],
                ],
                [
                    'title' => 'Presentasi Kelompok Agile',
                    'course_name' => 'Software Management',
                    'deadline' => $d(5, 13, 0),
                    'status' => 'Belum Dikerjakan',
                    'priority' => 'Medium',
                    'description' => 'Bahas Scrum dan perbedaannya dengan Waterfall.',
                    'completed_at' => null,
                    'tags' => ['presentasi'],
                ],
                [
                    'title' => 'Analisis FFT dan DCT',
                    'course_name' => 'Image Processing',
                    'deadline' => $d(6),
                    'status' => 'Sedang Dikerjakan',
                    'priority' => 'High',
                    'description' => null,
                    'completed_at' => null,
                    'tags' => ['analisis', 'colab'],
                ],
                [
                    'title' => 'Proyek Sistem Terdistribusi',
                    'course_name' => 'Sistem Terdistribusi',
                    'deadline' => $d(14),
                    'status' => 'Belum Dikerjakan',
                    'priority' => 'Low',
                    'description' => null,
                    'completed_at' => null,
                    'tags' => [],
                ],
                [
                    'title' => 'Rangkuman Bab 4',
                    'course_name' => 'Basis Data',
                    'deadline' => $d(-5),
                    'status' => 'Selesai',
                    'priority' => 'Medium',
                    'description' => null,
                    'completed_at' => $d(-6, 20, 0),
                    'tags' => ['rangkuman'],
                ],
            ];

            foreach ($contohTugas as $item) {
                $tags = $item['tags'];
                unset($item['tags']);

                /** @var Task $task */
                $task = $mahasiswa->tasks()->create($item);
                $task->syncTagNames($tags);
            }
        }

        if ($budi->tasks()->count() === 0) {
            $taskBudi = $budi->tasks()->create([
                'title' => 'Tugas Privat Budi',
                'course_name' => 'Rekayasa Perangkat Lunak',
                'deadline' => $d(4),
                'status' => 'Belum Dikerjakan',
                'priority' => 'High',
                'description' => 'Tugas milik akun Budi untuk uji isolasi kepemilikan.',
                'completed_at' => null,
            ]);
            $taskBudi->syncTagNames(['rpl', 'privat']);
        }

        if (AiLog::count() === 0) {
            $w = fn (int $hari, int $jam, int $menit) => $now->copy()->addDays($hari)->setTime($jam, $menit);

            AiLog::insert([
                [
                    'user_id' => $mahasiswa->id,
                    'feature' => 'tagging',
                    'status' => 'sukses',
                    'latency_ms' => 812,
                    'used_fallback' => false,
                    'error_code' => null,
                    'created_at' => $w(-1, 10, 2),
                ],
                [
                    'user_id' => $mahasiswa->id,
                    'feature' => 'priority',
                    'status' => 'timeout',
                    'latency_ms' => null,
                    'used_fallback' => true,
                    'error_code' => 'ERR_TIMEOUT',
                    'created_at' => $w(-1, 9, 40),
                ],
                [
                    'user_id' => $budi->id,
                    'feature' => 'summary',
                    'status' => 'gagal',
                    'latency_ms' => null,
                    'used_fallback' => true,
                    'error_code' => 'HTTP_503',
                    'created_at' => $w(-2, 16, 5),
                ],
                [
                    'user_id' => $budi->id,
                    'feature' => 'tagging',
                    'status' => 'tidak_valid',
                    'latency_ms' => null,
                    'used_fallback' => true,
                    'error_code' => 'BAD_JSON',
                    'created_at' => $w(-3, 11, 31),
                ],
            ]);
        }
    }
}
