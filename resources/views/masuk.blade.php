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

        {{-- Tombol Moodle: membuka popup login akun Moodle -> POST /masuk/moodle --}}
        <a class="btn btn-moodle abs in" id="openMoodleModal" href="#moodle-login" style="--t:724;--l:188;--w:540;--d:.68s">
            <img src="{{ asset('images/logo-moodle.svg') }}" alt="" width="40" height="40">
            <span>Masuk dengan Moodle</span>
        </a>

        <p class="switch abs in" style="--t:822;--l:321;--w:274;--d:.75s"><span>Belum punya akun?</span> <a href="{{ route('daftar') }}">Daftar</a></p>
    </div>

    {{-- Popup Login Moodle (terhubung ke POST /masuk/moodle tanpa mengubah layout halaman Masuk) --}}
    @php
        $bukaMoodle = $errors->has('moodle') || old('_moodle_form') === '1';
    @endphp
    <div id="moodleModal" class="mdl-overlay {{ $bukaMoodle ? 'is-open' : '' }}" role="dialog" aria-modal="true" aria-labelledby="mdlTitle" aria-hidden="{{ $bukaMoodle ? 'false' : 'true' }}">
        <div class="mdl-card">
            <button type="button" class="mdl-close" id="closeMoodleModal" aria-label="Tutup">&times;</button>

            <div class="mdl-head">
                <img src="{{ asset('images/logo-moodle.svg') }}" alt="" width="36" height="36">
                <div>
                    <h2 id="mdlTitle">Masuk dengan Moodle</h2>
                    <p>Akun mahasiswa dan tugas kuliah dari Moodle otomatis tersinkron ke TaskMate.</p>
                </div>
            </div>

            @if ($errors->has('moodle'))
                <div class="mdl-alert" role="alert">{{ $errors->first('moodle') }}</div>
            @endif

            <form method="POST" action="{{ route('moodle.login') }}" id="moodleLoginForm">
                @csrf
                <input type="hidden" name="_moodle_form" value="1">

                <div class="mdl-group">
                    <label for="moodle_username">Username Moodle</label>
                    <input id="moodle_username" name="username" type="text" value="{{ old('username') }}" placeholder="Contoh: mhs1" autocomplete="username" required>
                    @if ($errors->has('username'))
                        <span class="mdl-err">{{ $errors->first('username') }}</span>
                    @endif
                </div>

                <div class="mdl-group">
                    <label for="moodle_password">Password Moodle</label>
                    <input id="moodle_password" name="password" type="password" placeholder="Masukkan password Moodle" autocomplete="current-password" required>
                    @if (old('_moodle_form') === '1' && $errors->has('password'))
                        <span class="mdl-err">{{ $errors->first('password') }}</span>
                    @endif
                </div>

                <div class="mdl-actions">
                    <button type="button" class="mdl-cancel" id="cancelMoodleModal">Batal</button>
                    <button type="submit" class="mdl-submit" id="submitMoodleBtn">Masuk &amp; Sinkronkan</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .mdl-overlay{position:fixed;inset:0;z-index:100;display:none;place-items:center;padding:20px;background:rgba(11,16,32,.52);backdrop-filter:blur(4px)}
        .mdl-overlay.is-open{display:grid}
        .mdl-card{position:relative;width:100%;max-width:440px;padding:28px;border-radius:20px;background:#fff;box-shadow:0 24px 60px rgba(11,16,32,.25);font-family:'Rubik',sans-serif;color:#17181c}
        .mdl-close{position:absolute;top:14px;right:16px;border:0;background:transparent;font-size:26px;line-height:1;color:#6f7683;cursor:pointer;padding:4px 8px;border-radius:8px}
        .mdl-close:hover{background:#f1f4f9;color:#17181c}
        .mdl-head{display:flex;align-items:center;gap:14px;margin-bottom:18px;padding-right:24px}
        .mdl-head h2{margin:0 0 4px;font-family:'Lexend',sans-serif;font-size:20px;font-weight:700;color:#0b1020}
        .mdl-head p{margin:0;font-size:13px;line-height:1.45;color:#5c6475}
        .mdl-alert{margin-bottom:14px;padding:10px 12px;border-radius:10px;background:#fff1f1;border:1px solid #f7c6c6;color:#c93232;font-size:13px}
        .mdl-group{margin-bottom:14px}
        .mdl-group label{display:block;margin-bottom:6px;font-size:13px;font-weight:600;color:#2b3140}
        .mdl-group input{width:100%;box-sizing:border-box;padding:11px 14px;border:1.5px solid #d5dceb;border-radius:12px;font:inherit;font-size:14px;outline:none;transition:border-color .15s}
        .mdl-group input:focus{border-color:#2f6fe0}
        .mdl-err{display:block;margin-top:5px;font-size:12px;color:#c93232}
        .mdl-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px}
        .mdl-cancel,.mdl-submit{padding:11px 18px;border-radius:12px;font:inherit;font-size:14px;font-weight:600;cursor:pointer;border:0}
        .mdl-cancel{background:#eef2f8;color:#2b3140}
        .mdl-cancel:hover{background:#e2e8f2}
        .mdl-submit{background:#2f6fe0;color:#fff}
        .mdl-submit:hover{background:#245bc2}
        .mdl-submit:disabled{opacity:.65;cursor:wait}
    </style>

    <script>
        (function () {
            var modal = document.getElementById('moodleModal');
            var openBtn = document.getElementById('openMoodleModal');
            var closeBtn = document.getElementById('closeMoodleModal');
            var cancelBtn = document.getElementById('cancelMoodleModal');
            var form = document.getElementById('moodleLoginForm');
            var submitBtn = document.getElementById('submitMoodleBtn');
            var userInp = document.getElementById('moodle_username');
            if (!modal || !openBtn) return;

            function buka(e) {
                if (e) e.preventDefault();
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                if (userInp) setTimeout(function () { userInp.focus(); }, 50);
            }
            function tutup() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }

            openBtn.addEventListener('click', buka);
            if (closeBtn) closeBtn.addEventListener('click', tutup);
            if (cancelBtn) cancelBtn.addEventListener('click', tutup);
            modal.addEventListener('click', function (e) { if (e.target === modal) tutup(); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('is-open')) tutup(); });
            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Menyinkronkan…';
                });
            }
        })();
    </script>
@endsection