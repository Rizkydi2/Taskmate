<?php

namespace Tests\Feature;

use App\Models\AiLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RequirementsTm06ToTm15Test extends TestCase
{
    use RefreshDatabase;

    public function test_tm06_tandai_selesai_dan_kembalikan_status(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Tugas Terlambat',
            'course_name' => 'RPL',
            'deadline' => now('Asia/Jakarta')->subDay(),
            'status' => 'Belum Dikerjakan',
            'priority' => 'High',
        ]);

        $this->assertTrue($task->terlambat);

        // Satu aksi menandai selesai & mencatat completed_at; tidak pernah berlabel Terlambat
        $this->actingAs($user)
            ->patch(route('tugas.toggle', $task->id))
            ->assertRedirect();

        $task->refresh();
        $this->assertSame('Selesai', $task->status);
        $this->assertNotNull($task->completed_at);
        $this->assertFalse($task->terlambat);

        // Kembalikan ke status pilihan (Sedang Dikerjakan) menghapus completed_at
        $this->actingAs($user)
            ->patch(route('tugas.toggle', $task->id), ['status' => 'Sedang Dikerjakan'])
            ->assertRedirect();

        $task->refresh();
        $this->assertSame('Sedang Dikerjakan', $task->status);
        $this->assertNull($task->completed_at);
    }

    public function test_tm07_dan_tm08_filter_kombinasi_and_serta_sort_naik_turun(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Alpha Low',
            'course_name' => 'Algoritma',
            'deadline' => now('Asia/Jakarta')->addDays(1),
            'status' => 'Belum Dikerjakan',
            'priority' => 'Low',
        ]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Beta High',
            'course_name' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->addDays(3),
            'status' => 'Sedang Dikerjakan',
            'priority' => 'High',
        ]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Gamma Medium',
            'course_name' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->addDays(6),
            'status' => 'Selesai',
            'priority' => 'Medium',
            'completed_at' => now('Asia/Jakarta'),
        ]);

        // TM-07: Rentang tanggal terbalik menampilkan pesan galat filter
        $this->actingAs($user)
            ->get(route('tugas.index', [
                'dari' => now('Asia/Jakarta')->addDays(5)->toDateString(),
                'sampai' => now('Asia/Jakarta')->addDays(1)->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Tanggal akhir tidak boleh lebih awal dari tanggal mulai.');

        // TM-07: Filter kombinasi AND (matkul + rentang tanggal)
        $this->actingAs($user)
            ->get(route('tugas.index', [
                'matkul' => 'Basis Data',
                'dari' => now('Asia/Jakarta')->addDays(2)->toDateString(),
                'sampai' => now('Asia/Jakarta')->addDays(4)->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Beta High')
            ->assertDontSee('Gamma Medium')
            ->assertDontSee('Alpha Low');

        // TM-08: Sort prioritas turun => High > Medium > Low
        $this->actingAs($user)
            ->get(route('tugas.index', ['urut' => 'p', 'arah' => 'd']))
            ->assertOk()
            ->assertSeeInOrder(['Beta High', 'Gamma Medium', 'Alpha Low']);

        // TM-08: Sort status naik => Belum Dikerjakan, Sedang Dikerjakan, Selesai
        $this->actingAs($user)
            ->get(route('tugas.index', ['urut' => 's', 'arah' => 'n']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Low', 'Beta High', 'Gamma Medium']);

        // TM-08: Sort tetap bekerja bersama filter aktif
        $this->actingAs($user)
            ->get(route('tugas.index', ['matkul' => 'Basis Data', 'urut' => 'd', 'arah' => 'd']))
            ->assertOk()
            ->assertSeeInOrder(['Gamma Medium', 'Beta High'])
            ->assertDontSee('Alpha Low');
    }

    public function test_tm09_dashboard_akurat_dengan_kartu_popup_dan_isolasi_pengguna(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $other = User::factory()->create(['role' => User::ROLE_USER]);

        // 1 terlambat, 1 jatuh tempo 7 hari, 1 selesai, 1 > 7 hari
        Task::create([
            'user_id' => $user->id,
            'title' => 'Telat 1',
            'course_name' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->subDays(2),
            'status' => 'Belum Dikerjakan',
            'priority' => 'High',
        ]);
        Task::create([
            'user_id' => $user->id,
            'title' => 'Minggu Ini 1',
            'course_name' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->addDays(2),
            'status' => 'Sedang Dikerjakan',
            'priority' => 'Medium',
        ]);
        Task::create([
            'user_id' => $user->id,
            'title' => 'Selesai 1',
            'course_name' => 'Jarkom',
            'deadline' => now('Asia/Jakarta')->subDay(),
            'status' => 'Selesai',
            'priority' => 'Low',
            'completed_at' => now('Asia/Jakarta'),
        ]);
        Task::create([
            'user_id' => $user->id,
            'title' => 'Lama 1',
            'course_name' => 'RPL',
            'deadline' => now('Asia/Jakarta')->addDays(15),
            'status' => 'Belum Dikerjakan',
            'priority' => 'Low',
        ]);

        // Tugas milik pengguna lain tidak boleh terhitung di dashboard
        Task::create([
            'user_id' => $other->id,
            'title' => 'Tugas Orang Lain',
            'course_name' => 'Matkul Rahasia',
            'deadline' => now('Asia/Jakarta')->addDay(),
            'status' => 'Belum Dikerjakan',
            'priority' => 'High',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertOk()->assertDontSee('Tugas Orang Lain')->assertDontSee('Matkul Rahasia');

        $statistik = collect($response->viewData('statistik'))->keyBy('key');
        $this->assertSame(4, $statistik['total']['angka']);
        $this->assertSame(3, $statistik['belum']['angka']);
        $this->assertSame(1, $statistik['selesai']['angka']);
        $this->assertSame(1, $statistik['minggu']['angka']);
        $this->assertSame(1, $statistik['terlambat']['angka']);
        $this->assertSame(2, $response->viewData('perMatkul')['Basis Data']);
    }

    public function test_tm10_tm12_tm14_auto_tagging_prioritas_minimisasi_data_dan_tanpa_auto_simpan(): void
    {
        config([
            'services.llm.api_url' => 'https://llm.test/v1/chat/completions',
            'services.llm.api_key' => 'secret-llm-api-key-12345',
            'services.llm.model' => 'gpt-4o-mini',
            'services.llm.timeout' => 10,
        ]);

        $user = User::factory()->create([
            'name' => 'NamaRahasiaMahasiswa',
            'email' => 'rahasia.mahasiswa@kampus.ac.id',
            'phone' => '089911223344',
            'role' => User::ROLE_USER,
        ]);

        Http::fake([
            'https://llm.test/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'tags' => ['basis-data', 'normalisasi', 'praktikum'],
                                'priority' => 'High',
                                'reason' => 'Deadline tinggal 2 hari lagi sehingga perlu diprioritaskan.',
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        // TM-10 & TM-14: Berhasil pada tugas tanpa deskripsi lewat AJAX popup (tugas.saran)
        $response = $this->actingAs($user)->getJson(route('tugas.saran', [
            'judul' => 'Laporan Normalisasi',
            'matkul' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d\TH:i'),
        ]));

        $response->assertOk()
            ->assertJsonPath('saran.ai', true)
            ->assertJsonPath('saran.source', 'AI')
            ->assertJsonPath('saran.p', 'High')
            ->assertJsonCount(3, 'saran.g');

        // TM-14 (FR-06 AC1): Tidak ada tugas yang tersimpan sebelum pengguna menekan Simpan
        $this->assertDatabaseCount('tasks', 0);

        // TM-12 (FR-05 AC3): Inspeksi payload ke LLM => 0 nama, email, phone, user_id, password
        Http::assertSent(function (HttpClientRequest $request) use ($user) {
            $body = $request->body();

            return str_contains($body, 'Laporan Normalisasi')
                && str_contains($body, 'Basis Data')
                && ! str_contains($body, $user->name)
                && ! str_contains($body, $user->email)
                && ! str_contains($body, (string) $user->phone)
                && ! str_contains($body, 'password');
        });

        // TM-15 (FR-08 AC1): Log AI tercatat dengan status sukses & 0 data sensitif
        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'feature' => 'tagging',
            'status' => 'sukses',
            'used_fallback' => false,
        ]);
        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'feature' => 'priority',
            'status' => 'sukses',
            'used_fallback' => false,
        ]);
    }

    public function test_tm11_ringkasan_mingguan_memanggil_ai_dan_kosong_tanpa_panggil_ai(): void
    {
        config([
            'services.llm.api_url' => 'https://llm.test/v1/chat/completions',
            'services.llm.api_key' => 'secret-llm-api-key-12345',
        ]);

        $user = User::factory()->create([
            'name' => 'RahasiaRingkasan',
            'email' => 'ringkasan@kampus.ac.id',
            'role' => User::ROLE_USER,
        ]);

        Http::fake([
            'https://llm.test/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'summary' => 'Fokus selesaikan Laporan RPL terlebih dahulu sebelum deadline 2 hari lagi.',
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Kasus 1: Tidak ada tugas 7 hari ke depan -> pesan kosong TANPA memanggil LLM & 0 log
        $emptyResponse = $this->actingAs($user)->postJson(route('ai.weekly_summary'));
        $emptyResponse->assertOk()
            ->assertJsonPath('empty', true)
            ->assertJsonPath('summary', 'Tidak ada tugas belum selesai dengan deadline dalam 7 hari ke depan.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('ai_logs', 0);

        // Kasus 2: Ada 1 tugas aktif dalam 7 hari, 1 selesai, 1 > 7 hari
        Task::create([
            'user_id' => $user->id,
            'title' => 'Laporan RPL',
            'course_name' => 'RPL',
            'deadline' => now('Asia/Jakarta')->addDays(2),
            'status' => 'Belum Dikerjakan',
            'priority' => 'High',
        ]);
        Task::create([
            'user_id' => $user->id,
            'title' => 'Sudah Beres',
            'course_name' => 'RPL',
            'deadline' => now('Asia/Jakarta')->addDay(),
            'status' => 'Selesai',
            'priority' => 'Low',
            'completed_at' => now('Asia/Jakarta'),
        ]);
        Task::create([
            'user_id' => $user->id,
            'title' => 'Bulan Depan',
            'course_name' => 'RPL',
            'deadline' => now('Asia/Jakarta')->addDays(20),
            'status' => 'Belum Dikerjakan',
            'priority' => 'Low',
        ]);

        $summaryResponse = $this->actingAs($user)->postJson(route('ai.weekly_summary'));
        $summaryResponse->assertOk()
            ->assertJsonPath('empty', false)
            ->assertJsonPath('ai', true)
            ->assertJsonPath('source', 'AI')
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.judul', 'Laporan RPL');

        // TM-12: Payload ringkasan mingguan bebas PII
        Http::assertSent(function (HttpClientRequest $request) use ($user) {
            $body = $request->body();

            return str_contains($body, 'Laporan RPL')
                && ! str_contains($body, 'Sudah Beres')
                && ! str_contains($body, 'Bulan Depan')
                && ! str_contains($body, $user->name)
                && ! str_contains($body, $user->email);
        });

        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'feature' => 'summary',
            'status' => 'sukses',
            'used_fallback' => false,
        ]);
    }

    public function test_tm13_fallback_dan_validasi_response_untuk_timeout_http_error_dan_bad_json(): void
    {
        config([
            'services.llm.api_url' => 'https://llm.test/v1/chat/completions',
            'services.llm.api_key' => 'secret-llm-api-key-12345',
        ]);

        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $step = 0;
        Http::fake([
            'https://llm.test/v1/chat/completions' => function () use (&$step) {
                $step++;

                return match ($step) {
                    1 => throw new ConnectionException('Connection timed out'),
                    2 => Http::response(['error' => 'Service Unavailable Raw Error'], 503),
                    default => Http::response([
                        'choices' => [
                            ['message' => ['content' => json_encode(['tags' => ['ok'], 'priority' => 'INVALID_LEVEL', 'reason' => 'test'])]],
                        ],
                    ], 200),
                };
            },
        ]);

        // 1) Timeout => Fallback <= 1s, status=timeout, error_code=ERR_TIMEOUT
        $start = microtime(true);
        $timeoutRes = $this->actingAs($user)->postJson(route('ai.suggest_priority'), [
            'judul' => 'Tugas Mendesak',
            'matkul' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i'),
        ]);
        $elapsed = microtime(true) - $start;

        $timeoutRes->assertOk()
            ->assertJsonPath('ai', false)
            ->assertJsonPath('source', 'Fallback')
            ->assertJsonPath('priority', 'High');
        $this->assertLessThanOrEqual(1.0, $elapsed);
        $this->assertStringNotContainsString('Connection timed out', $timeoutRes->getContent());
        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'feature' => 'priority',
            'status' => 'timeout',
            'used_fallback' => true,
            'error_code' => 'ERR_TIMEOUT',
        ]);

        // 2) HTTP 503 => Fallback, status=gagal, error_code=HTTP_503
        $httpErr = $this->actingAs($user)->postJson(route('ai.suggest_tags'), [
            'judul' => 'Tugas Jarkom',
            'matkul' => 'Jaringan Komputer',
            'deadline' => now('Asia/Jakarta')->addDays(5)->format('Y-m-d\TH:i'),
        ]);
        $httpErr->assertOk()
            ->assertJsonPath('source', 'Fallback')
            ->assertJsonPath('tags.0', 'jaringan-komputer');
        $this->assertStringNotContainsString('Service Unavailable Raw Error', $httpErr->getContent());
        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'feature' => 'tagging',
            'status' => 'gagal',
            'used_fallback' => true,
            'error_code' => 'HTTP_503',
        ]);

        // 3) Response tidak valid (priority di luar enum) => Fallback, status=tidak_valid, error_code=BAD_JSON
        $badJson = $this->actingAs($user)->postJson(route('ai.suggest_priority'), [
            'judul' => 'Tugas Jauh',
            'matkul' => 'RPL',
            'deadline' => now('Asia/Jakarta')->addDays(14)->format('Y-m-d\TH:i'),
        ]);
        $badJson->assertOk()
            ->assertJsonPath('source', 'Fallback')
            ->assertJsonPath('priority', 'Low');
        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'feature' => 'priority',
            'status' => 'tidak_valid',
            'used_fallback' => true,
            'error_code' => 'BAD_JSON',
        ]);
    }

    public function test_tm15_log_ai_admin_filter_privasi_dan_isolasi_akses(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create([
            'name' => 'UserPrivat',
            'email' => 'privat@kampus.ac.id',
            'role' => User::ROLE_USER,
        ]);

        AiLog::create([
            'user_id' => $user->id,
            'feature' => 'summary',
            'status' => 'sukses',
            'latency_ms' => 515,
            'used_fallback' => false,
            'error_code' => null,
            'created_at' => now('Asia/Jakarta')->subDay(),
        ]);

        // Non-admin ditolak akses Log AI
        $this->actingAs($user)->get(route('admin.log'))->assertForbidden();

        // Admin ditolak akses endpoint AI pengguna
        $this->actingAs($admin)->postJson(route('ai.weekly_summary'))->assertForbidden();

        // Admin melihat metadata saja (kode referensi U-xxxx, 0 nama/email/password)
        $expectedRef = 'U-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
        $this->actingAs($admin)
            ->get(route('admin.log', ['fitur' => 'summary', 'status' => 'sukses']))
            ->assertOk()
            ->assertSee($expectedRef)
            ->assertSee('515')
            ->assertDontSee($user->name)
            ->assertDontSee($user->email);
    }
}
