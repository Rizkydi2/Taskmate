<?php

namespace App\Http\Controllers;

use App\Services\Ai\AiOrchestratorService;
use Carbon\Carbon;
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
     * FR-05, FR-06, FR-07, FR-08: Pratinjau saran tag & prioritas (AI / Fallback)
     * tanpa menyimpan ke database sebelum pengguna menekan Simpan.
     */
    public function tinjau(Request $request): View|RedirectResponse
    {
        $gagal = $request->boolean('gagal');

        if ($request->hasAny(['judul', 'matkul', 'deadline'])) {
            if (! $request->filled('judul') || ! $request->filled('matkul') || ! $request->filled('deadline')) {
                return redirect()
                    ->route('tugas.tambah')
                    ->withInput($request->only('judul', 'matkul', 'deadline'))
                    ->withErrors(['ai' => 'Isi judul, mata kuliah, dan deadline lebih dulu.']);
            }

            $judul = trim((string) $request->input('judul'));
            $matkul = trim((string) $request->input('matkul'));

            try {
                $deadline = Carbon::parse((string) $request->input('deadline'), 'Asia/Jakarta');
            } catch (Throwable) {
                return redirect()
                    ->route('tugas.tambah')
                    ->withInput($request->only('judul', 'matkul', 'deadline'))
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
}
