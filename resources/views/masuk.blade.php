@extends('layouts.auth')

@section('title', 'Masuk – TaskMate')
@section('body-class', 'login')

@section('content')
    <h2 class="mtitle">Masuk</h2>
    <img class="hero" src="{{ asset('images/auth/login-illustration.png') }}" alt="Ilustrasi orang bekerja dengan laptop">

    <div class="col">
        <h1 class="dtitle abs in" style="--t:198;--l:188;--w:540;--d:.15s">Selamat Datang!</h1>

        <form method="POST" action="{{ route('masuk.proses') }}" novalidate>
            @csrf

            {{-- Email --}}
            <div class="field abs in {{ $errors->has('email') ? 'invalid shake' : '' }}" style="--t:315;--l:188;--w:540;--d:0.25s">
                <label for="email">Email</label>
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3.5" width="18" height="17" rx="3.5"/><path d="m6.5 8.5 5.5 4 5.5-4"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="email@gmail.com" autocomplete="email" required>
                <span class="err" role="alert">{{ $errors->first('email') }}</span>
            </div>

            {{-- Password --}}
            <div class="field abs in {{ $errors->has('password') ? 'invalid shake' : '' }}" style="--t:444;--l:188;--w:540;--d:0.33s">
                <label for="password">Password</label>
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10" width="15" height="10.5" rx="3"/><path d="M8 10V7.5a4 4 0 0 1 8 0V10"/></svg>
                <input id="password" name="password" type="password" placeholder="Masukkan password" autocomplete="current-password" required>
                <button type="button" class="toggle" data-target="password" aria-label="Tampilkan password" aria-pressed="false">
                    <svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10.6 5.1A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m3 3 18 18"/></svg>
                    <svg class="on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
                <span class="err" role="alert">{{ $errors->first('password') }}</span>
            </div>

                        <button class="btn abs in" type="submit" style="--t:570;--l:188;--w:540;--d:.55s">
                <span class="btn-label">Masuk</span>
                <svg class="spin" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><circle cx="12" cy="12" r="9" opacity=".3"/><path d="M21 12a9 9 0 0 0-9-9"/></svg>
                <svg class="check" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </button>
        </form>

        <p class="or abs in" style="--t:676;--l:321;--w:274;--d:.62s">- atau -</p>

        {{-- Tombol Moodle: tampilan saja (belum terhubung ke login Moodle) --}}
        <a class="btn btn-moodle abs in" href="{{ route('dashboard') }}" style="--t:724;--l:188;--w:540;--d:.68s">
            <img src="{{ asset('images/logo-moodle.svg') }}" alt="" width="40" height="40">
            <span>Masuk dengan Moodle</span>
        </a>

        <p class="switch abs in" style="--t:822;--l:321;--w:274;--d:.75s"><span>Belum punya akun?</span> <a href="{{ route('daftar') }}">Daftar</a></p>
    </div>
@endsection