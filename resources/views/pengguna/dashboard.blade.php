@extends('layouts.app')

@section('title', 'Dashboard – TaskMate')

@section('content')
    @php
        // ---- Pie chart prioritas (SVG, tanpa library) ----
        $warnaP = ['High' => 'var(--warn)', 'Medium' => 'var(--or)', 'Low' => 'var(--ok)'];
        $totalP = collect(array_keys($warnaP))->sum(fn ($p) => $perPrioritas[$p] ?? 0);
        $irisan = [];
        $sudut = -90;
        foreach ($warnaP as $p => $warna) {
            $n = $perPrioritas[$p] ?? 0;
            if (! $n) { continue; }
            $deg = $n / $totalP * 360;
            $a1 = deg2rad($sudut);
            $a2 = deg2rad($sudut + $deg - 0.0001);
            $mid = deg2rad($sudut + $deg / 2);
            $irisan[] = [
                'p' => $p, 'n' => $n, 'warna' => $warna, 'penuh' => $deg >= 359.99,
                'pct' => round($n / $totalP * 100),
                'd' => sprintf('M100 100 L%.2f %.2f A90 90 0 %d 1 %.2f %.2f Z',
                    100 + 90 * cos($a1), 100 + 90 * sin($a1), $deg > 180 ? 1 : 0, 100 + 90 * cos($a2), 100 + 90 * sin($a2)),
                'dx' => round(7 * cos($mid), 2), 'dy' => round(7 * sin($mid), 2),
            ];
            $sudut += $deg;
        }

        // ---- Data popup kartu statistik ----
        $info = collect($statistik)->mapWithKeys(fn ($s) => [$s['key'] => [
            'label' => $s['label'], 'desk' => $s['desk'], 'ikon' => $s['ikon'], 'angka' => $s['angka'],
            'items' => $s['items']->map(fn ($t) => [
                'judul' => $t->judul, 'matkul' => $t->matkul, 'status' => $t->status, 'prioritas' => $t->prioritas,
                'deadline' => $t->deadline->translatedFormat('d M Y H:i').' WIB',
                'sisa' => $t->deadline->copy()->locale('id')->diffForHumans(), 'terlambat' => $t->terlambat,
                'url' => route('tugas.detail', $t->id),
            ])->values(),
        ]]);

        $matkulBelum = $perMatkul->map(fn ($j, $m) => ['nama' => $m, 'jumlah' => $j])->values();
    @endphp

    <div class="mx-auto max-w-6xl px-4 py-8"
         x-data="{
             ringkasan: false,
             memuatRingkasan: false,
             aiGagal: false,
             galatRingkasan: '',
             hasilRingkasan: null,
             info: null,
             data: @js($info),
             hp: null,
             async buatRingkasan() {
                 if (this.memuatRingkasan) return;
                 this.ringkasan = true;
                 this.memuatRingkasan = true;
                 this.galatRingkasan = '';
                 try {
                     const r = await fetch(@js(route('ai.weekly_summary')), {
                         method: 'POST',
                         headers: {
                             'Accept': 'application/json',
                             'Content-Type': 'application/json',
                             'X-CSRF-TOKEN': @js(csrf_token()),
                             'X-Requested-With': 'XMLHttpRequest',
                         },
                         body: JSON.stringify({ gagal: this.aiGagal }),
                     });
                     const j = await r.json().catch(() => ({}));
                     if (!r.ok) throw new Error(j.message || 'Ringkasan mingguan tidak dapat dimuat.');
                     this.hasilRingkasan = j;
                 } catch (e) {
                     this.galatRingkasan = e.message || 'Ringkasan mingguan tidak dapat dimuat.';
                 } finally {
                     this.memuatRingkasan = false;
                 }
             }
         }"
         @keydown.escape.window="info = null">

        <div class="flex items-center justify-between">
            <h1 class="font-head text-3xl font-bold">Dashboard</h1>
            <button type="button" class="btn bp" onclick="window.dispatchEvent(new CustomEvent('tugas-tambah'))">+ Tambah Tugas</button>
        </div>

        @if ($semua->isEmpty())
            <p class="card mt-4 text-sm">Belum ada tugas. Mulai dengan menambah tugas pertamamu.</p>
        @endif

        {{-- Kartu statistik (klik untuk melihat rinciannya) --}}
        <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-5">
            @foreach ($statistik as $s)
                <button type="button" @click="info = '{{ $s['key'] }}'"
                        class="card group !p-4 text-left transition duration-200 hover:-translate-y-0.5 hover:shadow-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2"
                        aria-label="Lihat rincian {{ $s['label'] }}">
                    <p class="flex items-center justify-between text-xs text-mu">{{ $s['label'] }}
                        <i class="ti ti-arrow-up-right opacity-0 transition group-hover:opacity-100"></i></p>
                    <p class="mt-1 font-head text-4xl font-bold {{ $s['kelas'] }}">{{ $s['angka'] }}</p>
                </button>
            @endforeach
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            {{-- Pie chart: jumlah tugas per prioritas --}}
            <div class="card">
                <h2 class="font-bold">Jumlah tugas per prioritas</h2>

                @if ($totalP === 0)
                    <p class="py-6 text-sm text-mu">Belum ada tugas untuk ditampilkan.</p>
                @else
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-x-8 gap-y-4">
                        <div class="relative h-44 w-44 shrink-0">
                            <svg viewBox="0 0 200 200" class="h-full w-full overflow-visible" role="img"
                                 aria-label="Pie chart jumlah tugas per prioritas">
                                @foreach ($irisan as $i)
                                    @if ($i['penuh'])
                                        <circle cx="100" cy="100" r="90" fill="{{ $i['warna'] }}" class="cursor-pointer"
                                                @mouseenter="hp = '{{ $i['p'] }}'" @mouseleave="hp = null"/>
                                    @else
                                        <path d="{{ $i['d'] }}" fill="{{ $i['warna'] }}" stroke="var(--sf)" stroke-width="3" stroke-linejoin="round"
                                              class="cursor-pointer" style="transition: transform .25s cubic-bezier(.22,1,.36,1), opacity .2s"
                                              :style="hp === '{{ $i['p'] }}' ? 'transform: translate({{ $i['dx'] }}px, {{ $i['dy'] }}px)' : (hp ? 'opacity:.55' : '')"
                                              @mouseenter="hp = '{{ $i['p'] }}'" @mouseleave="hp = null"
                                              @click="hp = (hp === '{{ $i['p'] }}' ? null : '{{ $i['p'] }}')"/>
                                    @endif
                                @endforeach
                            </svg>
                        </div>

                        <ul class="min-w-[9rem] space-y-2 text-sm">
                            @foreach ($irisan as $i)
                                <li class="flex items-center gap-2 rounded-lg px-2 py-1 transition"
                                    :class="hp === '{{ $i['p'] }}' ? 'bg-soft' : ''"
                                    @mouseenter="hp = '{{ $i['p'] }}'" @mouseleave="hp = null">
                                    <span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $i['warna'] }}"></span>
                                    <span class="flex-1">{{ $i['p'] }}</span>
                                    <b>{{ $i['n'] }}</b>
                                    <span class="w-10 text-right text-xs text-mu">{{ $i['pct'] }}%</span>
                                </li>
                            @endforeach
                            <li class="flex justify-between border-t border-ln px-2 pt-2 text-xs text-mu">
                                <span>Total</span><span>{{ $totalP }} tugas</span>
                            </li>
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Belum selesai per mata kuliah, dengan pagination --}}
            <div class="card"
                 x-data="{
                    hal: 1, per: 5, items: @js($matkulBelum),
                    get maks() { return Math.max(1, Math.ceil(this.items.length / this.per)); },
                    get tampil() { return this.items.slice((this.hal - 1) * this.per, this.hal * this.per); },
                    ke(n) { this.hal = Math.min(this.maks, Math.max(1, n)); }
                 }">
                <h2 class="font-bold">Belum selesai per mata kuliah</h2>

                <p class="py-2 text-sm text-mu" x-show="!items.length">Belum ada tugas yang belum selesai.</p>

                <div x-show="items.length" class="mt-1" style="min-height: 13rem">
                    <template x-for="m in tampil" :key="m.nama">
                        <div class="flex justify-between border-b border-ln py-2 text-sm last:border-0">
                            <span x-text="m.nama"></span><b x-text="m.jumlah"></b>
                        </div>
                    </template>
                </div>

                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-ln pt-3 text-xs text-mu" x-show="items.length > per">
                    <span>Menampilkan <b x-text="(hal - 1) * per + 1"></b>–<b x-text="Math.min(hal * per, items.length)"></b> dari <b x-text="items.length"></b></span>
                    <div class="flex items-center gap-1">
                        <button type="button" class="btn !px-2.5 !py-1 text-xs" :disabled="hal === 1" :class="hal === 1 ? 'opacity-40' : ''" @click="ke(hal - 1)" aria-label="Halaman sebelumnya">‹</button>
                        <template x-for="n in maks" :key="n">
                            <button type="button" class="btn !px-2.5 !py-1 text-xs" :class="n === hal ? '!bg-br !text-on !border-br' : ''" @click="ke(n)" x-text="n"></button>
                        </template>
                        <button type="button" class="btn !px-2.5 !py-1 text-xs" :disabled="hal === maks" :class="hal === maks ? 'opacity-40' : ''" @click="ke(hal + 1)" aria-label="Halaman berikutnya">›</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Ringkasan mingguan --}}
        <div class="card mt-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold">Ringkasan tugas mingguan</h2>
                    <p class="text-sm text-mu">Berisi tugas belum selesai dengan deadline dalam 7 hari ke depan.</p>
                </div>
                <button type="button" class="btn" @click="buatRingkasan()" :disabled="memuatRingkasan"
                        x-text="memuatRingkasan ? 'Memuat ringkasan…' : 'Ringkasan Mingguan AI'">Ringkasan Mingguan AI</button>
            </div>

            <div class="mt-4 rounded-xl border border-dashed border-ln bg-bg p-4 text-sm text-mu" x-show="!ringkasan">
                Tekan tombol untuk membuat ringkasan.
            </div>

            <div class="mt-4 rounded-xl border border-dashed border-ln bg-bg p-4" x-show="ringkasan" x-cloak>
                <p class="text-sm text-mu" x-show="memuatRingkasan">Membuat ringkasan mingguan…</p>
                <p class="text-sm text-warn" x-show="!memuatRingkasan && galatRingkasan" x-text="galatRingkasan"></p>

                <template x-if="!memuatRingkasan && !galatRingkasan && hasilRingkasan">
                    <div>
                        <p class="text-sm" x-show="hasilRingkasan.empty" x-text="hasilRingkasan.summary"></p>

                        <div x-show="!hasilRingkasan.empty">
                            <div class="mb-2">
                                <span class="chip !bg-br !text-on !border-br" x-show="hasilRingkasan.ai">AI</span>
                                <span class="chip" x-show="!hasilRingkasan.ai">Fallback</span>
                            </div>
                            <p class="mb-2 text-sm" x-show="hasilRingkasan.ai" x-text="hasilRingkasan.summary"></p>
                            <ol class="list-inside list-decimal space-y-1 text-sm">
                                <template x-for="(item, idx) in hasilRingkasan.items" :key="idx">
                                    <li x-text="item.judul + ', ' + item.matkul + ', ' + item.deadline"></li>
                                </template>
                            </ol>
                        </div>
                    </div>
                </template>
            </div>

            <label class="mt-3 flex items-center gap-2 text-xs text-mu">
                <input type="checkbox" x-model="aiGagal" @change="if (ringkasan) buatRingkasan()"> Simulasikan API AI gagal (tampilkan Fallback)
            </label>
        </div>

        {{-- Popup rincian kartu statistik --}}
        <div class="tm-overlay" x-show="info" x-cloak
             x-transition:enter="tm-o-run" x-transition:enter-start="tm-o-from" x-transition:enter-end="tm-o-to"
             x-transition:leave="tm-o-run" x-transition:leave-start="tm-o-to" x-transition:leave-end="tm-o-from"
             @click.self="info = null">
            <div class="tm-stage" style="max-width: 560px" x-show="info"
                 x-transition:enter="tm-s-run" x-transition:enter-start="tm-s-from" x-transition:enter-end="tm-s-to"
                 x-transition:leave="tm-s-run" x-transition:leave-start="tm-s-to" x-transition:leave-end="tm-s-from">
                <template x-if="info">
                    <div class="tm-card tm-card--info" role="dialog" aria-modal="true" aria-labelledby="infoJudul">
                        <button type="button" class="tm-close" @click="info = null" aria-label="Tutup"><i class="ti ti-x"></i></button>
                        <div class="tm-icon"><i class="ti" :class="data[info].ikon"></i></div>
                        <h2 class="tm-title" id="infoJudul" x-text="data[info].label"></h2>
                        <p class="tm-sub" x-text="data[info].desk"></p>
                        <div class="tm-sep"></div>

                        <div class="tm-info-top">
                            <div class="tm-info-num"><span x-text="data[info].angka"></span><small>tugas</small></div>
                            <template x-for="p in ['High', 'Medium', 'Low']" :key="p">
                                <span class="tm-pill" x-show="data[info].items.some(t => t.prioritas === p)">
                                    <span class="tm-dot" :style="'background:' + ({ High: 'var(--warn)', Medium: 'var(--or)', Low: 'var(--ok)' })[p]"></span>
                                    <span x-text="p + ' ' + data[info].items.filter(t => t.prioritas === p).length"></span>
                                </span>
                            </template>
                        </div>

                        <ul class="tm-info-list" x-show="data[info].items.length">
                            <template x-for="t in data[info].items" :key="t.url">
                                <li class="tm-info-row">
                                    <span class="tm-dot" style="width:10px;height:10px"
                                          :style="'background:' + ({ High: 'var(--warn)', Medium: 'var(--or)', Low: 'var(--ok)' })[t.prioritas]"
                                          :title="'Prioritas ' + t.prioritas"></span>
                                    <div class="tm-info-main">
                                        <a :href="t.url" x-text="t.judul"></a>
                                        <p x-text="t.matkul + ' · ' + t.deadline"></p>
                                    </div>
                                    <div class="tm-info-side">
                                        <span class="chip" :class="{ 't-ok': t.status === 'Selesai', 't-or': t.status === 'Sedang Dikerjakan' }" x-text="t.status"></span>
                                        <span :class="t.terlambat ? 'text-warn' : ''" x-text="t.status === 'Selesai' ? '' : (t.terlambat ? 'Terlambat ' : '') + t.sisa"></span>
                                    </div>
                                </li>
                            </template>
                        </ul>
                        <p class="tm-info-empty" x-show="!data[info].items.length">Tidak ada tugas pada kategori ini.</p>

                        <div class="tm-actions">
                            <button type="button" class="tm-btn" @click="info = null">Tutup</button>
                            <a href="{{ route('tugas.index') }}" class="tm-primary" style="display:grid;place-items:center;text-decoration:none">Buka Daftar Tugas</a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection