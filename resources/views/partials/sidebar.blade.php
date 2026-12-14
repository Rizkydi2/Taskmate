@php
    $isAdmin = session('role') === 'admin';
    $semuaTugas = $semuaTugas ?? collect();

    // status => ikon Tabler
    $daftarStatus = [
        'Belum Dikerjakan' => 'ti-circle',
        'Sedang Dikerjakan' => 'ti-hourglass',
        'Selesai' => 'ti-circle-check',
    ];

    $perMatkul = $semuaTugas->countBy('matkul');
    $filterStatus = request('status');
    $filterMatkul = request('matkul');
    $diTugas = request()->routeIs('tugas.index');
    $tanpaFilter = ! $filterStatus && ! $filterMatkul;

    $kelas = fn (bool $on) => $on ? 'nm-item active' : 'nm-item';
@endphp

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.31.0/dist/tabler-icons.min.css">
<link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">

{{-- Pulihkan status ciut sebelum sidebar digambar (mencegah kedip) --}}
<script>
    (function () {
        try { if (localStorage.getItem('tm-sb') === '1') document.documentElement.dataset.sb = '1'; } catch (e) {}
    })();
</script>

<div class="nm-backdrop" id="nmBackdrop"></div>

<button type="button" class="nm-fab" id="nmFab" onclick="nmDrawer(true)" aria-label="Buka menu" aria-controls="sidebar">
    <i class="ti ti-menu-2"></i>
</button>

<div class="nm-wrap" id="nmWrap">
    <nav class="nm-sidebar" id="sidebar" aria-label="Menu utama">

        {{-- Baris atas: logo + tombol ciut --}}
        <div class="nm-top">
            <button type="button" class="nm-brand" id="nmBrand" aria-label="Ciutkan atau perluas menu">
                <span class="nm-brand-icon"><x-logo ukuran="h-9 w-9" /></span>
                <span class="nm-brand-text">
                    <p class="nm-brand-name">TaskMate</p>
                    <p class="nm-brand-sub">{{ $isAdmin ? 'Panel Admin' : 'Tugas Kuliah' }}</p>
                </span>
            </button>
            <button type="button" class="nm-expand" id="nmExpand" aria-label="Ciutkan atau tutup menu">
                <i class="ti ti-chevron-left"></i>
            </button>
        </div>

        @if ($isAdmin)
            <div class="nm-label">Admin</div>
            <a href="{{ route('admin.log') }}" class="{{ $kelas(true) }}" title="Log Pemanggilan AI" aria-current="page">
                <i class="ti ti-report-analytics"></i><span class="nm-text">Log Pemanggilan AI</span>
            </a>
        @else
            <div class="nm-label">Menu</div>

                        {{-- <div class="nm-label">Menu</div> --}}

            <a href="{{ route('dashboard') }}" class="{{ $kelas(request()->routeIs('dashboard')) }}" title="Dashboard">
                <i class="ti ti-layout-dashboard"></i><span class="nm-text">Dashboard</span>
            </a>
            <a href="{{ route('tugas.index') }}"
               class="{{ $kelas(($diTugas && $tanpaFilter) || request()->routeIs('tugas.detail', 'tugas.ubah')) }}" title="Daftar Tugas">
                <i class="ti ti-list-check"></i><span class="nm-text">Daftar Tugas</span>
                <span class="nm-count">{{ $semuaTugas->count() }}</span>
            </a>
            {{-- <a href="{{ route('tugas.tinjau') }}" class="{{ $kelas(request()->routeIs('tugas.tinjau')) }}" title="Tinjau Saran AI">
                <i class="ti ti-sparkles"></i><span class="nm-text">Tinjau Saran AI</span>
            </a> --}}

            <div class="nm-divider"></div>

            <div class="nm-label">Status Tugas</div>
            @foreach ($daftarStatus as $status => $ikon)
                <a href="{{ route('tugas.index', ['status' => $status]) }}"
                   class="{{ $kelas($diTugas && $filterStatus === $status) }}" title="{{ $status }}">
                    <i class="ti {{ $ikon }}"></i><span class="nm-text">{{ $status }}</span>
                    <span class="nm-count">{{ $semuaTugas->where('status', $status)->count() }}</span>
                </a>
            @endforeach

            <div class="nm-group-matkul">
                <div class="nm-divider"></div>

                <div class="nm-label">Mata Kuliah</div>

                {{-- Hanya daftar ini yang bergulir; teks "Mata Kuliah" di atasnya tetap --}}
                <div class="nm-matkul-list">
                    @foreach ($perMatkul as $nama => $jumlah)
                        <a href="{{ route('tugas.index', ['matkul' => $nama]) }}"
                           class="{{ $kelas($diTugas && $filterMatkul === $nama) }}" title="{{ $nama }}">
                            <i class="ti ti-book-2"></i><span class="nm-text">{{ $nama }}</span>
                            <span class="nm-count">{{ $jumlah }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="nm-spacer"></div>
        <div class="nm-divider" style="margin-top: 12px"></div>

        {{-- Pengalih tema --}}
        <button type="button" class="nm-item" id="nmTema" title="Ganti tema" onclick="nmToggleTema()">
            <i class="ti ti-moon" id="nmTemaIkon"></i><span class="nm-text" id="nmTemaTeks">Mode gelap</span>
        </button>

        {{-- Keluar --}}
        <form method="POST" action="{{ route('keluar') }}" style="margin: 0">
            @csrf
            <button type="submit" class="nm-item" title="Keluar" style="margin-bottom: 0">
                <i class="ti ti-logout"></i><span class="nm-text">Keluar</span>
            </button>
        </form>
    </nav>
</div>

<script>
    (function () {
        var root = document.documentElement;
        var wrap = document.getElementById('nmWrap');
        var back = document.getElementById('nmBackdrop');
        var desktop = function () { return matchMedia('(min-width: 1024px)').matches; };

        // Ciutkan / perluas (desktop)
        function ciut() {
            var on = root.dataset.sb !== '1';
            if (on) root.dataset.sb = '1'; else delete root.dataset.sb;
            try { localStorage.setItem('tm-sb', on ? '1' : '0'); } catch (e) {}
        }

        // Buka / tutup laci (ponsel & tablet)
        window.nmDrawer = function (buka) {
            if (buka === undefined) buka = !wrap.classList.contains('open');
            wrap.classList.toggle('open', buka);
            back.classList.toggle('open', buka);
            root.style.overflow = buka ? 'hidden' : '';
        };

        document.getElementById('nmExpand').addEventListener('click', function () { desktop() ? ciut() : nmDrawer(false); });
        document.getElementById('nmBrand').addEventListener('click', function () { if (desktop()) ciut(); });
        back.addEventListener('click', function () { nmDrawer(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') nmDrawer(false); });
        matchMedia('(min-width: 1024px)').addEventListener('change', function () { nmDrawer(false); });

        // Tema: ikon & teks mengikuti mode aktif
        function gelap() {
            var t = root.dataset.theme;
            return t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches);
        }
        window.nmSyncTema = function () {
            var g = gelap();
            document.getElementById('nmTemaIkon').className = 'ti ' + (g ? 'ti-sun' : 'ti-moon');
            document.getElementById('nmTemaTeks').textContent = g ? 'Mode terang' : 'Mode gelap';
        };
        window.nmToggleTema = function () { setTema(gelap() ? 'light' : 'dark'); nmSyncTema(); };
        nmSyncTema();
    })();
</script>