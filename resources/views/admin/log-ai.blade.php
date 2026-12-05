@extends('layouts.app')

@section('title', 'Log Pemanggilan AI (Admin) – TaskMate')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8">
        <h1 class="font-head text-3xl font-bold">Log Pemanggilan AI</h1>

        <form method="GET" action="{{ route('admin.log') }}" class="card mt-5">
            <h2 class="mb-3 font-bold">Filter</h2>
            <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1fr_auto]">
                <div>
                    <label class="lb">Tanggal mulai</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="inp">
                </div>
                <div>
                    <label class="lb">Tanggal akhir</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="inp">
                </div>
                <div>
                    <label class="lb">Fitur</label>
                    <select name="fitur" class="inp">
                        <option value="">Semua fitur</option>
                        @foreach (['tagging', 'priority', 'summary'] as $f)
                            <option value="{{ $f }}" @selected(request('fitur') === $f)>{{ $f }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="lb">Status</label>
                    <select name="status" class="inp">
                        <option value="">Semua status</option>
                        @foreach (['sukses', 'timeout', 'gagal', 'tidak_valid'] as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn bp">Filter</button>
                    <a href="{{ route('admin.log') }}" class="btn">Reset Filter</a>
                </div>
            </div>
            @if ($galatFilter)
                <p class="er">{{ $galatFilter }}</p>
            @endif
        </form>

        <div class="card mt-4 overflow-x-auto !p-0">
            @if ($log->isNotEmpty())
                <table class="w-full min-w-[760px]">
                    <thead class="bg-soft">
                        <tr>
                            @foreach (['Waktu (WIB)', 'Referensi pengguna', 'Fitur', 'Status', 'Latensi (ms)', 'Fallback dipakai', 'Kode galat'] as $h)
                                <th class="th">{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ln">
                        @foreach ($log as $l)
                            <tr>
                                <td class="td">{{ $l->waktu->translatedFormat('d M Y H:i') }} WIB</td>
                                <td class="td">{{ $l->pengguna }}</td>
                                <td class="td">{{ $l->fitur }}</td>
                                <td class="td">
                                    <span class="chip {{ $l->status === 'sukses' ? '' : '!bg-br !text-on !border-br' }}">{{ $l->status }}</span>
                                </td>
                                <td class="td">{{ $l->latensi ?? '—' }}</td>
                                <td class="td">{{ $l->fallback ? 'Ya' : 'Tidak' }}</td>
                                <td class="td">{{ $l->kode ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="p-8 text-center text-sm text-mu">Belum ada log atau filter tidak cocok dengan data yang tersedia.</p>
            @endif
        </div>

        <p class="mt-3 rounded-xl border border-dashed border-ln p-3 text-xs text-mu">Urutan waktu terbaru di atas. Tabel hanya memuat metadata: tidak ada password, API key, judul, atau deskripsi tugas.</p>
    </div>
@endsection