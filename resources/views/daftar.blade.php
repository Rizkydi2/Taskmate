@extends('layouts.guest')

@section('title', 'Daftar – TaskMate')

@section('content')
    <div class="mx-auto my-12 max-w-md px-4">
        <form method="POST" action="{{ route('daftar.proses') }}" class="card space-y-4 p-7" novalidate>
            @csrf

            <h1 class="font-head text-2xl font-bold">Buat akun TaskMate</h1>

            <div>
                <label class="lb" for="nama">Nama lengkap</label>
                <input id="nama" name="nama" type="text" value="{{ old('nama') }}" placeholder="Nama lengkap"
                       class="inp @error('nama') !border-warn @enderror">
                @error('nama') <p class="er">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="lb" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com"
                       class="inp @error('email') !border-warn @enderror">
                @error('email') <p class="er">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="lb" for="password">Password</label>
                <input id="password" name="password" type="password" placeholder="Minimal 8 karakter"
                       class="inp @error('password') !border-warn @enderror">
                @error('password') <p class="er">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="lb" for="password_confirmation">Konfirmasi password (opsional)</label>
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi password"
                       class="inp @error('password_confirmation') !border-warn @enderror">
                @error('password_confirmation') <p class="er">{{ $message }}</p> @enderror
            </div>

            <p class="text-xs text-mu">Nama dan email tetap terisi saat ada galat; password tidak. Akun yang dibuat otomatis berperan Pengguna. Demo: mahasiswa@taskmate.id dianggap sudah terdaftar.</p>

            <button type="submit" class="btn bp w-full">Daftar</button>

            <p class="text-center text-sm text-mu">Sudah punya akun? <a class="font-semibold text-br underline" href="{{ route('masuk') }}">Masuk</a></p>
        </form>
    </div>
@endsection