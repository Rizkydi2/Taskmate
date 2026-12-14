<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class TaskController extends Controller
{
    /**
     * TM-04, TM-07 (Filter kombinasi AND), & TM-08 (Sort): Daftar tugas milik pengguna.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $semua = $user->tasks()->with('tags')->get();

        $dariRaw = $request->input('dari');
        $sampaiRaw = $request->input('sampai');
        $dari = null;
        $sampai = null;
        $galat = null;

        if ($dariRaw) {
            try {
                $dari = Carbon::parse((string) $dariRaw, 'Asia/Jakarta')->startOfDay();
            } catch (Throwable) {
                $galat = 'Format tanggal filter tidak valid.';
            }
        }

        if ($sampaiRaw) {
            try {
                $sampai = Carbon::parse((string) $sampaiRaw, 'Asia/Jakarta')->endOfDay();
            } catch (Throwable) {
                $galat = 'Format tanggal filter tidak valid.';
            }
        }

        if ($dari && $sampai && $sampai->lt($dari)) {
            $galat = 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
            $dari = $sampai = null;
        }

        $query = $user->tasks()->with('tags');

        if ($dari) {
            $query->where('deadline', '>=', $dari);
        }

        if ($sampai) {
            $query->where('deadline', '<=', $sampai);
        }

        if ($request->filled('status') && in_array($request->input('status'), Task::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('matkul')) {
            $query->where('course_name', $request->input('matkul'));
        }

        if ($request->filled('prioritas') && in_array($request->input('prioritas'), Task::PRIORITIES, true)) {
            $query->where('priority', $request->input('prioritas'));
        }

        $direction = $request->input('arah', 'n') === 'd' ? 'desc' : 'asc';
        $urut = $request->input('urut', 'd');

        match ($urut) {
            's' => $query->orderByRaw(
                "CASE status WHEN 'Belum Dikerjakan' THEN 1 WHEN 'Sedang Dikerjakan' THEN 2 WHEN 'Selesai' THEN 3 ELSE 4 END {$direction}"
            )->orderBy('deadline'),
            'c' => $query->orderBy('course_name', $direction)->orderBy('deadline'),
            'p' => $query->orderByRaw(
                "CASE priority WHEN 'Low' THEN 1 WHEN 'Medium' THEN 2 WHEN 'High' THEN 3 ELSE 0 END {$direction}"
            )->orderBy('deadline'),
            default => $query->orderBy('deadline', $direction),
        };

        $hasil = $query->get();

        return view('pengguna.daftar-tugas', [
            'tugas' => $hasil,
            'semuaTugas' => $semua,
            'totalSemua' => $semua->count(),
            'daftarStatus' => Task::STATUSES,
            'daftarPrioritas' => Task::PRIORITIES,
            'daftarMatkul' => $semua->pluck('matkul')->unique()->sort()->values(),
            'galatFilter' => $galat,
        ]);
    }

    /**
     * TM-04: Arahkan ke Daftar Tugas dengan popup Tambah Tugas terbuka (?tambah=1).
     */
    public function create(Request $request): RedirectResponse
    {
        $this->authorize('create', Task::class);

        return redirect()->route('tugas.index', ['tambah' => 1]);
    }

    /**
     * TM-04: Simpan tugas baru beserta tag ke database (FR-02 AC1-AC3).
     */
    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $data = $request->validated();
        $deadline = Carbon::parse($data['deadline'], 'Asia/Jakarta');

        $task = $request->user()->tasks()->create([
            'title' => trim($data['judul']),
            'course_name' => trim($data['matkul']),
            'deadline' => $deadline,
            'description' => isset($data['deskripsi']) && trim($data['deskripsi']) !== '' ? trim($data['deskripsi']) : null,
            'status' => $data['status'],
            'priority' => $data['prioritas'],
            'completed_at' => $data['status'] === 'Selesai' ? now('Asia/Jakarta') : null,
        ]);

        $task->syncTagNames($data['tag'] ?? []);

        return redirect()
            ->route('tugas.index')
            ->with('status', 'Tugas berhasil ditambahkan.');
    }

    /**
     * TM-03 & TM-04: Detail tugas dengan otorisasi kepemilikan (FR-01 AC5, FR-02 AC4).
     */
    public function show(Request $request, Task $task): View
    {
        $this->authorize('view', $task);

        $task->load('tags');

        return view('pengguna.detail-tugas', [
            't' => $task,
            'semuaTugas' => $request->user()->tasks()->with('tags')->get(),
        ]);
    }

    /**
     * TM-03 & TM-05: Form ubah tugas dengan otorisasi kepemilikan.
     */
    public function edit(Request $request, Task $task): View
    {
        $this->authorize('update', $task);

        $task->load('tags');

        return view('pengguna.tugas-form', [
            'mode' => 'ubah',
            'tugas' => $task,
            'saran' => null,
            'gagal' => false,
            'semuaTugas' => $request->user()->tasks()->with('tags')->get(),
        ]);
    }

    /**
     * TM-03 & TM-05: Perbarui tugas & tag (FR-02 AC5).
     */
    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validated();
        $deadline = Carbon::parse($data['deadline'], 'Asia/Jakarta');
        $newStatus = $data['status'];

        $completedAt = match (true) {
            $newStatus === 'Selesai' => $task->completed_at ?? now('Asia/Jakarta'),
            default => null,
        };

        $task->update([
            'title' => trim($data['judul']),
            'course_name' => trim($data['matkul']),
            'deadline' => $deadline,
            'description' => isset($data['deskripsi']) && trim($data['deskripsi']) !== '' ? trim($data['deskripsi']) : null,
            'status' => $newStatus,
            'priority' => $data['prioritas'],
            'completed_at' => $completedAt,
        ]);

        $task->syncTagNames($data['tag'] ?? []);

        // Dari popup modal (Daftar Tugas) kembali ke daftar; dari halaman ubah penuh ke halaman detail
        $redirect = $request->input('_form') === 'ubah'
            ? redirect()->route('tugas.index')
            : redirect()->route('tugas.detail', $task->id);

        return $redirect->with('status', 'Tugas berhasil diperbarui.');
    }

    /**
     * TM-03 & TM-06 (FR-03 AC1): Satu aksi tandai selesai / kembalikan status.
     */
    public function toggleComplete(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        if ($task->status === 'Selesai') {
            $requestedStatus = $request->input('status');
            $nextStatus = in_array($requestedStatus, ['Belum Dikerjakan', 'Sedang Dikerjakan'], true)
                ? $requestedStatus
                : 'Belum Dikerjakan';

            $task->update([
                'status' => $nextStatus,
                'completed_at' => null,
            ]);

            $pesan = 'Status tugas dikembalikan ke '.$nextStatus.'.';
        } else {
            $task->update([
                'status' => 'Selesai',
                'completed_at' => now('Asia/Jakarta'),
            ]);

            $pesan = 'Tugas ditandai selesai.';
        }

        return back()->with('status', $pesan);
    }

    /**
     * TM-03 & TM-05: Hapus tugas permanen (FR-02 AC6).
     */
    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return redirect()
            ->route('tugas.index')
            ->with('status', 'Tugas berhasil dihapus.');
    }
}
