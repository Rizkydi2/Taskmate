<?php

namespace Tests\Feature;

use App\Models\AiLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiAndAdminLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_saran_ai_fallback_bekerja_tanpa_menyimpan_tugas_dan_mencatat_log(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->actingAs($user)->get(route('tugas.tinjau', [
            'judul' => 'Laporan Praktikum Normalisasi',
            'matkul' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i'),
            'gagal' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('Fallback');
        $response->assertSee('basis-data');

        // Tidak ada tugas tersimpan sebelum pengguna menekan Simpan (FR-06 AC1)
        $this->assertDatabaseCount('tasks', 0);

        // Log pemanggilan AI tercatat di tabel ai_logs (FR-08 AC1)
        $this->assertDatabaseCount('ai_logs', 2);
        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'feature' => 'tagging',
            'used_fallback' => true,
            'error_code' => 'SIMULATED_FAIL',
        ]);
    }

    public function test_admin_dapat_melihat_dan_memfilter_log_ai(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        AiLog::create([
            'user_id' => $user->id,
            'feature' => 'tagging',
            'status' => 'sukses',
            'latency_ms' => 420,
            'used_fallback' => false,
            'error_code' => null,
            'created_at' => now('Asia/Jakarta'),
        ]);

        AiLog::create([
            'user_id' => $user->id,
            'feature' => 'priority',
            'status' => 'timeout',
            'latency_ms' => null,
            'used_fallback' => true,
            'error_code' => 'ERR_TIMEOUT',
            'created_at' => now('Asia/Jakarta'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.log', ['fitur' => 'priority', 'status' => 'timeout']))
            ->assertOk()
            ->assertSee('ERR_TIMEOUT')
            ->assertDontSee('420');
    }
}
