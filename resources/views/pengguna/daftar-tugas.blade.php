@extends('layouts.app')

@section('title', 'Daftar Tugas – TaskMate')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8" x-data="{ hapusUrl: null }">
        <div class="flex items-center justify-between">
            <h1 class="font-head text-3xl font-bold">Daftar Tugas</h1>
            <a class="btn bp" href="{{ route('tugas.tambah') }}">+ Tambah Tugas</a>
        </div>

        {{-- Filter & urutan (GET) --}}
        <form method="GET" action="{{ route('tugas.index') }}" class="card mt-5">
            <h2 class="mb-3 font-bold">Filter dan urutan</h2>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="lb">Deadline dari</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="inp">
                </div>
                <div>
                    <label class="lb">Deadline sampai</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="inp">
                </div>
                <div>
                    <label class="lb">Status</label>
                    <select name="status" class="inp">
                        <option value="">Semua status</option>
                        @foreach ($daftarStatus as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="lb">Mata kuliah</label>
                    <select name="matkul" class="inp">
                        <option value="">Semua mata kuliah</option>
                        @foreach ($daftarMatkul as $m)
                            <option value="{{ $m }}" @selected(request('matkul') === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="lb">Prioritas</label>
                    <select name="prioritas" class="inp">
                        <option value="">Semua prioritas</option>
                        @foreach ($daftarPrioritas as $p)
                            <option value="{{ $p }}" @selected(request('prioritas') === $p)>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-3 grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto]">
                <div>
                    <label class="lb">Urutkan berdasarkan</label>
                    <select name="urut" class="inp">
                        @foreach (['d' => 'Deadline', 's' => 'Status', 'c' => 'Mata kuliah', 'p' => 'Prioritas'] as $v => $l)
                            <option value="{{ $v }}" @selected(request('urut', 'd') === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="lb">Arah</label>
                    <select name="arah" class="inp">
                        <option value="n" @selected(request('arah', 'n') === 'n')>Naik</option>
                        <option value="d" @selected(request('arah') === 'd')>Turun</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn bp">Terapkan</button>
                    <a href="{{ route('tugas.index') }}" class="btn">Reset</a>
                </div>
            </div>

            @if ($galatFilter)
                <p class="er">{{ $galatFilter }}</p>
            @endif

            <p class="mt-3 text-xs text-mu">Beberapa filter aktif digabung dengan AND. Mengurutkan tidak menghapus filter aktif. Tanpa filter, urutan default adalah deadline terdekat.</p>
        </form>

        {{-- Stack card tugas (maks. 3 card per stack) --}}
<link rel="stylesheet" href="{{ asset('css/stackcard.css') }}">

@if ($tugas->isNotEmpty())
    <div class="sc-grid mt-6">
        @foreach ($tugas->chunk(3) as $stack)
            @php $n = $stack->count(); @endphp

            <section class="sc-stack"
                     style="--n: {{ $n }}"
                     x-data="{ a: 0, n: {{ $n }}, open: true }"
                     aria-label="Tumpukan tugas {{ $loop->iteration }}">

                <p class="sc-count" aria-live="polite"><span x-text="a + 1">1</span>/{{ $n }}</p>

                <div class="sc-pile" :class="{ 'is-min': !open }">
                    <div class="sc-cards">
                        @foreach ($stack as $t)
                            @php
    $badge = ['High' => 't-warn', 'Medium' => 't-or', 'Low' => 't-ok'][$t->prioritas] ?? '';
    // data untuk popup Ubah
    $dataUbah = [
        'id' => $t->id,
        'judul' => $t->judul,
        'matkul' => $t->matkul,
        'deadline' => $t->deadline->format('Y-m-d\TH:i'),
        'status' => $t->status,
        'prioritas' => $t->prioritas,
        'deskripsi' => $t->deskripsi,
        'tag' => array_values($t->tag),
    ];
    // data untuk popup Detail
    $dataDetail = [
        'judul' => $t->judul,
        'matkul' => $t->matkul,
        'deadline' => $t->deadline->translatedFormat('d M Y H:i'),
        'terlambat' => $t->terlambat,
        'status' => $t->status,
        'kelas_status' => $t->kelas_status,
        'prioritas' => $t->prioritas,
        'selesai' => $t->selesai ? $t->selesai->translatedFormat('d M Y H:i') : null,
        'tag' => array_values($t->tag),
        'deskripsi' => $t->deskripsi,
        'toggle' => route('tugas.toggle', $t->id),
        'url' => route('tugas.detail', $t->id),
        'ubah' => $dataUbah,
    ];
@endphp

                            <article class="sc-card"
                                     data-pos="{{ $loop->index }}"
                                     :data-pos="({{ $loop->index }} - a + n) % n">

                                {{-- Klik card di belakang untuk memindahkannya ke depan --}}
                                <button type="button" class="sc-peek"
                                        @click="a = {{ $loop->index }}"
                                        aria-label="Tampilkan tugas: {{ $t->judul }}"></button>

                                <div class="sc-inner">
                                    {{-- Header: klik untuk minimize / maximize --}}
                                    <button type="button" class="sc-head"
                                            @click="open = !open" :aria-expanded="open">
                                        <h3 class="sc-title">{{ $t->judul }}</h3>
                                        <span class="chip sc-badge {{ $badge }}">{{ $t->prioritas }}</span>
                                        <i class="ti ti-chevron-down sc-chevron"></i>
                                    </button>

                                    <div class="sc-collapse">
                                        <div>
                                            <div class="sc-body">
                                                <div class="sc-row">
                                                    <span class="sc-label">Mata kuliah</span>
                                                    <span class="sc-value">{{ $t->matkul }}</span>
                                                </div>

                                                <div class="sc-row">
                                                    <span class="sc-label">Deadline (WIB)</span>
                                                    <span class="sc-value">
                                                        <span class="chip {{ $t->terlambat ? 't-warn' : '' }}">{{ $t->deadline->translatedFormat('d M Y H:i') }} WIB</span>
                                                    </span>
                                                </div>

                                                <div class="sc-row">
                                                    <span class="sc-label">Status</span>
                                                    <span class="sc-value">
                                                        <span class="chip {{ $t->kelas_status }}">{{ $t->status }}</span>
                                                        @if ($t->terlambat)
                                                            <span class="chip t-warn">Terlambat</span>
                                                        @endif
                                                    </span>
                                                </div>

                                                <div class="sc-row">
                                                    <span class="sc-label">Tag</span>
                                                    <span class="sc-value">
                                                        @forelse ($t->tag as $tag)
                                                            <span class="chip">{{ $tag }}</span>
                                                        @empty
                                                            —
                                                        @endforelse
                                                    </span>
                                                </div>

                                                {{-- Kotak bawah: detail + aksi --}}
                                                <div class="sc-foot">
                                                    <div class="sc-meta">
                                                        <span><i class="ti ti-calendar"></i> {{ $t->deadline->translatedFormat('d M Y, H:i') }}</span>
                                                        <a href="{{ route('tugas.detail', $t->id) }}" data-detail="{{ json_encode($dataDetail) }}"
   onclick="event.preventDefault(); window.dispatchEvent(new CustomEvent('tugas-detail', { detail: JSON.parse(this.dataset.detail) }))"><i class="ti ti-link"></i> Lihat detail</a>
                                                    </div>

                                                    @if ($t->deskripsi)
                                                        <p class="sc-desc">{{ $t->deskripsi }}</p>
                                                    @endif

                                                    <div class="sc-actions">
                                                        <form method="POST" action="{{ route('tugas.toggle', $t->id) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="btn !px-2.5 !py-1 text-xs">
                                                                {{ $t->status === 'Selesai' ? 'Kembalikan status' : 'Tandai Selesai' }}
                                                            </button>
                                                        </form>
                                                        <button type="button" class="sc-link"
            data-tugas="{{ json_encode([
                'id' => $t->id,
                'judul' => $t->judul,
                'matkul' => $t->matkul,
                'deadline' => $t->deadline->format('Y-m-d\TH:i'),
                'status' => $t->status,
                'prioritas' => $t->prioritas,
                'deskripsi' => $t->deskripsi,
                'tag' => array_values($t->tag),
            ]) }}"
            onclick="window.dispatchEvent(new CustomEvent('tugas-ubah', { detail: JSON.parse(this.dataset.tugas) }))">Ubah</button>
                                                        <button type="button" class="sc-link"
                                                                @click="hapusUrl = '{{ route('tugas.hapus', $t->id) }}'">Hapus</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach
    </div>
@else
    <div class="card mt-4 p-8 text-center text-sm text-mu">
        @if ($totalSemua > 0)
            Tidak ada tugas yang sesuai dengan filter.
            <a href="{{ route('tugas.index') }}" class="btn ml-2">Reset</a>
        @else
            Belum ada tugas. Tambahkan tugas pertamamu.
        @endif
    </div>
@endif

        <p class="mt-2 text-xs text-mu">Daftar hanya berisi tugas milik pengguna yang login. Tugas berstatus Selesai tidak pernah diberi label Terlambat.</p>

        @include('partials.modal-hapus')
    </div>
@endsection