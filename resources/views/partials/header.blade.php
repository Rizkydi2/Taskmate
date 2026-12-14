@php
    $nama = session('nama', 'Pengguna');
    $app = $app ?? false;
    $isAdmin = session('role') === 'admin';
    $nv = fn ($on) => 'rounded-full px-3 py-1.5 text-sm sm:px-4 font-semibold '
        . ($on ? 'bg-white text-[#1C1D21]' : 'text-white/70 hover:bg-white/10');
@endphp

@if ($app)
    {{-- ===== Topbar aplikasi ===== --}}
    <link rel="stylesheet" href="{{ asset('css/topbar.css') }}">

    <header class="tb-bar" :class="{ 'is-open': show }"
            x-data="{
                show: false,
                timer: null,
                buka()  { clearTimeout(this.timer); this.show = true; },
                tutup() { clearTimeout(this.timer); this.timer = setTimeout(() => this.show = false, 150); }
            }"
            @pointerenter="if ($event.pointerType === 'mouse') buka()"
            @pointerleave="if ($event.pointerType === 'mouse') tutup()"
            @keydown.escape.window="show = false"
            @click.outside="show = false">

        <div class="tb-inner">
            {{-- Tombol buka sidebar (hanya tablet & ponsel) --}}
            {{-- <button type="button" onclick="nmDrawer()" aria-label="Buka menu"
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-white hover:bg-white/10 lg:hidden">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button> --}}

            {{-- Pojok kiri: nama pengguna yang sedang login --}}
            <span class="tb-user">You're currently signed in as <strong>{{ $isAdmin ? 'Admin' : $nama }}</strong></span>

            {{-- Pojok kanan: tombol Keluar --}}
            <form method="POST" action="{{ route('keluar') }}" class="shrink-0">
                @csrf
                <button type="submit" class="tb-logout">
                    Keluar <i class="ti ti-logout"></i>
                </button>
            </form>
        </div>

        {{-- Tab tengah: logo UP saat tertutup, logo DOWN saat terbuka --}}
        <button type="button" class="tb-tab"
                @click="$event.pointerType === 'mouse' ? buka() : show = !show"
                :aria-expanded="show"
                :aria-label="show ? 'Sembunyikan topbar' : 'Tampilkan topbar'">
            <img src="{{ asset('images/logo-up.png') }}" alt="" class="tb-up">
            <img src="{{ asset('images/logo-down.png') }}" alt="" class="tb-down">
        </button>
    </header>
@else
    {{-- ===== Header halaman publik (beranda, masuk, daftar) ===== --}}
    <header class="sticky z-20 bg-hd text-white" style="top:env(safe-area-inset-top,0px)">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2 font-head text-xl font-bold text-white">
                <x-logo ukuran="h-11 w-11" />TaskMate
            </a>

            <nav class="mx-auto hidden gap-1 sm:flex">
                <a href="{{ route('dashboard') }}" class="{{ $nv(request()->routeIs('dashboard')) }}">Dashboard</a>
                <a href="{{ route('tugas.index') }}" class="{{ $nv(request()->routeIs('tugas.*')) }}">Tugas</a>
            </nav>

            <div class="ml-auto flex items-center gap-2 text-sm sm:ml-0">
                <a class="btn !border-white/30 !bg-transparent !text-white hover:!bg-white/10" href="{{ route('masuk') }}">Masuk</a>
                <a class="btn !border-white !bg-white !text-[#1C1D21]" href="{{ route('daftar') }}">Daftar</a>
            </div>
        </div>
    </header>
@endif