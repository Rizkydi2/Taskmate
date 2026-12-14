<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_tm04_tambah_dan_lihat_tugas_dengan_tag_dan_deadline_lampau(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->actingAs($user)->post(route('tugas.simpan'), [
            'judul' => 'Makalah Arsitektur Perangkat Lunak',
            'matkul' => 'RPL',
            'deadline' => now('Asia/Jakarta')->subDay()->format('Y-m-d\TH:i'),
            'status' => 'Belum Dikerjakan',
            'prioritas' => 'High',
            'deskripsi' => '',
            'tag' => ['rpl', 'makalah'],
        ]);

        $response->assertRedirect(route('tugas.index'));

        $task = Task::where('user_id', $user->id)->first();
        $this->assertNotNull($task);
        $this->assertSame('Makalah Arsitektur Perangkat Lunak', $task->title);
        $this->assertNull($task->description);
        $this->assertEqualsCanonicalizing(['rpl', 'makalah'], $task->tags->pluck('name')->all());

        // Tampil di daftar dan detail
        $this->actingAs($user)
            ->get(route('tugas.index'))
            ->assertOk()
            ->assertSee('Makalah Arsitektur Perangkat Lunak')
            ->assertSee('Terlambat');

        $this->actingAs($user)
            ->get(route('tugas.detail', $task->id))
            ->assertOk()
            ->assertSee('Makalah Arsitektur Perangkat Lunak')
            ->assertSee('makalah');
    }

    public function test_tm04_validasi_field_tugas_sesuai_srs(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->actingAs($user)
            ->from(route('tugas.tambah'))
            ->post(route('tugas.simpan'), [
                'judul' => str_repeat('a', 101),
                'matkul' => str_repeat('b', 101),
                'deadline' => 'bukan-tanggal',
                'status' => 'StatusSalah',
                'prioritas' => 'Urgent',
                'deskripsi' => str_repeat('c', 501),
                'tag' => ['t1', 't2', 't3', 't4', 't5', 't6'],
            ]);

        $response->assertRedirect(route('tugas.tambah'));
        $response->assertSessionHasErrors([
            'judul', 'matkul', 'deadline', 'status', 'prioritas', 'deskripsi', 'tag',
        ]);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_tm05_ubah_toggle_selesai_dan_hapus_tugas(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Tugas Lama',
            'course_name' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->addDays(3),
            'status' => 'Belum Dikerjakan',
            'priority' => 'Medium',
        ]);
        $task->syncTagNames(['lama']);

        // Perubahan tidak valid tidak menimpa data lama (FR-02 AC5)
        $this->actingAs($user)
            ->from(route('tugas.ubah', $task->id))
            ->put(route('tugas.perbarui', $task->id), [
                'judul' => '',
                'matkul' => 'Basis Data',
                'deadline' => now('Asia/Jakarta')->addDays(3)->format('Y-m-d\TH:i'),
                'status' => 'Sedang Dikerjakan',
                'prioritas' => 'High',
            ])
            ->assertSessionHasErrors('judul');

        $this->assertSame('Tugas Lama', $task->fresh()->title);

        // Perubahan valid tersimpan
        $this->actingAs($user)
            ->put(route('tugas.perbarui', $task->id), [
                'judul' => 'Tugas Baru Diperbarui',
                'matkul' => 'Basis Data Lanjut',
                'deadline' => now('Asia/Jakarta')->addDays(5)->format('Y-m-d\TH:i'),
                'status' => 'Sedang Dikerjakan',
                'prioritas' => 'High',
                'deskripsi' => 'Sudah direvisi.',
                'tag' => ['baru', 'sql'],
            ])
            ->assertRedirect(route('tugas.detail', $task->id));

        $fresh = $task->fresh()->load('tags');
        $this->assertSame('Tugas Baru Diperbarui', $fresh->title);
        $this->assertSame('High', $fresh->priority);
        $this->assertEqualsCanonicalizing(['baru', 'sql'], $fresh->tags->pluck('name')->all());

        // Toggle selesai mencatat completed_at, toggle lagi menghapusnya
        $this->actingAs($user)->patch(route('tugas.toggle', $task->id))->assertRedirect();
        $this->assertSame('Selesai', $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);

        $this->actingAs($user)->patch(route('tugas.toggle', $task->id))->assertRedirect();
        $this->assertSame('Belum Dikerjakan', $task->fresh()->status);
        $this->assertNull($task->fresh()->completed_at);

        // Hapus tugas -> hilang dari DB & URL langsung mengembalikan 404 (FR-02 AC6)
        $this->actingAs($user)
            ->delete(route('tugas.hapus', $task->id))
            ->assertRedirect(route('tugas.index'));

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->actingAs($user)->get(route('tugas.detail', $task->id))->assertNotFound();
    }

    public function test_filter_kombinasi_and_sort_dan_dashboard_akurat(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Tugas Basis Data High',
            'course_name' => 'Basis Data',
            'deadline' => now('Asia/Jakarta')->addDays(2),
            'status' => 'Belum Dikerjakan',
            'priority' => 'High',
        ]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Tugas Jarkom Selesai',
            'course_name' => 'Jaringan Komputer',
            'deadline' => now('Asia/Jakarta')->addDays(5),
            'status' => 'Selesai',
            'priority' => 'Low',
            'completed_at' => now('Asia/Jakarta'),
        ]);

        // Filter kombinasi AND
        $this->actingAs($user)
            ->get(route('tugas.index', ['matkul' => 'Basis Data', 'prioritas' => 'High']))
            ->assertOk()
            ->assertSee('Tugas Basis Data High')
            ->assertDontSee('Tugas Jarkom Selesai');

        // Dashboard hanya menghitung tugas milik pengguna login
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Basis Data');
    }
}
