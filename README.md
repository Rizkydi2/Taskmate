# TaskMate

Aplikasi web manajemen tugas kuliah dengan bantuan AI. Mahasiswa mencatat tugas, memantau status pengerjaan, dan mendapat saran tag serta prioritas otomatis. Dibangun dengan **Laravel (PHP)** dan mengikuti dokumen SRS dan SDD proyek.

> **Status:** tahap pengembangan awal. Repositori saat ini berisi kerangka Laravel; fitur di bawah adalah target versi 1.0 sesuai SDD.

## Fitur

| Kode | Fitur | Ringkasan |
|---|---|---|
| FR-01 | Akun dan sesi | Registrasi, login, logout, sesi berakhir setelah 30 menit tidak aktif |
| FR-02 | Kelola tugas | Tambah, lihat, ubah, hapus tugas (judul, mata kuliah, deadline, prioritas, deskripsi, tag) |
| FR-03 | Status tugas | Belum Dikerjakan, Sedang Dikerjakan, Selesai. Waktu selesai terisi otomatis |
| FR-04 | Label Terlambat | Tampil otomatis bila deadline lewat dan status belum Selesai (bukan status tersimpan) |
| FR-05 | Filter dan urutan | Filter deadline, status, mata kuliah, prioritas (digabung AND) dan pengurutan |
| FR-06 | Dashboard | 7 kartu ringkasan tugas dan Ringkasan Mingguan AI |
| FR-07 | Bantuan AI | Auto-tag, rekomendasi prioritas, ringkasan mingguan. Hasil ditinjau dulu: Terima, Edit, atau Tolak |
| FR-08 | Log AI (Admin) | Metadata setiap pemanggilan AI, tanpa isi tugas, password, atau API key |

**Cara kerja bantuan AI**
- Saran AI hanya mengisi form. Data baru tersimpan setelah tombol **Simpan** ditekan.
- Panel saran diberi label sumber **AI** atau **Fallback**.
- Bila API AI gagal, timeout (10 detik), atau responsnya tidak valid, sistem memakai saran rule-based dalam 1 detik:
  - tag diambil dari nama mata kuliah;
  - prioritas dari sisa waktu: 2 hari atau kurang atau terlambat = High, 3 sampai 7 hari = Medium, lebih dari 7 hari = Low.
- Hanya data minimal yang dikirim ke layanan AI, bukan isi lengkap tugas.

## Peran pengguna

- **Pengguna:** mengelola tugas milik sendiri, dashboard, dan saran AI.
- **Admin:** hanya melihat Log AI. Pengguna biasa yang membuka halaman admin mendapat 403, begitu juga admin yang membuka Dashboard atau Tugas.

## Teknologi

- PHP ^8.1 dan Laravel ^10.10 (menurut `composer.json` saat ini)
- Laravel Sanctum, Blade, Vite
- MySQL (bawaan `.env.example`)
- Layanan API LLM eksternal lewat HTTPS, diisolasi di balik antarmuka `LlmClientInterface`

> SDD menargetkan PHP 8.2 atau lebih baru dan Laravel 11/12. Samakan versi di `composer.json` bila tim memutuskan untuk upgrade.

## Prasyarat

- PHP 8.1 atau lebih baru dengan ekstensi umum Laravel
- Composer
- Node.js dan npm
- MySQL 8.0 atau lebih baru

## Instalasi

```bash
git clone https://github.com/Rizkydi2/Taskmate.git
cd Taskmate

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Buat database kosong (misalnya `taskmate`), lalu atur `.env`:

```env
APP_NAME=TaskMate
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=taskmate
DB_USERNAME=root
DB_PASSWORD=

SESSION_LIFETIME=30
LLM_API_KEY=isi_api_key_anda
```

Lanjutkan migrasi dan jalankan aplikasi:

```bash
php artisan migrate
npm run dev          # terminal 1
php artisan serve    # terminal 2
```

Buka http://localhost:8000.

Untuk build produksi: `npm run build`.

**Catatan keamanan:** jangan commit file `.env`. `LLM_API_KEY` hanya dipakai di sisi server dan tidak boleh sampai ke browser.

## Pengujian

```bash
php artisan test
```

## Struktur proyek

```text
app/            kode aplikasi (Models, Http, Providers)
database/       migrasi dan seeder
resources/      view Blade, CSS, JS
routes/         definisi route
tests/          pengujian Feature dan Unit
```

Struktur target di SDD (belum semuanya ada): `app/Services/` untuk `AiOrchestratorService`, `ExternalLlmAdapter`, dan `AiLogService`; `resources/views/` untuk `auth/`, `dashboard/`, `tasks/`, dan `admin/ai-logs/`.

## Dokumentasi

Dokumen SRS, SDD, dan wireframe tersedia di [Taskmate - Google Drive](https://drive.google.com/drive/folders/1C9TeA6jYObzcj9UjceuNaEA6txVkjkyE).

## Tim

Proyek mata kuliah, Universitas Bakrie.

- Muhammad Rifky Balweel
- Rizky Adinugraha Imansyah
- Adrian Sultan Taher

## Lisensi

Kerangka Laravel berlisensi [MIT](https://opensource.org/licenses/MIT).
