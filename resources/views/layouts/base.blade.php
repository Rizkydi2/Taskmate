<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TaskMate – Manajemen Tugas Kuliah')</title>

    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Terapkan tema tersimpan sebelum halaman digambar (mencegah kedip) --}}
    <script>
        (function () {
            try { var t = localStorage.getItem('tm-theme'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}
        })();
        function setTema(m) {
            document.documentElement.dataset.theme = m;
            try { localStorage.setItem('tm-theme', m); } catch (e) {}
        }
    </script>

    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                colors: { bg: 'var(--bg)', sf: 'var(--sf)', ink: 'var(--ink)', mu: 'var(--mu)', ln: 'var(--ln)', br: 'var(--br)', on: 'var(--on)', soft: 'var(--soft)', warn: 'var(--warn)', ok: 'var(--ok)', or: 'var(--or)', hd: 'var(--hd)' },
                fontFamily: { head: ['Exo 2', 'ui-sans-serif', 'system-ui', 'sans-serif'], sans: ['Exo 2', 'ui-sans-serif', 'system-ui', 'sans-serif'] }
            } }
        }
    </script>

    <style>
        :root{--bg:#FFFFFF;--sf:#FFFFFF;--ink:#17181C;--mu:#7C808B;--ln:#E9EAEE;--br:#1C1D21;--on:#FFFFFF;--soft:#F3F4F6;--warn:#EB5757;--ok:#3F9E1C;--or:#EF8A2B;--hd:#1C1D21;color-scheme:light;box-sizing:border-box;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
        @media (prefers-color-scheme:dark){:root:not([data-theme="light"]){--bg:#121316;--sf:#1A1B20;--ink:#F3F4F6;--mu:#9A9EA9;--ln:#2A2C33;--br:#F3F4F6;--on:#17181C;--soft:#24262C;--warn:#FF8585;--ok:#8BD65A;--or:#F7B267;--hd:#0B0C0E;color-scheme:dark}}
        :root[data-theme="dark"]{--bg:#121316;--sf:#1A1B20;--ink:#F3F4F6;--mu:#9A9EA9;--ln:#2A2C33;--br:#F3F4F6;--on:#17181C;--soft:#24262C;--warn:#FF8585;--ok:#8BD65A;--or:#F7B267;--hd:#0B0C0E;color-scheme:dark}
        html{scroll-padding-top:env(safe-area-inset-top,0px)}
        body{background:var(--bg);color:var(--ink);font-family:'Exo 2',ui-sans-serif,system-ui,sans-serif}
        body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);background:var(--hd);z-index:10}
        .t-warn{background:color-mix(in srgb,var(--warn) 14%,transparent)!important;color:var(--warn)!important}
        .t-ok{background:color-mix(in srgb,var(--ok) 16%,transparent)!important;color:var(--ok)!important}
        .t-or{background:color-mix(in srgb,var(--or) 16%,transparent)!important;color:var(--or)!important}
        [x-cloak]{display:none!important}
    </style>
    <style type="text/tailwindcss">
        @layer components{
            .btn{@apply inline-flex items-center justify-center gap-1.5 rounded-full border border-ln bg-sf px-4 py-2 text-sm font-semibold text-ink hover:bg-soft focus-visible:outline focus-visible:outline-2 focus-visible:outline-br}
            .bp{@apply border-br bg-br text-on hover:bg-br hover:opacity-90}
            .card{@apply rounded-2xl border border-ln bg-sf p-5 shadow-[0_1px_2px_rgba(20,22,28,0.05)]}
            .inp{@apply w-full rounded-xl border border-ln bg-sf px-3 py-2 text-sm text-ink outline-none focus:ring-2 focus:ring-br}
            .chip{@apply inline-flex items-center rounded-full border border-transparent bg-soft px-2.5 py-1 text-xs font-medium}
            .lb{@apply mb-1 block text-xs font-semibold text-mu}
            .er{@apply mt-1 text-xs text-warn}
            .th{@apply px-3 py-2 text-left text-xs font-semibold text-mu}
            .td{@apply px-3 py-3 align-top text-sm}
        }
    </style>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen antialiased">
    @yield('body')
    @stack('scripts')
</body>
</html>