{{-- Butuh state Alpine `hapusUrl` pada elemen induk: x-data="{ hapusUrl: null }" --}}
<div x-show="hapusUrl" x-cloak @keydown.escape.window="hapusUrl = null"
     class="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4">
    <div class="card w-full max-w-sm" @click.outside="hapusUrl = null">
        <h3 class="font-bold">Hapus tugas ini?</h3>
        <p class="mt-1 text-sm text-mu">Tindakan ini tidak dapat dibatalkan.</p>
        <form method="POST" :action="hapusUrl" class="mt-4 flex justify-end gap-2">
            @csrf
            @method('DELETE')
            <button type="button" class="btn" @click="hapusUrl = null">Batal</button>
            <button type="submit" class="btn bp">Hapus</button>
        </form>
    </div>
</div>