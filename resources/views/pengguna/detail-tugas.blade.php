@extends('layouts.app')

@section('title', 'Detail Tugas – TaskMate')

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-8" x-data="{ hapusUrl: null }">
        <a class="text-sm underline" href="{{ route('tugas.index') }}">← Kembali ke daftar tugas</a>
        <h1 class="mt-3 font-head text-3xl font-bold">{{ $t->judul }}</h1>

        <dl class="card mt-4 !py-2">
            <div class="grid gap-1 border-b border-ln py-3 sm:grid-cols-[170px_1fr]">
                <dt class="text-sm font-semibold">Mata kuliah</dt>
                <dd class="text-sm">{{ $t->matkul }}</dd>
            </div>
            <div class="grid gap-1 border-b border-ln py-3 sm:grid-cols-[170px_1fr]">
                <dt class="text-sm font-semibold">Deadline (WIB)</dt>
                <dd class="text-sm">
                    {{ $t->deadline->translatedFormat('d M Y H:i') }} WIB
                    @if ($t->terlambat) <span class="chip t-warn">Terlambat</span> @endif
                </dd>
            </div>
            <div class="grid gap-1 border-b border-ln py-3 sm:grid-cols-[170px_1fr]">
                <dt class="text-sm font-semibold">Status</dt>
                <dd class="text-sm"><span class="chip {{ $t->kelas_status }}">{{ $t->status }}</span></dd>
            </div>
            <div class="grid gap-1 border-b border-ln py-3 sm:grid-cols-[170px_1fr]">
                <dt class="text-sm font-semibold">Waktu selesai (WIB)</dt>
                <dd class="text-sm">
                    @if ($t->selesai)
                        {{ $t->selesai->translatedFormat('d M Y H:i') }} WIB
                    @else
                        — <span class="text-xs text-mu">(terisi otomatis saat status Selesai)</span>
                    @endif
                </dd>
            </div>
            <div class="grid gap-1 border-b border-ln py-3 sm:grid-cols-[170px_1fr]">
                <dt class="text-sm font-semibold">Prioritas</dt>
                <dd class="text-sm"><span class="font-semibold {{ $t->kelas_prioritas }}">{{ $t->prioritas }}</span></dd>
            </div>
            <div class="grid gap-1 border-b border-ln py-3 sm:grid-cols-[170px_1fr]">
                <dt class="text-sm font-semibold">Tag</dt>
                <dd class="text-sm">
                    @forelse ($t->tag as $tag)
                        <span class="chip">{{ $tag }}</span>
                    @empty
                        —
                    @endforelse
                </dd>
            </div>
            <div class="grid gap-1 py-3 sm:grid-cols-[170px_1fr]">
                <dt class="text-sm font-semibold">Deskripsi</dt>
                <dd class="text-sm">{{ $t->deskripsi ?: 'Tidak ada deskripsi.' }}</dd>
            </div>
        </dl>

        <div class="mt-4 flex flex-wrap gap-2">
            <form method="POST" action="{{ route('tugas.toggle', $t->id) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn bp">{{ $t->status === 'Selesai' ? 'Kembalikan status' : 'Tandai Selesai' }}</button>
            </form>
            <a class="btn" href="{{ route('tugas.ubah', $t->id) }}">Ubah</a>
            <button type="button" class="btn" @click="hapusUrl = '{{ route('tugas.hapus', $t->id) }}'">Hapus</button>
        </div>

        <p class="mt-3 text-xs text-mu">Membuka tugas milik pengguna lain lewat URL atau ID langsung ditolak (403 atau 404).</p>

        @include('partials.modal-hapus')
    </div>
@endsection