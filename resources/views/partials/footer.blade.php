<footer class="{{ $mt ?? 'mt-16' }} bg-hd text-white">
    <div class="mx-auto grid max-w-6xl gap-6 px-4 py-10 md:grid-cols-3">
        <div>
            <p class="font-head text-2xl font-bold">TaskMate</p>
            <p class="mt-2 max-w-xs text-sm opacity-80">Aplikasi manajemen tugas kuliah dengan saran AI yang tetap kamu kendalikan.</p>
        </div>
        <div class="text-sm">
            <p class="font-semibold">Jelajahi</p>
            <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 opacity-80">
                <a href="{{ route('masuk') }}">Masuk</a>
                <a href="{{ route('daftar') }}">Daftar</a>
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('tugas.index') }}">Tugas</a>
            </p>
        </div>
        <div class="text-sm opacity-80">
            <p>Zona waktu WIB (UTC+7), antarmuka Bahasa Indonesia.</p>
            <p class="mt-2">© {{ date('Y') }} TaskMate</p>
        </div>
    </div>
</footer>