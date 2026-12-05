@extends('layouts.app')

@section('title', 'Dashboard – TaskMate')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8" x-data="{ ringkasan: false, aiGagal: false }">
        <div class="flex items-center justify-between">
            <h1 class="font-head text-3xl font-bold">Dashboard</h1>
            <a class="btn bp" href="{{ route('tugas.tambah') }}">+ Tambah Tugas</a>
        </div>

        @if ($semua->isEmpty())
            <p class="card mt-4 text-sm">Belum ada tugas. Mulai dengan menambah tugas pertamamu.</p>
        @endif

        {{-- Kartu statistik --}}
        <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-5">
            @foreach ($statistik as $s)
                <div class="card !p-4">
                    <p class="text-xs text-mu">{{ $s['label'] }}</p>
                    <p class="mt-1 font-head text-4xl font-bold {{ $s['kelas'] }}">{{ $s['angka'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <div class="card">
                <h2 class="font-bold">Jumlah tugas per prioritas</h2>
                @foreach (['High', 'Medium', 'Low'] as $p)
                    <div class="flex justify-between border-b border-ln py-2 text-sm last:border-0">
                        <span>{{ $p }}</span><b>{{ $perPrioritas[$p] ?? 0 }}</b>
                    </div>
                @endforeach
            </div>

            <div class="card">
                <h2 class="font-bold">Belum selesai per mata kuliah</h2>
                @forelse ($perMatkul as $matkul => $jumlah)
                    <div class="flex justify-between border-b border-ln py-2 text-sm last:border-0">
                        <span>{{ $matkul }}</span><b>{{ $jumlah }}</b>
                    </div>
                @empty
                    <p class="py-2 text-sm text-mu">Belum ada tugas yang belum selesai.</p>
                @endforelse
            </div>
        </div>

        {{-- Ringkasan mingguan --}}
        <div class="card mt-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold">Ringkasan tugas mingguan</h2>
                    <p class="text-sm text-mu">Berisi tugas belum selesai dengan deadline dalam 7 hari ke depan.</p>
                </div>
                <button type="button" class="btn" @click="ringkasan = true">Ringkasan Mingguan AI</button>
            </div>

            <div class="mt-4 rounded-xl border border-dashed border-ln bg-bg p-4 text-sm text-mu" x-show="!ringkasan">
                Tekan tombol untuk membuat ringkasan.
            </div>

            <div class="mt-4 rounded-xl border border-dashed border-ln bg-bg p-4" x-show="ringkasan" x-cloak>
                @if ($mingguIni->isEmpty())
                    <p class="text-sm">Tidak ada tugas belum selesai dengan deadline dalam 7 hari ke depan.</p>
                @else
                    <div class="mb-2">
                        <span class="chip !bg-br !text-on !border-br" x-show="!aiGagal">AI</span>
                        <span class="chip" x-show="aiGagal">Fallback</span>
                    </div>
                    <p class="mb-2 text-sm" x-show="!aiGagal">
                        Ada {{ $mingguIni->count() }} tugas yang jatuh tempo dalam 7 hari. Mulai dari “{{ $mingguIni->first()->judul }}” karena paling dekat deadline-nya.
                    </p>
                    <ol class="list-inside list-decimal space-y-1 text-sm">
                        @foreach ($mingguIni as $t)
                            <li>{{ $t->judul }}, {{ $t->matkul }}, {{ $t->deadline->translatedFormat('d M Y H:i') }} WIB</li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <label class="mt-3 flex items-center gap-2 text-xs text-mu">
                <input type="checkbox" x-model="aiGagal"> Simulasikan API AI gagal (tampilkan Fallback)
            </label>
        </div>
    </div>
@endsection