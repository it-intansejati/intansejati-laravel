# PROJECT SETUP — PT Intan Sejati Klaten

## Persyaratan lokal
- PHP 8.3.28
- Composer 2.8.12
- Node.js 24.11.1
- npm 11.18.0
- Git 2.52.0.windows.1
- MariaDB 10.11.15

## Instalasi dependency
```powershell
composer install
npm install
```

## Konfigurasi lingkungan
Salin `.env.example` ke `.env` jika `.env` belum tersedia, lalu gunakan konfigurasi lokal berikut:

- `DB_CONNECTION=mysql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=3307`
- `DB_DATABASE=intansejati_dev`
- `DB_USERNAME=intansejati_app`

Password aplikasi disimpan aman pada credential DPAPI Windows di luar workspace. Jangan menyalin atau mencatat password ke source code atau dokumentasi.

## Menjalankan aplikasi
```powershell
php artisan key:generate
php artisan config:clear
php artisan serve
npm run dev
```

## Build produksi frontend
```powershell
npm run build
```

## Pemeriksaan koneksi database
```powershell
php artisan tinker --execute="echo DB::select('SELECT 1 AS connection_ok')[0]->connection_ok;"
```

## Peringatan Composer Setup

Jangan menjalankan `composer run setup` pada tahap ini. Script Composer `setup` menjalankan `php artisan migrate --force`, sehingga dapat mengubah skema atau data database.

Script baru hanya boleh dijalankan setelah rancangan migration disetujui dan dalam konteks database yang telah diverifikasi. Tidak ada migration yang dijalankan sebagai bagian fondasi Phase 2.

## Status database (diperbarui 2026-11-25, Phase B)
- Migration dijalankan pada `intansejati_dev`: 32 tabel domain + 8 tabel framework Laravel.
- Data referensi: `php artisan db:seed` (7 role, 71 permission). Seeder tidak membuat user atau konten.
- Belum ada akun admin. Buat Super Admin pertama (sekali saja) dengan:
  ```powershell
  php artisan app:create-super-admin --name="Nama Lengkap" --email="email@domain"
  ```
  Password diminta lewat prompt tersembunyi (dua kali): minimal 12 karakter dengan huruf besar-kecil, angka, dan simbol. Password tidak pernah ditampilkan atau dicatat. Untuk otomatisasi server, gunakan `--password-env=NAMA_VARIABEL` dan `--no-interaction`.
- Panel admin: `http://127.0.0.1:8000/admin` (setelah `php artisan serve` dan `npm run build`/`npm run dev`).
- Jangan menjalankan `migrate:fresh`, `migrate:reset`, atau rollback penuh pada `intansejati_dev` tanpa persetujuan owner.

## Menjalankan test
```powershell
php artisan test                         # semua suite
php artisan test --testsuite=Unit,Feature   # tanpa MariaDB (SQLite in-memory)
php artisan test --testsuite=Integrity      # MariaDB intansejati_dev, setiap test di-rollback
```
Suite Integrity menolak berjalan bila database bukan `intansejati_dev` dan tidak pernah melakukan migrate/wipe.
