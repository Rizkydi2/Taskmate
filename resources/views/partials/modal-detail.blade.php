{{--
    Popup Detail Tugas.
    Dibuka dengan: window.dispatchEvent(new CustomEvent('tugas-detail', { detail: dataDetail }))
--}}
<div x-data="{
        open: false,
        d: { tag: [], ubah: null },
        buka(data) { this.d = data; this.open = true; document.documentElement.style.overflow = 'hidden'; },
        tutup() { this.open = false; document.documentElement.style.overflow = ''; },
        ubah() {
            const data = this.d.ubah;
            this.tutup();
            // tunggu animasi tutup sebentar, lalu buka popup Ubah
            setTimeout(() => window.dispatchEvent(new CustomEvent('tugas-ubah', { detail: data })), 250);
        },
        warnaPrioritas() { return ({ High: 't-warn', Medium: 't-or', Low: 't-ok' })[this.d.prioritas] || ''; }
     }"
     @tugas-detail.window="buka($event.detail)"
     @keydown.escape.window="open && tutup()">

    <div class="tm-overlay" x-show="open" x-cloak
         x-transition:enter="tm-o-run" x-transition:enter-start="tm-o-from" x-transition:enter-end="tm-o-to"
         x-transition:leave="tm-o-run" x-transition:leave-start="tm-o-to" x-transition:leave-end="tm-o-from"
         @click.self="tutup()">

        <div class="tm-stage" style="max-width: 520px" x-show="open"
             x-transition:enter="tm-s-run" x-transition:enter-start="tm-s-from" x-transition:enter-end="tm-s-to"
             x-transition:leave="tm-s-run" x-transition:leave-start="tm-s-to" x-transition:leave-end="tm-s-from">

            <div class="tm-card tm-card--detail" role="dialog" aria-modal="true" aria-labelledby="tmDetailJudul">
                <button type="button" class="tm-close" @click="tutup()" aria-label="Tutup"><i class="ti ti-x"></i></button>

                <div class="tm-icon"><i class="ti ti-file-description"></i></div>
                <h2 class="tm-title" id="tmDetailJudul" x-text="d.judul"></h2>
                <p class="tm-sub" x-text="d.matkul"></p>

                <div class="tm-detail-badges">
                    <span class="chip" :class="warnaPrioritas()" x-text="'Prioritas ' + d.prioritas"></span>
                    <span class="chip" :class="d.kelas_status" x-text="d.status"></span>
                    <span class="chip t-warn" x-show="d.terlambat">Terlambat</span>
                </div>

                <div class="tm-sep"></div>

                <dl class="tm-detail-list">
                    <div class="tm-detail-row">
                        <dt>Mata kuliah</dt><dd x-text="d.matkul"></dd>
                    </div>
                    <div class="tm-detail-row">
                        <dt>Deadline (WIB)</dt><dd x-text="d.deadline + ' WIB'"></dd>
                    </div>
                    <div class="tm-detail-row">
                        <dt>Waktu selesai</dt>
                        <dd>
                            <span x-show="d.selesai" x-text="d.selesai + ' WIB'"></span>
                            <small x-show="!d.selesai">— terisi otomatis saat status Selesai</small>
                        </dd>
                    </div>
                    <div class="tm-detail-row">
                        <dt>Tag</dt>
                        <dd>
                            <template x-for="t in d.tag" :key="t"><span class="chip" style="margin:0 4px 4px 0" x-text="t"></span></template>
                            <span x-show="!d.tag.length">—</span>
                        </dd>
                    </div>
                    <div class="tm-detail-row">
                        <dt>Deskripsi</dt>
                        <dd x-text="d.deskripsi || 'Tidak ada deskripsi.'"></dd>
                    </div>
                </dl>

                <div class="tm-detail-actions">
                    <form method="POST" :action="d.toggle">
                        @csrf
                        <input type="hidden" name="_method" value="PATCH">
                        <button type="submit" class="tm-primary" x-text="d.status === 'Selesai' ? 'Kembalikan status' : 'Tandai Selesai'"></button>
                    </form>
                    <button type="button" class="tm-btn" style="min-height:46px" @click="ubah()">Ubah</button>
                    <button type="button" class="tm-btn" style="min-height:46px" @click="tutup()">Tutup</button>
                </div>

                <a class="tm-detail-link" :href="d.url">Buka halaman detail lengkap →</a>
            </div>
        </div>
    </div>
</div>