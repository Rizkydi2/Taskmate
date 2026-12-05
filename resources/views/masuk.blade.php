@extends('layouts.guest')

@section('title', 'Masuk – TaskMate')

@section('content')
    <div class="mx-auto my-12 max-w-md px-4">
        <form method="POST" action="{{ route('masuk.proses') }}" class="card space-y-4 p-7" novalidate>
            @csrf

            <div class="text-center">
                <x-logo ukuran="mx-auto block h-20 w-20" />
                <h1 class="mt-3 font-head text-2xl font-bold">Masuk ke TaskMate</h1>
            </div>

            @if (session('status'))
                <p class="rounded-xl border border-ok p-3 text-sm text-ok">{{ session('status') }}</p>
            @endif

            <div>
                <label class="lb" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com"
                       class="inp @error('email') !border-warn @enderror">
                @error('email') <p class="er">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="lb" for="password">Password</label>
                <input id="password" name="password" type="password" placeholder="Masukkan password"
                       class="inp @error('password') !border-warn @enderror">
                @error('password') <p class="er">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn bp w-full">Masuk</button>

            <p class="text-center text-sm text-mu">Belum punya akun? <a class="font-semibold text-br underline" href="{{ route('daftar') }}">Daftar</a></p>
            <p class="text-center text-xs text-mu">Pengguna menuju Dashboard, Admin menuju Log AI. Sesi berakhir setelah 30 menit tanpa aktivitas. Demo: password minimal 8 karakter; email berisi “admin” masuk sebagai Admin.</p>
        </form>
    </div>
@endsection