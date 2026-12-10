<?php

namespace App\Http\Controllers;

use App\Services\Ai\AiOrchestratorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AiAssistantController extends Controller
{
    public function __construct(
        private readonly AiOrchestratorService $orchestrator,
    ) {}

    /**
     * GET /pengguna/tugas/saran-ai (tugas.saran)
     * Endpoint AJAX untuk popup modal-tugas.blade.php (TM-10, TM-12, TM-13, TM-14, TM-15).
     */
    public function saran(Request $request): JsonResponse
    {
        $data = $this->validateAiInput($request);
        $deadline = Carbon::parse($data['deadline'], 'Asia/Jakarta');

        $saran = $this->orchestrator->suggestForTask(
            userId: $request->user()->id,
            title: trim($data['judul']),
            courseName: trim($data['matkul']),
            deadline: $deadline,
            description: $data['deskripsi'] ?? null,
            simulateFailure: $request->boolean('gagal'),
        );

        return response()->json([
            'saran' => $saran,
        ]);
    }

    /**
     * POST /ai/suggest-tags (SDD Tabel 3.1 — TM-10, TM-12, TM-13, TM-14, TM-15).
     */
    public function suggestTags(Request $request): JsonResponse
    {
        $data = $this->validateAiInput($request);
        $deadline = Carbon::parse($data['deadline'], 'Asia/Jakarta');

        $result = $this->orchestrator->suggestTags(
            userId: $request->user()->id,
            title: trim($data['judul']),
            courseName: trim($data['matkul']),
            deadline: $deadline,
            description: $data['deskripsi'] ?? null,
            simulateFailure: $request->boolean('gagal'),
        );

        return response()->json($result);
    }

    /**
     * POST /ai/suggest-priority (SDD Tabel 3.1 — TM-10, TM-12, TM-13, TM-14, TM-15).
     */
    public function suggestPriority(Request $request): JsonResponse
    {
        $data = $this->validateAiInput($request);
        $deadline = Carbon::parse($data['deadline'], 'Asia/Jakarta');

        $result = $this->orchestrator->suggestPriority(
            userId: $request->user()->id,
            title: trim($data['judul']),
            courseName: trim($data['matkul']),
            deadline: $deadline,
            description: $data['deskripsi'] ?? null,
            simulateFailure: $request->boolean('gagal'),
        );

        return response()->json($result);
    }

    /**
     * POST /ai/weekly-summary (SDD Tabel 3.1 — TM-11, TM-12, TM-13, TM-15).
     */
    public function weeklySummary(Request $request): JsonResponse
    {
        $now = now('Asia/Jakarta');

        $weeklyTasks = $request->user()
            ->tasks()
            ->where('status', '!=', 'Selesai')
            ->whereBetween('deadline', [$now, $now->copy()->addDays(7)])
            ->orderBy('deadline')
            ->get();

        $result = $this->orchestrator->generateWeeklySummary(
            userId: $request->user()->id,
            weeklyTasks: $weeklyTasks,
            simulateFailure: $request->boolean('gagal'),
        );

        return response()->json($result);
    }

    /**
     * GET /pengguna/tugas/tinjau-saran-ai (tugas.tinjau)
     * Halaman pratinjau saran tag & prioritas tanpa menyimpan ke database sebelum Simpan ditekan.
     */
    public function tinjau(Request $request): View|RedirectResponse
    {
        $gagal = $request->boolean('gagal');

        if ($request->hasAny(['judul', 'matkul', 'deadline'])) {
            if (! $request->filled('judul') || ! $request->filled('matkul') || ! $request->filled('deadline')) {
                return redirect()
                    ->route('tugas.index')
                    ->withInput($request->only('judul', 'matkul', 'deadline') + ['_form' => 'tambah'])
                    ->withErrors(['ai' => 'Isi judul, mata kuliah, dan deadline lebih dulu.']);
            }

            $judul = trim((string) $request->input('judul'));
            $matkul = trim((string) $request->input('matkul'));

            try {
                $deadline = Carbon::parse((string) $request->input('deadline'), 'Asia/Jakarta');
            } catch (Throwable) {
                return redirect()
                    ->route('tugas.index')
                    ->withInput($request->only('judul', 'matkul', 'deadline') + ['_form' => 'tambah'])
                    ->withErrors(['deadline' => 'Format deadline tidak valid.']);
            }
        } else {
            $judul = 'Laporan Praktikum Normalisasi';
            $matkul = 'Basis Data';
            $deadline = now('Asia/Jakarta')->addDays(3)->setTime(23, 59);
        }

        $saran = $this->orchestrator->suggestForTask(
            userId: $request->user()->id,
            title: $judul,
            courseName: $matkul,
            deadline: $deadline,
            description: $request->input('deskripsi'),
            simulateFailure: $gagal,
        );

        $tugas = (object) [
            'id' => null,
            'judul' => $judul,
            'matkul' => $matkul,
            'deadline' => $deadline,
            'status' => 'Belum Dikerjakan',
            'prioritas' => 'Medium',
            'deskripsi' => (string) $request->input('deskripsi', ''),
            'tag' => $request->hasAny(['judul']) ? [] : ['praktikum'],
        ];

        return view('pengguna.tugas-form', [
            'mode' => 'tinjau',
            'tugas' => $tugas,
            'saran' => $saran,
            'gagal' => $gagal,
            'semuaTugas' => $request->user()->tasks()->with('tags')->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAiInput(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:100'],
            'matkul' => ['required', 'string', 'max:100'],
            'deadline' => ['required', 'date'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'judul.required' => 'Isi judul, mata kuliah, dan deadline lebih dulu.',
            'matkul.required' => 'Isi judul, mata kuliah, dan deadline lebih dulu.',
            'deadline.required' => 'Isi judul, mata kuliah, dan deadline lebih dulu.',
            'deadline.date' => 'Format deadline tidak valid.',
            'judul.max' => 'Judul maksimal 100 karakter. Persingkat judul.',
            'matkul.max' => 'Mata kuliah maksimal 100 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
        ]);
    }
}
