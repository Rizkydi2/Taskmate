@php
    $app = $app ?? false;
    $isAdmin = session('role') === 'admin';
    $nv = fn ($on) => 'rounded-full px-3 py-1.5 text-sm sm:px-4 font-semibold '
        . ($on ? 'bg-white text-[#1C1D21]' : 'text-white/70 hover:bg-white/10');
@endphp

<header class="sticky z-20 bg-hd text-white" style="top:env(safe-area-inset-top,0px)">
    @if ($app)
        {{-- ===== Header halaman aplikasi: hanya nama pengguna + Keluar ===== --}}
        <div class="flex min-h-[4rem] items-center justify-end gap-3 px-4 sm:px-6">
            {{-- Tombol buka sidebar (hanya tablet & ponsel) --}}
            <button type="button" onclick="nmDrawer()" aria-label="Buka menu"
                    class="mr-auto grid h-10 w-10 shrink-0 place-items-center rounded-full text-white hover:bg-white/10 lg:hidden">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>

            <div class="flex items-center gap-2 text-sm">
                <span class="text-white/60">{{ $isAdmin ? 'Admin' : 'Nama Pengguna' }} |</span>
                <form method="POST" action="{{ route('keluar') }}">
                    @csrf
                    <button type="submit" class="underline">Keluar</button>
                </form>
            </div>
        </div>
    @else
        {{-- ===== Header halaman publik (beranda, masuk, daftar) ===== --}}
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
    @endif
</header>