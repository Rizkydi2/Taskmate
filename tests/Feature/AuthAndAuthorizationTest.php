<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tm01_registrasi_berhasil_membuat_pengguna_dan_langsung_masuk_dashboard(): void
    {
        $response = $this->post(route('daftar.proses'), [
            'nama' => 'Rifky Mahasiswa',
            'email' => 'rifky@student.ac.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin', // upaya eskalasi role harus diabaikan (FR-01 AC2)
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'rifky@student.ac.id')->first();
        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertSame('user', session('role'));
    }

    public function test_tm01_registrasi_menolak_email_duplikat_dan_password_pendek(): void
    {
        User::factory()->create(['email' => 'terdaftar@taskmate.id']);

        $response = $this->from(route('daftar'))->post(route('daftar.proses'), [
            'email' => 'terdaftar@taskmate.id',
            'phone' => 'abc',
            'password' => '1234567',
            'password_confirmation' => 'beda',
        ]);

        $response->assertRedirect(route('daftar'));
        $response->assertSessionHasErrors(['email', 'phone', 'password', 'password_confirmation']);
        $this->assertGuest();

        // Form frontend baru (email, phone, password tanpa field nama) harus berhasil
        $ok = $this->post(route('daftar.proses'), [
            'email' => 'mahasiswa.baru@campus.ac.id',
            'phone' => '081234567890',
            'password' => 'rahasia123',
        ]);
        $ok->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'mahasiswa.baru@campus.ac.id',
            'phone' => '081234567890',
            'role' => User::ROLE_USER,
        ]);
        $this->assertSame('mahasiswa.baru', session('nama'));
    }

    public function test_tm02_login_pengguna_dan_admin_serta_pesan_galat_generik(): void
    {
        $user = User::factory()->create([
            'email' => 'user@taskmate.id',
            'password' => 'password123',
            'role' => User::ROLE_USER,
        ]);

        $admin = User::factory()->create([
            'email' => 'admin@taskmate.id',
            'password' => 'password123',
            'role' => User::ROLE_ADMIN,
        ]);

        // Kredensial salah -> pesan generik
        $failed = $this->from(route('masuk'))->post(route('masuk.proses'), [
            'email' => 'user@taskmate.id',
            'password' => 'salahbanget',
        ]);
        $failed->assertRedirect(route('masuk'));
        $failed->assertSessionHasErrors(['email' => 'Email atau password tidak valid.']);
        $this->assertGuest();

        // Login pengguna -> dashboard
        $this->post(route('masuk.proses'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        // Logout mengakhiri sesi
        $this->post(route('keluar'))->assertRedirect(route('masuk'));
        $this->assertGuest();

        // Halaman terproteksi tidak bisa dibuka tanpa sesi aktif
        $this->get(route('dashboard'))->assertRedirect(route('masuk'));
        $this->get(route('tugas.index'))->assertRedirect(route('masuk'));

        // Login admin -> log AI
        $this->post(route('masuk.proses'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.log'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_tm03_isolasi_kepemilikan_tugas_dan_otorisasi_peran(): void
    {
        $userA = User::factory()->create(['role' => User::ROLE_USER]);
        $userB = User::factory()->create(['role' => User::ROLE_USER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $taskB = Task::create([
            'user_id' => $userB->id,
            'title' => 'Tugas Rahasia User B',
            'course_name' => 'Keamanan Sistem',
            'deadline' => now('Asia/Jakarta')->addDays(2),
            'status' => 'Belum Dikerjakan',
            'priority' => 'High',
        ]);

        // User A tidak boleh melihat, mengubah, toggle, atau menghapus tugas User B
        $this->actingAs($userA)->get(route('tugas.detail', $taskB->id))->assertForbidden();
        $this->actingAs($userA)->get(route('tugas.ubah', $taskB->id))->assertForbidden();
        $this->actingAs($userA)->put(route('tugas.perbarui', $taskB->id), [
            'judul' => 'Hack',
            'matkul' => 'Hack',
            'deadline' => now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i'),
            'status' => 'Selesai',
            'prioritas' => 'High',
        ])->assertForbidden();
        $this->actingAs($userA)->patch(route('tugas.toggle', $taskB->id))->assertForbidden();
        $this->actingAs($userA)->delete(route('tugas.hapus', $taskB->id))->assertForbidden();

        // Data tugas User B tidak boleh muncul di daftar User A
        $this->actingAs($userA)
            ->get(route('tugas.index'))
            ->assertOk()
            ->assertDontSee('Tugas Rahasia User B');

        // User non-admin tidak boleh mengakses Log AI
        $this->actingAs($userA)->get(route('admin.log'))->assertForbidden();

        // Admin tidak boleh mengakses halaman tugas pengguna (FR-08 AC2)
        $this->actingAs($admin)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('tugas.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('tugas.detail', $taskB->id))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.log'))->assertOk();
    }

    public function test_database_seeder_berjalan_dan_akun_demo_bisa_login(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => 'admin@taskmate.id', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'mahasiswa@taskmate.id', 'role' => 'user']);
        $this->assertDatabaseHas('users', ['email' => 'budi@taskmate.id', 'role' => 'user']);
        $this->assertDatabaseCount('tasks', 7);
        $this->assertDatabaseCount('ai_logs', 4);

        $this->post(route('masuk.proses'), [
            'email' => 'mahasiswa@taskmate.id',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
    }
}
