<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TaskmateController extends Controller
{
    private const STATUS = ['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'];
    private const PRIORITAS = ['High', 'Medium', 'Low'];

    /* ------------------------------------------------------------------
     |  Halaman publik
     * ----------------------------------------------------------------*/
    public function beranda()
{
    // Data ringkas untuk mockup dashboard di beranda (sama seperti halaman dashboard)
    $now = now('Asia/Jakarta');
    $semua = $this->semuaTugas();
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
        'perStatus' => collect(self::STATUS)->mapWithKeys(
            fn ($st) => [$st => $semua->where('status', $st)->count()]
        ),
    ]);
}

    public function masuk()
    {
        return view('masuk');
    }

    public function masukProses(Request $r)
    {
        $r->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Email atau password tidak valid.',
        ]);

        // DEMO: email yang mengandung "admin" masuk sebagai Admin
        $admin = (bool) preg_match('/admin/i', $r->email);
        session(['role' => $admin ? 'admin' : 'user']);

        return redirect()->route($admin ? 'admin.log' : 'dashboard');
    }

    public function daftar()
    {
        return view('daftar');
    }

    public function daftarProses(Request $r)
    {
        $r->validate([
            'nama' => ['required'],
            'email' => ['required', 'email', 'not_in:mahasiswa@taskmate.id'],
            'password' => ['required', 'min:8'],
            'password_confirmation' => ['nullable', 'same:password'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Format email tidak valid.',
            'email.email' => 'Format email tidak valid.',
            'email.not_in' => 'Email sudah terdaftar.',
            'password.required' => 'Password minimal 8 karakter.',
            'password.min' => 'Password minimal 8 karakter.',
            'password_confirmation.same' => 'Konfirmasi password tidak sama.',
        ]);

        return redirect()->route('masuk')->with('status', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function keluar()
    {
        session()->forget('role');

        return redirect()->route('masuk');
    }

    /* ------------------------------------------------------------------
     |  Halaman pengguna
     * ----------------------------------------------------------------*/
    public function dashboard()
    {
        $now = now('Asia/Jakarta');
        $semua = $this->semuaTugas();
        $aktif = $semua->where('status', '!=', 'Selesai');
        $mingguIni = $aktif
            ->filter(fn ($t) => $t->deadline->between($now, $now->copy()->addDays(7)))
            ->sortBy('deadline')
            ->values();

        $statistik = [
            ['label' => 'Total tugas', 'angka' => $semua->count(), 'kelas' => ''],
            ['label' => 'Belum selesai', 'angka' => $aktif->count(), 'kelas' => ''],
            ['label' => 'Selesai', 'angka' => $semua->count() - $aktif->count(), 'kelas' => ''],
            ['label' => 'Jatuh tempo 7 hari', 'angka' => $mingguIni->count(), 'kelas' => ''],
            ['label' => 'Terlambat', 'angka' => $semua->where('terlambat', true)->count(), 'kelas' => 'text-warn'],
        ];

        return $this->tampil('pengguna.dashboard', [
            'semua' => $semua,
            'statistik' => $statistik,
            'perPrioritas' => $semua->countBy('prioritas'),
            'perMatkul' => $aktif->countBy('matkul'),
            'mingguIni' => $mingguIni,
        ]);
    }

    public function tugasIndex(Request $r)
    {
        $semua = $this->semuaTugas();
        $dari = $r->input('dari');
        $sampai = $r->input('sampai');
        $galat = null;

        if ($dari && $sampai && $sampai < $dari) {
            $galat = 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
            $dari = $sampai = null;
        }

        $kunci = [
            'd' => fn ($t) => $t->deadline->getTimestamp(),
            's' => fn ($t) => array_search($t->status, self::STATUS),
            'c' => fn ($t) => $t->matkul,
            'p' => fn ($t) => ['High' => 3, 'Medium' => 2, 'Low' => 1][$t->prioritas],
        ][$r->input('urut', 'd')] ?? fn ($t) => $t->deadline->getTimestamp();

        $hasil = $semua
            ->when($dari, fn ($c) => $c->filter(fn ($t) => $t->deadline->toDateString() >= $dari))
            ->when($sampai, fn ($c) => $c->filter(fn ($t) => $t->deadline->toDateString() <= $sampai))
            ->when($r->filled('status'), fn ($c) => $c->where('status', $r->input('status')))
            ->when($r->filled('matkul'), fn ($c) => $c->where('matkul', $r->input('matkul')))
            ->when($r->filled('prioritas'), fn ($c) => $c->where('prioritas', $r->input('prioritas')))
            ->sortBy($kunci, SORT_REGULAR, $r->input('arah', 'n') === 'd')
            ->values();

        return $this->tampil('pengguna.daftar-tugas', [
            'tugas' => $hasil,
            'totalSemua' => $semua->count(),
            'daftarStatus' => self::STATUS,
            'daftarPrioritas' => self::PRIORITAS,
            'daftarMatkul' => $semua->pluck('matkul')->unique()->values(),
            'galatFilter' => $galat,
        ]);
    }

    public function tugasTambah()
    {
        return $this->tampil('pengguna.tugas-form', [
            'mode' => 'tambah',
            'tugas' => null,
            'saran' => null,
            'gagal' => false,
        ]);
    }

    public function tugasTinjau(Request $r)
    {
        $gagal = $r->boolean('gagal');

        if ($r->hasAny(['judul', 'matkul', 'deadline'])) {
            if (! $r->filled('judul') || ! $r->filled('matkul') || ! $r->filled('deadline')) {
                return redirect()->route('tugas.tambah')
                    ->withInput($r->only('judul', 'matkul', 'deadline'))
                    ->withErrors(['ai' => 'Isi judul, mata kuliah, dan deadline lebih dulu.']);
            }
            $judul = $r->input('judul');
            $matkul = $r->input('matkul');
            $deadline = Carbon::parse($r->input('deadline'), 'Asia/Jakarta');
        } else {
            // Contoh data bila halaman dibuka langsung
            $judul = 'Laporan Praktikum Normalisasi';
            $matkul = 'Basis Data';
            $deadline = now('Asia/Jakarta')->addDays(3)->setTime(23, 59);
        }

        $tugas = (object) [
            'id' => null, 'judul' => $judul, 'matkul' => $matkul, 'deadline' => $deadline,
            'status' => 'Belum Dikerjakan', 'prioritas' => 'Medium', 'deskripsi' => '',
            'tag' => $r->hasAny(['judul']) ? [] : ['praktikum'],
        ];

        return $this->tampil('pengguna.tugas-form', [
            'mode' => 'tinjau',
            'tugas' => $tugas,
            'saran' => $this->buatSaran($judul, $matkul, $deadline, $gagal),
            'gagal' => $gagal,
        ]);
    }

    public function tugasSimpan(Request $r)
    {
        $this->validasiTugas($r);

        // TODO: simpan ke database (Eloquent) saat backend dibuat
        return redirect()->route('tugas.index')->with('status', 'Tugas disimpan (demo, belum ke database).');
    }

    public function tugasDetail($id)
    {
        return $this->tampil('pengguna.detail-tugas', ['t' => $this->cariTugas($id)]);
    }

    public function tugasUbah($id)
    {
        return $this->tampil('pengguna.tugas-form', [
            'mode' => 'ubah',
            'tugas' => $this->cariTugas($id),
            'saran' => null,
            'gagal' => false,
        ]);
    }

    public function tugasPerbarui(Request $r, $id)
    {
        $this->cariTugas($id);
        $this->validasiTugas($r);

        return redirect()->route('tugas.detail', $id)->with('status', 'Tugas diperbarui (demo, belum ke database).');
    }

    public function tugasToggle($id)
    {
        $t = $this->cariTugas($id);
        $pesan = $t->status === 'Selesai' ? 'Status dikembalikan' : 'Tugas ditandai selesai';

        return back()->with('status', $pesan.' (demo, belum ke database).');
    }

    public function tugasHapus($id)
    {
        $this->cariTugas($id);

        return redirect()->route('tugas.index')->with('status', 'Tugas dihapus (demo, belum ke database).');
    }

    /* ------------------------------------------------------------------
     |  Halaman admin
     * ----------------------------------------------------------------*/
    public function logAi(Request $r)
    {
        abort_unless(session('role') === 'admin', 403, 'Halaman Log AI hanya untuk Admin.');

        $dari = $r->input('dari');
        $sampai = $r->input('sampai');
        $galat = null;

        if ($dari && $sampai && $sampai < $dari) {
            $galat = 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
            $dari = $sampai = null;
        }

        $log = $this->semuaLog()
            ->when($dari, fn ($c) => $c->filter(fn ($l) => $l->waktu->toDateString() >= $dari))
            ->when($sampai, fn ($c) => $c->filter(fn ($l) => $l->waktu->toDateString() <= $sampai))
            ->when($r->filled('fitur'), fn ($c) => $c->where('fitur', $r->input('fitur')))
            ->when($r->filled('status'), fn ($c) => $c->where('status', $r->input('status')))
            ->sortByDesc('waktu')
            ->values();

        return $this->tampil('admin.log-ai', ['log' => $log, 'galatFilter' => $galat]);
    }

    /* ------------------------------------------------------------------
     |  Helper & data contoh (ganti dengan Eloquent saat backend siap)
     * ----------------------------------------------------------------*/
    private function tampil(string $view, array $data = [])
    {
        // $semuaTugas dipakai sidebar untuk menghitung jumlah per status / mata kuliah
        return view($view, $data + ['semuaTugas' => $this->semuaTugas()]);
    }

    private function cariTugas($id)
    {
        return $this->semuaTugas()->firstWhere('id', (int) $id)
            ?? abort(404, 'Tugas tidak ditemukan atau bukan milik Anda.');
    }

    private function validasiTugas(Request $r): array
    {
        return $r->validate([
            'judul' => ['required', 'max:100'],
            'matkul' => ['required', 'max:100'],
            'deadline' => ['required', 'date'],
            'status' => ['required', Rule::in(self::STATUS)],
            'prioritas' => ['required', Rule::in(self::PRIORITAS)],
            'deskripsi' => ['nullable', 'max:500'],
            'tag' => ['nullable', 'array', 'max:5'],
            'tag.*' => ['string', 'max:30'],
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul maksimal 100 karakter. Persingkat judul.',
            'matkul.required' => 'Mata kuliah wajib diisi.',
            'matkul.max' => 'Mata kuliah maksimal 100 karakter.',
            'deadline.required' => 'Deadline wajib diisi.',
            'deadline.date' => 'Format deadline tidak valid.',
            'status.in' => 'Status tidak valid.',
            'prioritas.in' => 'Prioritas tidak valid.',
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'tag.max' => 'Tag maksimal 5 buah. Hapus satu tag terlebih dulu.',
            'tag.*.max' => 'Tag maksimal 30 karakter. Persingkat tag.',
        ]);
    }

    private function buatSaran(string $judul, string $matkul, Carbon $deadline, bool $gagal): array
    {
        $sisaHari = ($deadline->getTimestamp() - now()->getTimestamp()) / 86400;
        $prioritas = $sisaHari <= 2 ? 'High' : ($sisaHari <= 7 ? 'Medium' : 'Low');

        $tag = [Str::slug($matkul ?: 'umum')];
        if (! $gagal) {
            foreach (['laporan', 'kuis', 'praktikum', 'presentasi', 'analisis', 'proyek'] as $kata) {
                if (Str::contains(Str::lower($judul), $kata)) {
                    array_unshift($tag, $kata);
                }
            }
        }
        $tag = array_slice(array_values(array_unique($tag)), 0, 5);

        $alasan = $gagal
            ? 'Dihitung dari sisa waktu: 2 hari atau kurang atau terlambat High, 3 sampai 7 hari Medium, lebih dari 7 hari Low.'
            : ($sisaHari <= 0 ? 'Deadline sudah lewat' : 'Deadline tinggal '.ceil($sisaHari).' hari')
              .', jadi tugas ini sebaiknya dikerjakan '
              .['High' => 'lebih dulu.', 'Medium' => 'minggu ini.', 'Low' => 'setelah tugas mendesak.'][$prioritas];

        return ['ai' => ! $gagal, 'g' => $tag, 'p' => $prioritas, 'ct' => true, 'cp' => true, 'r' => $alasan];
    }

    private function semuaTugas(): Collection
    {
        $now = now('Asia/Jakarta');
        $d = fn (int $hari, int $jam = 23, int $menit = 59) => $now->copy()->addDays($hari)->setTime($jam, $menit);

        return collect([
            ['id' => 1, 'judul' => 'Laporan Praktikum Normalisasi', 'matkul' => 'Basis Data', 'deadline' => $d(-3), 'status' => 'Sedang Dikerjakan', 'prioritas' => 'High', 'tag' => ['laporan', 'praktikum'], 'deskripsi' => 'Normalisasi 1NF sampai 3NF untuk studi kasus toko buku.', 'selesai' => null],
            ['id' => 2, 'judul' => 'Kuis 2 Bab Routing', 'matkul' => 'Jaringan Komputer', 'deadline' => $d(2, 9, 0), 'status' => 'Belum Dikerjakan', 'prioritas' => 'Medium', 'tag' => ['kuis', 'routing'], 'deskripsi' => '', 'selesai' => null],
            ['id' => 3, 'judul' => 'Presentasi Kelompok Agile', 'matkul' => 'Software Management', 'deadline' => $d(5, 13, 0), 'status' => 'Belum Dikerjakan', 'prioritas' => 'Medium', 'tag' => ['presentasi'], 'deskripsi' => 'Bahas Scrum dan perbedaannya dengan Waterfall.', 'selesai' => null],
            ['id' => 4, 'judul' => 'Analisis FFT dan DCT', 'matkul' => 'Image Processing', 'deadline' => $d(6), 'status' => 'Sedang Dikerjakan', 'prioritas' => 'High', 'tag' => ['analisis', 'colab'], 'deskripsi' => '', 'selesai' => null],
            ['id' => 5, 'judul' => 'Proyek Sistem Terdistribusi', 'matkul' => 'Sistem Terdistribusi', 'deadline' => $d(14), 'status' => 'Belum Dikerjakan', 'prioritas' => 'Low', 'tag' => [], 'deskripsi' => '', 'selesai' => null],
            ['id' => 6, 'judul' => 'Rangkuman Bab 4', 'matkul' => 'Basis Data', 'deadline' => $d(-5), 'status' => 'Selesai', 'prioritas' => 'Medium', 'tag' => ['rangkuman'], 'deskripsi' => '', 'selesai' => $d(-6, 20, 0)],
        ])->map(function ($t) {
            $t = (object) $t;
            $t->terlambat = $t->status !== 'Selesai' && $t->deadline->isPast();
            $t->kelas_status = match ($t->status) {
                'Selesai' => 't-ok',
                'Sedang Dikerjakan' => 't-or',
                default => '',
            };
            $t->kelas_prioritas = match ($t->prioritas) {
                'High' => 'text-warn',
                'Low' => 'text-ok',
                default => 'text-or',
            };

            return $t;
        });
    }

    private function semuaLog(): Collection
    {
        $now = now('Asia/Jakarta');
        $w = fn (int $hari, int $jam, int $menit) => $now->copy()->addDays($hari)->setTime($jam, $menit);

        return collect([
            ['waktu' => $w(-1, 10, 2), 'pengguna' => 'U-1042', 'fitur' => 'tagging', 'status' => 'sukses', 'latensi' => 812, 'fallback' => false, 'kode' => null],
            ['waktu' => $w(-1, 9, 40), 'pengguna' => 'U-1042', 'fitur' => 'priority', 'status' => 'timeout', 'latensi' => null, 'fallback' => true, 'kode' => 'ERR_TIMEOUT'],
            ['waktu' => $w(-2, 16, 5), 'pengguna' => 'U-2210', 'fitur' => 'summary', 'status' => 'gagal', 'latensi' => null, 'fallback' => true, 'kode' => 'HTTP_503'],
            ['waktu' => $w(-3, 11, 31), 'pengguna' => 'U-2210', 'fitur' => 'tagging', 'status' => 'tidak_valid', 'latensi' => null, 'fallback' => true, 'kode' => 'BAD_JSON'],
        ])->map(fn ($l) => (object) $l);
    }
}