<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f5f8ff">
    <title>@yield('title')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/ikontaskmate.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@700&family=Rubik:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="@yield('body-class')">

    {{-- Pesan sukses (mis. setelah daftar) --}}
    @if (session('status'))
        <div class="toast" role="status">{{ session('status') }}</div>
    @endif

    {{-- Logo + nama aplikasi (pojok kiri atas) → kembali ke beranda --}}
    <a class="brand" href="{{ route('beranda') }}" title="Kembali ke beranda" aria-label="TaskMate – kembali ke beranda">
        <img src="{{ asset('images/ikontaskmate.png') }}" alt="" width="64" height="64">
        <span>TaskMate</span>
    </a>

    <main class="stage">
        <div class="arch" aria-hidden="true"></div>
        @yield('content')
    </main>

    <script src="{{ asset('js/auth.js') }}" defer></script>
</body>
</html>