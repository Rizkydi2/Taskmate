@extends('layouts.app')

@section('title', ['tambah' => 'Tambah Tugas', 'ubah' => 'Ubah Tugas', 'tinjau' => 'Tinjau Saran AI'][$mode] . ' – TaskMate')

@section('content')
    @php
        $tinjau = $mode === 'tinjau';
        $ubah = $mode === 'ubah';
        $tagAwal = old('tag', $tugas->tag ?? []);
        $deadlineAwal = old('deadline', optional($tugas->deadline ?? null)->format('Y-m-d\TH:i'));
        $prioritasAwal = old('prioritas', $tugas->prioritas ?? 'Medium');
        $statusAwal = old('status', $tugas->status ?? 'Belum Dikerjakan');
    @endphp

    <div class="mx-auto max-w-6xl px-4 py-8"
         x-data="formTugas({
             tags: @js($tagAwal),
             prioritas: @js($prioritasAwal),
             deadline: @js($deadlineAwal),
             saran: @js($saran),
             urlSaran: @js(route('tugas.tinjau')),
         })">

        <h1 class="font-head text-3xl font-bold">{{ $ubah ? 'Ubah' : 'Tambah' }} Tugas{{ $tinjau ? ': Tinjau Saran AI' : '' }}</h1>

        <div class="mt-5 grid gap-5 {{ $saran ? 'lg:grid-cols-2' : 'mx-auto max-w-2xl' }}"
             :class="{ 'lg:grid-cols-2': saranBuka, 'mx-auto max-w-2xl': !saranBuka }">

            {{-- ============ KOLOM KIRI: FORM ============ --}}
            <form method="POST" action="{{ $ubah ? route('tugas.perbarui', $tugas->id) : route('tugas.simpan') }}"
                  class="card space-y-4" novalidate>
                @csrf
                @if ($ubah) @method('PUT') @endif

                <h2 class="font-bold">{{ $ubah ? 'Ubah Tugas' : 'Tambah Tugas' }}</h2>

                <div>
                    <label class="lb">Judul (wajib, maksimal 100 karakter)</label>
                    <input name="judul" x-ref="judul" class="inp @error('judul') !border-warn @enderror"
                           placeholder="Judul tugas" value="{{ old('judul', $tugas->judul ?? '') }}">
                    @error('judul') <p class="er">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="lb">Mata kuliah (wajib, maksimal 100 karakter)</label>
                        <input name="matkul" x-ref="matkul" class="inp @error('matkul') !border-warn @enderror"
                               placeholder="Nama mata kuliah" value="{{ old('matkul', $tugas->matkul ?? '') }}">
                        @error('matkul') <p class="er">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="lb">Deadline, WIB (wajib)</label>
                        <input type="datetime-local" name="deadline" x-model="deadline"
                               class="inp @error('deadline') !border-warn @enderror">
                        @error('deadline') <p class="er">{{ $message }}</p> @enderror
                    </div>
                </div>

                <p class="hidden rounded-lg border border-dashed border-ln p-2 text-xs text-mu"
                   :class="{ 'hidden': !(deadline && new Date(deadline) < new Date()) }">
                    Peringatan (tidak menghalangi simpan): deadline yang diisi sudah lewat.
                </p>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="lb">Status</label>
                        <select name="status" class="inp">
                            @foreach (['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'] as $s)
                                <option value="{{ $s }}" @selected($statusAwal === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="er">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="lb">Prioritas</label>
                        <select name="prioritas" class="inp" x-model="prioritas">
                            @foreach (['High', 'Medium', 'Low'] as $p)
                                <option value="{{ $p }}">{{ $p }}</option>
                            @endforeach
                        </select>
                        @error('prioritas') <p class="er">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <button type="button" class="btn" @click="mintaSaran()">Rekomendasi Prioritas AI</button>
                    @error('ai') <p class="er">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="lb">Deskripsi (opsional, maksimal 500 karakter)</label>
                    <textarea name="deskripsi" rows="3" class="inp @error('deskripsi') !border-warn @enderror"
                              placeholder="Catatan singkat tentang tugas">{{ old('deskripsi', $tugas->deskripsi ?? '') }}</textarea>
                    @error('deskripsi') <p class="er">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-mu">Cukup ringkasan. Isi lengkap tugas atau soal tidak perlu dan tidak dikirim ke AI.</p>
                </div>

                <div>
                    <label class="lb">Tag (maksimal 5 tag, maksimal 30 karakter per tag)</label>
                    <div class="inp flex flex-wrap items-center gap-1.5">
                        <template x-for="(t, i) in tags" :key="t">
                            <span class="chip"><span x-text="t"></span>
                                <button type="button" class="ml-1" @click="tags.splice(i, 1)">×</button>
                            </span>
                        </template>
                        <input class="min-w-[8rem] flex-1 bg-transparent outline-none" placeholder="Ketik tag lalu Enter"
                               x-model="tagBaru" @keydown.enter.prevent="tambahTag()">
                    </div>

                    <template x-for="t in tags" :key="'h-' + t">
                        <input type="hidden" name="tag[]" :value="t">
                    </template>

                    <p class="er" x-show="galatTag" x-text="galatTag" x-cloak></p>
                    @error('tag') <p class="er">{{ $message }}</p> @enderror
                    @error('tag.*') <p class="er">{{ $message }}</p> @enderror

                    <div class="mt-2 flex items-center gap-3">
                        <button type="button" class="btn !py-1 text-xs" @click="mintaSaran()">Saran Tag AI</button>
                        <span class="text-xs text-mu"><span x-text="tags.length"></span> dari 5 tag terpakai</span>
                    </div>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="btn bp">{{ $tinjau ? 'Simpan Tugas' : 'Simpan' }}</button>
                    <a href="{{ route('tugas.index') }}" class="btn">Batal</a>
                </div>
                <p class="text-xs text-mu">Saran AI hanya mengisi form dan baru tersimpan setelah Simpan ditekan.</p>
            </form>

            {{-- ============ KOLOM KANAN: TINJAU SARAN AI ============ --}}
            @if ($saran)
                <div class="card space-y-4 !border-2 !border-br" x-show="saranBuka" x-cloak>
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold">Tinjau saran</h2>
                        <span class="text-xs text-mu">Sumber:
                            @if ($saran['ai'])
                                <span class="chip !bg-br !text-on !border-br">AI</span>
                            @else
                                <span class="chip">Fallback</span>
                            @endif
                        </span>
                    </div>

                    <div>
                        <label class="lb flex items-center gap-2">
                            <input type="checkbox" x-model="saran.ct"> Saran tag (1 sampai 5 tag, maksimal 30 karakter per tag)
                        </label>
                        <div class="inp flex flex-wrap gap-1.5">
                            <template x-for="(t, i) in saran.g" :key="t">
                                <span class="chip"><span x-text="t"></span>
                                    <button type="button" class="ml-1" @click="saran.g.splice(i, 1)">×</button>
                                </span>
                            </template>
                            <span class="text-xs text-mu" x-show="!saran.g.length">Semua saran dihapus</span>
                        </div>
                        <input class="inp mt-2" x-show="edit" x-cloak placeholder="Tambah tag lalu Enter"
                               x-model="tagSaranBaru" @keydown.enter.prevent="tambahTagSaran()">
                        <p class="mt-1 text-xs text-mu">Hapus chip untuk mengedit saran. Total dengan tag manual tidak boleh lebih dari 5.</p>
                    </div>

                    <div>
                        <label class="lb flex items-center gap-2">
                            <input type="checkbox" x-model="saran.cp"> Saran prioritas
                        </label>
                        <select class="inp" x-model="saran.p">
                            @foreach (['High', 'Medium', 'Low'] as $p)
                                <option value="{{ $p }}">{{ $p }}</option>
                            @endforeach
                        </select>
                        <label class="lb mt-3">Alasan (maksimal 200 karakter)</label>
                        <div class="inp !bg-soft">{{ $saran['r'] }}</div>
                    </div>

                    <div class="flex gap-2">
                        <button type="button" class="btn bp" @click="terima()">Terima</button>
                        <button type="button" class="btn" @click="edit = true">Edit</button>
                        <button type="button" class="btn" @click="saranBuka = false">Tolak</button>
                    </div>

                    <p class="rounded-lg border border-dashed border-ln p-3 text-xs text-mu">
                        Terima memindahkan saran ke form. Tolak membuang saran tanpa mengubah tag dan prioritas. Boleh menerima sebagian saja. Belum ada yang tersimpan ke basis data pada tahap ini.
                    </p>

                    <label class="flex items-center gap-2 text-xs text-mu">
                        <input type="checkbox" @checked($gagal)
                               data-href="{{ route('tugas.tinjau', array_merge(request()->only('judul', 'matkul', 'deadline'), ['gagal' => $gagal ? 0 : 1])) }}"
                               onchange="window.location = this.dataset.href">
                        Simulasikan AI gagal (Fallback: tag dari nama mata kuliah, prioritas dari sisa waktu)
                    </label>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('formTugas', (init) => ({
            tags: init.tags || [],
            prioritas: init.prioritas,
            deadline: init.deadline || '',
            saran: init.saran,
            urlSaran: init.urlSaran,
            saranBuka: !!init.saran,
            edit: false,
            tagBaru: '',
            tagSaranBaru: '',
            galatTag: '',

            tambahTag() {
                const v = this.tagBaru.trim();
                this.galatTag = '';
                if (!v) return;
                if (v.length > 30) { this.galatTag = 'Tag maksimal 30 karakter. Persingkat tag.'; return; }
                if (this.tags.length >= 5) { this.galatTag = 'Tag maksimal 5 buah. Hapus satu tag terlebih dulu.'; return; }
                if (!this.tags.includes(v)) this.tags.push(v);
                this.tagBaru = '';
            },

            tambahTagSaran() {
                const v = this.tagSaranBaru.trim().slice(0, 30);
                if (v && !this.saran.g.includes(v) && this.saran.g.length < 5) this.saran.g.push(v);
                this.tagSaranBaru = '';
            },

            terima() {
                if (this.saran.cp) this.prioritas = this.saran.p;
                if (this.saran.ct) {
                    this.saran.g.forEach(x => {
                        if (this.tags.length < 5 && !this.tags.includes(x)) this.tags.push(x);
                    });
                }
                this.saranBuka = false;
            },

            mintaSaran() {
                const q = new URLSearchParams({
                    judul: this.$refs.judul.value,
                    matkul: this.$refs.matkul.value,
                    deadline: this.deadline || '',
                });
                window.location.href = this.urlSaran + '?' + q.toString();
            },
        }));
    });
</script>
@endpush