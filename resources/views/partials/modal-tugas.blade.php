{{--
    Popup Tambah / Ubah Tugas + panel Tinjau Saran AI.
    Tambah :  window.dispatchEvent(new CustomEvent('tugas-tambah'))
    Ubah   :  window.dispatchEvent(new CustomEvent('tugas-ubah', { detail: dataTugas }))
    Dibuka otomatis jika URL memuat ?tambah=1 atau ada galat validasi dari form ini.
--}}
@php
    $formLama = old('_form');
    $pakai = in_array($formLama, ['tambah', 'ubah'], true);   // pakai input lama hanya jika berasal dari popup ini
    $val = fn ($k, $d = '') => $pakai ? old($k, $d) : $d;
    $galat = fn ($k) => $pakai ? $errors->first($k) : '';
    $bukaAwal = request()->boolean('tambah') || ($pakai && $errors->any());
    $matkulAda = collect($semuaTugas ?? [])->pluck('matkul')->map(fn ($m) => trim($m))->unique()->sort()->values();
@endphp

<link rel="stylesheet" href="{{ asset('css/modal-tugas.css') }}">

<div x-data="modalTugas({
        open: @js($bukaAwal),
        mode: @js($pakai ? $formLama : 'tambah'),
        id: @js($pakai ? old('_id') : null),
        judul: @js($val('judul')),
        matkul: @js($val('matkul')),
        deadline: @js($val('deadline')),
        status: @js($val('status', 'Belum Dikerjakan')),
        prioritas: @js($val('prioritas', 'Medium')),
        deskripsi: @js($val('deskripsi')),
        tags: @js($pakai ? array_values((array) old('tag', [])) : []),
        matkulAda: @js($matkulAda),
        urlDasar: @js(url('/pengguna/tugas')),
        urlSaran: @js(route('tugas.saran')),
        galatAi: @js($galat('ai')),
     })"
     @tugas-tambah.window="buka()"
     @tugas-ubah.window="buka($event.detail)"
     @keydown.escape.window="esc()">

    <div class="tm-overlay" x-show="open" x-cloak
         x-transition:enter="tm-o-run" x-transition:enter-start="tm-o-from" x-transition:enter-end="tm-o-to"
         x-transition:leave="tm-o-run" x-transition:leave-start="tm-o-to" x-transition:leave-end="tm-o-from">

        <div class="tm-stage" role="dialog" aria-modal="true" aria-labelledby="tmJudul"
             x-show="open"
             x-transition:enter="tm-s-run" x-transition:enter-start="tm-s-from" x-transition:enter-end="tm-s-to"
             x-transition:leave="tm-s-run" x-transition:leave-start="tm-s-to" x-transition:leave-end="tm-s-from">

            {{-- ============ POPUP: FORM TAMBAH / UBAH TUGAS ============ --}}
            <div class="tm-card">
                <button type="button" class="tm-close" @click="tutup()" aria-label="Tutup"><i class="ti ti-x"></i></button>

                <div class="tm-icon"><i class="ti" :class="mode === 'ubah' ? 'ti-edit' : 'ti-checklist'"></i></div>
                <h2 class="tm-title" id="tmJudul" x-text="mode === 'ubah' ? 'Ubah Tugas' : 'Tambah Tugas'"></h2>
                <p class="tm-sub" x-text="mode === 'ubah'
                    ? 'Perbarui detail tugas kuliahmu. Perubahan baru berlaku setelah kamu menekan Simpan Perubahan.'
                    : 'Catat tugas kuliahmu dengan lengkap agar deadline selalu terpantau dan tidak ada yang terlewat.'"></p>
                <div class="tm-sep"></div>

                <form method="POST" :action="aksi" class="tm-form" novalidate>
                    @csrf
                    <input type="hidden" name="_form" :value="mode">
                    <input type="hidden" name="_id" :value="id">
                    <input type="hidden" name="_method" value="PUT" :disabled="mode !== 'ubah'">

                    <div>
                        <label class="tm-lb" for="tmJudulInp">Judul <small>(wajib, maksimal 100 karakter)</small></label>
                        <input id="tmJudulInp" name="judul" x-ref="judul" class="tm-inp {{ $galat('judul') ? 'tm-err' : '' }}"
                               placeholder="Judul tugas" x-model="judul">
                        @if ($galat('judul')) <p class="tm-er">{{ $galat('judul') }}</p> @endif
                    </div>

                    <div class="tm-grid">
                        <div>
                            <label class="tm-lb" for="tmMatkul">Mata kuliah <small>(wajib)</small></label>
                            <div class="tm-combo" @click.outside="cbBuka = false">
                                <input id="tmMatkul" name="matkul" x-ref="matkul" x-model="matkul" autocomplete="off"
                                       class="tm-inp {{ $galat('matkul') ? 'tm-err' : '' }}" style="padding-right:40px"
                                       placeholder="Pilih atau ketik baru" role="combobox" :aria-expanded="cbBuka"
                                       @focus="cbBuka = true" @input="cbBuka = true; cbIdx = -1"
                                       @keydown.arrow-down.prevent="cbGeser(1)" @keydown.arrow-up.prevent="cbGeser(-1)"
                                       @keydown.enter="if (cbBuka && cbIdx >= 0) { $event.preventDefault(); pilih(cocok[cbIdx]) }"
                                       @keydown.escape.stop="cbBuka ? (cbBuka = false) : esc()">
                                <button type="button" class="tm-combo-btn" tabindex="-1" aria-label="Tampilkan daftar mata kuliah"
                                        @mousedown.prevent @click="cbToggle()">
                                    <i class="ti ti-chevron-down" :style="cbBuka ? 'transform: rotate(180deg)' : ''"></i>
                                </button>

                                <ul class="tm-combo-list" x-show="cbBuka" x-cloak role="listbox"
                                    x-transition:enter="tm-o-run" x-transition:enter-start="tm-o-from" x-transition:enter-end="tm-o-to">
                                    <template x-for="(m, i) in cocok" :key="m">
                                        <li>
                                            <button type="button" class="tm-combo-opt" role="option"
                                                    :class="{ 'is-on': i === cbIdx, 'is-sel': m === matkul.trim() }"
                                                    @mousedown.prevent="pilih(m)">
                                                <i class="ti ti-book-2"></i><span x-text="m"></span>
                                            </button>
                                        </li>
                                    </template>
                                    <li class="tm-combo-empty" x-show="!cocok.length && matkul.trim()">
                                        Mata kuliah baru: <b x-text="matkul.trim()"></b> akan ditambahkan.
                                    </li>
                                    <li class="tm-combo-empty" x-show="!cocok.length && !matkul.trim()">Belum ada mata kuliah. Ketik untuk membuat yang baru.</li>
                                </ul>
                            </div>
                            @if ($galat('matkul')) <p class="tm-er">{{ $galat('matkul') }}</p> @endif
                        </div>
                        <div>
                            <label class="tm-lb" for="tmDeadline">Deadline, WIB <small>(wajib)</small></label>
                            <input id="tmDeadline" type="datetime-local" name="deadline" x-model="deadline"
                                   class="tm-inp {{ $galat('deadline') ? 'tm-err' : '' }}">
                            @if ($galat('deadline')) <p class="tm-er">{{ $galat('deadline') }}</p> @endif
                        </div>
                    </div>

                    <p class="tm-warn" x-show="deadline && new Date(deadline) < new Date()" x-cloak>
                        Peringatan (tidak menghalangi simpan): deadline yang diisi sudah lewat.
                    </p>

                    <div class="tm-grid">
                        <div>
                            <label class="tm-lb" for="tmStatus">Status</label>
                            <div class="tm-sel">
                                <select id="tmStatus" name="status" class="tm-inp" x-model="status">
                                    @foreach (['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'] as $st)
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endforeach
                                </select>
                                <i class="ti ti-chevron-down"></i>
                            </div>
                        </div>
                        <div>
                            <label class="tm-lb" for="tmPrioritas">Prioritas</label>
                            <div class="tm-sel">
                                <select id="tmPrioritas" name="prioritas" class="tm-inp" x-model="prioritas">
                                    @foreach (['High', 'Medium', 'Low'] as $p)
                                        <option value="{{ $p }}">{{ $p }}</option>
                                    @endforeach
                                </select>
                                <i class="ti ti-chevron-down"></i>
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="button" class="tm-btn tm-btn--ai" @click="mintaSaran()" :disabled="memuat">
                            <i class="ti ti-sparkles"></i> Rekomendasi Prioritas AI
                        </button>
                        <p class="tm-er" x-show="galatAi" x-text="galatAi" x-cloak></p>
                    </div>

                    <div>
                        <label class="tm-lb" for="tmDesk">Deskripsi <small>(opsional, maksimal 500 karakter)</small></label>
                        <textarea id="tmDesk" name="deskripsi" rows="3" class="tm-inp {{ $galat('deskripsi') ? 'tm-err' : '' }}"
                                  placeholder="Catatan singkat tentang tugas" x-model="deskripsi"></textarea>
                        @if ($galat('deskripsi')) <p class="tm-er">{{ $galat('deskripsi') }}</p> @endif
                        <p class="tm-note" style="margin-top:5px">Cukup ringkasan. Isi lengkap tugas atau soal tidak perlu dan tidak dikirim ke AI.</p>
                    </div>

                    <div>
                        <label class="tm-lb">Tag <small>(maksimal 5 tag, maksimal 30 karakter per tag)</small></label>
                        <div class="tm-inp tm-tags">
                            <template x-for="(t, i) in tags" :key="t">
                                <span class="tm-chip"><span x-text="t"></span>
                                    <button type="button" @click="tags.splice(i, 1)" aria-label="Hapus tag">×</button>
                                </span>
                            </template>
                            <input placeholder="Ketik tag lalu Enter" x-model="tagBaru" @keydown.enter.prevent="tambahTag()">
                        </div>

                        <template x-for="t in tags" :key="'h-' + t">
                            <input type="hidden" name="tag[]" :value="t">
                        </template>

                        <p class="tm-er" x-show="galatTag" x-text="galatTag" x-cloak></p>
                        @if ($galat('tag')) <p class="tm-er">{{ $galat('tag') }}</p> @endif
                        @if ($galat('tag.*')) <p class="tm-er">{{ $galat('tag.*') }}</p> @endif

                        <div style="display:flex;align-items:center;gap:12px;margin-top:8px">
                            <button type="button" class="tm-btn tm-btn--sm tm-btn--ai" @click="mintaSaran()" :disabled="memuat">
                                <i class="ti ti-sparkles"></i> Saran Tag AI
                            </button>
                            <span class="tm-note"><span x-text="tags.length"></span> dari 5 tag terpakai</span>
                        </div>
                    </div>

                    <div class="tm-actions">
                        <button type="button" class="tm-btn" @click="tutup()">Batal</button>
                        <button type="submit" class="tm-primary" x-text="mode === 'ubah' ? 'Simpan Perubahan' : 'Simpan'"></button>
                    </div>
                    <p class="tm-note" style="text-align:center">Saran AI hanya mengisi form dan baru tersimpan setelah Simpan ditekan.</p>
                </form>
            </div>

            {{-- ============ PANEL: TINJAU SARAN AI (muncul di sebelah popup) ============ --}}
            <div class="tm-side" :class="{ 'is-open': panel }" x-ref="panel" :aria-hidden="!panel">
                <div>
                    <aside class="tm-card tm-card--side">
                        <div class="tm-side-head">
                            <span class="tm-side-badge"><i class="ti ti-sparkles"></i></span>
                            <h3>Tinjau saran</h3>
                            <span class="tm-src" :class="{ 'tm-src--ai': saran.ai }" x-text="saran.ai ? 'AI' : 'Fallback'"></span>
                        </div>

                        <div class="tm-loading" x-show="memuat" x-cloak>
                            <span class="tm-spin"></span> Meminta saran AI…
                        </div>

                        <div class="tm-side-box" x-show="!memuat">
                            <div>
                                <label class="tm-cb"><input type="checkbox" x-model="saran.ct"> Saran tag (1 sampai 5 tag, maksimal 30 karakter per tag)</label>
                                <div class="tm-box">
                                    <template x-for="(t, i) in saran.g" :key="t">
                                        <span class="tm-chip"><span x-text="t"></span>
                                            <button type="button" @click="saran.g.splice(i, 1)" aria-label="Hapus saran tag">×</button>
                                        </span>
                                    </template>
                                    <span class="tm-note" x-show="!saran.g.length">Semua saran dihapus</span>
                                </div>
                                <input class="tm-inp" style="margin-top:8px" x-show="edit" x-cloak placeholder="Tambah tag lalu Enter"
                                       x-model="tagSaranBaru" @keydown.enter.prevent="tambahTagSaran()">
                                <p class="tm-note" style="margin-top:5px">Hapus chip untuk mengedit saran. Total dengan tag manual tidak boleh lebih dari 5.</p>
                            </div>

                            <div>
                                <label class="tm-cb"><input type="checkbox" x-model="saran.cp"> Saran prioritas</label>
                                <div class="tm-sel">
                                    <select class="tm-inp" x-model="saran.p">
                                        @foreach (['High', 'Medium', 'Low'] as $p)
                                            <option value="{{ $p }}">{{ $p }}</option>
                                        @endforeach
                                    </select>
                                    <i class="ti ti-chevron-down"></i>
                                </div>
                                <label class="tm-lb" style="margin-top:12px">Alasan <small>(maksimal 200 karakter)</small></label>
                                <div class="tm-reason" x-text="saran.r"></div>
                            </div>

                            <div class="tm-actions" style="margin-top:0">
                                <button type="button" class="tm-primary" style="min-height:42px" @click="terima()">Terima</button>
                                <button type="button" class="tm-btn" style="min-height:42px" @click="edit = true">Edit</button>
                                <button type="button" class="tm-btn" style="min-height:42px" @click="panel = false">Tolak</button>
                            </div>

                            <p class="tm-warn">Terima memindahkan saran ke form. Tolak membuang saran tanpa mengubah tag dan prioritas. Boleh menerima sebagian saja. Belum ada yang tersimpan ke basis data pada tahap ini.</p>

                            <label class="tm-note" style="display:flex;align-items:flex-start;gap:8px;cursor:pointer">
                                <input type="checkbox" x-model="gagal" @change="mintaSaran()" style="margin-top:2px;accent-color:var(--or)">
                                Simulasikan AI gagal (Fallback: tag dari nama mata kuliah, prioritas dari sisa waktu)
                            </label>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('modalTugas', (cfg) => ({
            open: cfg.open,
            mode: cfg.mode || 'tambah',
            id: cfg.id || null,
            judul: cfg.judul || '',
            matkul: cfg.matkul || '',
            deadline: cfg.deadline || '',
            status: cfg.status || 'Belum Dikerjakan',
            prioritas: cfg.prioritas || 'Medium',
            deskripsi: cfg.deskripsi || '',
            tags: cfg.tags || [],
            matkulAda: cfg.matkulAda || [],
            panel: false,
            memuat: false,
            edit: false,
            gagal: false,
            galatAi: cfg.galatAi || '',
            galatTag: '',
            tagBaru: '',
            tagSaranBaru: '',
            cbBuka: false,
            cbIdx: -1,
            // kerangka awal agar template tidak error sebelum saran datang
            saran: { ai: true, g: [], p: 'Medium', ct: true, cp: true, r: '' },

            init() {
                const kunci = () => { document.documentElement.style.overflow = this.open ? 'hidden' : ''; };
                this.$watch('open', kunci);
                kunci();
            },

            // alamat form: tambah = POST /pengguna/tugas, ubah = PUT /pengguna/tugas/{id}
            get aksi() {
                return this.mode === 'ubah' && this.id ? cfg.urlDasar + '/' + this.id : cfg.urlDasar;
            },

            // daftar mata kuliah yang pernah diinput, disaring sesuai ketikan
            get cocok() {
                const q = this.matkul.trim().toLowerCase();
                if (!q || this.matkulAda.some(m => m.toLowerCase() === q)) return this.matkulAda;
                return this.matkulAda.filter(m => m.toLowerCase().includes(q));
            },

            cbToggle() {
                if (this.cbBuka) { this.cbBuka = false; return; }
                this.cbBuka = true;
                this.$refs.matkul.focus();
            },
            cbGeser(n) {
                this.cbBuka = true;
                const t = this.cocok.length;
                if (!t) return;
                this.cbIdx = (this.cbIdx + n + t) % t;
            },
            pilih(m) {
                this.matkul = m;
                this.cbBuka = false;
                this.cbIdx = -1;
            },

            // d kosong = Tambah Tugas; d berisi data tugas = Ubah Tugas
            buka(d) {
                if (d) this.isi(d);
                else if (this.mode === 'ubah') this.isi(null);
                this.open = true;
                this.$nextTick(() => setTimeout(() => this.$refs.judul && this.$refs.judul.focus(), 350));
            },

            isi(d) {
                this.panel = false; this.edit = false; this.gagal = false;
                this.galatAi = ''; this.galatTag = ''; this.tagBaru = ''; this.cbBuka = false;
                this.mode = d ? 'ubah' : 'tambah';
                this.id = d ? d.id : null;
                this.judul = d ? d.judul : '';
                this.matkul = d ? d.matkul : '';
                this.deadline = d ? d.deadline : '';
                this.status = d ? d.status : 'Belum Dikerjakan';
                this.prioritas = d ? d.prioritas : 'Medium';
                this.deskripsi = d ? (d.deskripsi || '') : '';
                this.tags = d ? [...(d.tag || [])] : [];
            },

            tutup() {
                this.panel = false;
                this.cbBuka = false;
                this.open = false;
                const u = new URL(window.location.href);
                if (u.searchParams.has('tambah')) {
                    u.searchParams.delete('tambah');
                    history.replaceState(null, '', u);
                }
            },

            // Esc: tutup panel saran dulu, baru popup
            esc() {
                if (!this.open) return;
                this.panel ? (this.panel = false) : this.tutup();
            },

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
                this.panel = false;
            },

            async mintaSaran() {
                if (this.memuat) return;
                const judul = this.judul.trim();
                const matkul = this.matkul.trim();
                this.galatAi = '';

                if (!judul || !matkul || !this.deadline) {
                    this.galatAi = 'Isi judul, mata kuliah, dan deadline lebih dulu.';
                    this.panel = false;
                    return;
                }

                this.memuat = true;
                this.edit = false;
                this.panel = true;     // panel meluncur keluar di sebelah popup

                // di layar kecil, panel muncul di bawah form: gulirkan agar terlihat
                if (!matchMedia('(min-width: 1024px)').matches) {
                    setTimeout(() => this.$refs.panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 150);
                }

                try {
                    const q = new URLSearchParams({ judul, matkul, deadline: this.deadline, gagal: this.gagal ? 1 : 0 });
                    const r = await fetch(cfg.urlSaran + '?' + q.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const j = await r.json().catch(() => ({}));
                    if (!r.ok) {
                        const pesan = j.errors ? Object.values(j.errors)[0][0] : j.message;
                        throw new Error(pesan || 'Saran AI tidak dapat dimuat. Coba lagi.');
                    }
                    this.saran = j.saran;
                } catch (e) {
                    this.panel = false;
                    this.galatAi = e.message || 'Saran AI tidak dapat dimuat. Coba lagi.';
                } finally {
                    this.memuat = false;
                }
            },
        }));
    });
</script>
@endpush