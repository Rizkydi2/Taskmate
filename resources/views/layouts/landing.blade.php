@extends('layouts.base')

@section('body')
    {{-- Font khusus landing (opsional, boleh dihapus; otomatis kembali ke Exo 2) --}}
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Halaman penuh layar, tanpa bingkai & latar luar.
         Gradasi putih → biru ada di baris "bg-[linear-gradient...]" (hapus baris itu bila ingin polos putih) --}}
    <div class="flex min-h-[100dvh] flex-col overflow-hidden
                bg-[linear-gradient(180deg,#ffffff_0%,#ffffff_55%,#e3ebff_72%,#8fa9f2_88%,#2f6fe0_100%)]"
         style="font-family:'Plus Jakarta Sans','Exo 2',ui-sans-serif,system-ui,sans-serif">
        @yield('content')
    </div>
@endsection