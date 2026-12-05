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

        {{-- Tabel --}}
        <div class="card mt-4 overflow-x-auto !p-0">
            @if ($tugas->isNotEmpty())
                <table class="w-full min-w-[780px]">
                    <thead class="bg-soft">
                        <tr>
                            @foreach (['Judul', 'Mata kuliah', 'Deadline (WIB)', 'Status', 'Prioritas', 'Tag', 'Aksi'] as $h)
                                <th class="th">{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ln">
                        @foreach ($tugas as $t)
                            <tr>
                                <td class="td">
                                    <a class="font-semibold text-br underline" href="{{ route('tugas.detail', $t->id) }}">{{ $t->judul }}</a>
                                </td>
                                <td class="td">{{ $t->matkul }}</td>
                                <td class="td">
                                    <span class="chip {{ $t->terlambat ? 't-warn' : '' }}">{{ $t->deadline->translatedFormat('d M Y H:i') }} WIB</span>
                                </td>
                                <td class="td space-y-1">
                                    <span class="chip {{ $t->kelas_status }}">{{ $t->status }}</span>
                                    @if ($t->terlambat) <span class="chip t-warn">Terlambat</span> @endif
                                </td>
                                <td class="td font-semibold {{ $t->kelas_prioritas }}">{{ $t->prioritas }}</td>
                                <td class="td">
                                    @forelse ($t->tag as $tag)
                                        <span class="chip">{{ $tag }}</span>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                                <td class="td">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('tugas.toggle', $t->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn !px-2.5 !py-1 text-xs">
                                                {{ $t->status === 'Selesai' ? 'Kembalikan status' : 'Tandai Selesai' }}
                                            </button>
                                        </form>
                                        <a class="text-sm underline" href="{{ route('tugas.ubah', $t->id) }}">Ubah</a>
                                        <button type="button" class="text-sm underline"
                                                @click="hapusUrl = '{{ route('tugas.hapus', $t->id) }}'">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="p-8 text-center text-sm text-mu">
                    @if ($totalSemua > 0)
                        Tidak ada tugas yang sesuai dengan filter.
                        <a href="{{ route('tugas.index') }}" class="btn ml-2">Reset</a>
                    @else
                        Belum ada tugas. Tambahkan tugas pertamamu.
                    @endif
                </div>
            @endif
        </div>

        <p class="mt-2 text-xs text-mu">Daftar hanya berisi tugas milik pengguna yang login. Tugas berstatus Selesai tidak pernah diberi label Terlambat.</p>

        @include('partials.modal-hapus')
    </div>
@endsection