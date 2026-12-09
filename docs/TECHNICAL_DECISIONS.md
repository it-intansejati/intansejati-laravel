# Keputusan Teknis — Intan Sejati Klaten

## Stack target
- Laravel 13
- PHP 8.3.28
- Blade
- Livewire
- Tailwind CSS v4
- Alpine.js hanya jika diperlukan
- Vite
- MariaDB 10.11
- Git
- GitHub Private
- Exabytes Shared Hosting dengan Plesk

## Environment pengembangan lokal
- PHP: `C:\php8.3\php.exe`
- PHP ini aktif dengan `pdo_mysql`, `curl`, dan `zip`.
- MariaDB service: `MariaDB-IntanSejati-Dev`
- Bind: `127.0.0.1`
- Port: `3307`
- Database: `intansejati_dev`
- User aplikasi: `intansejati_app`
- Data directory: `C:\MariaDB-IntanSejati-Dev\data`

## Batas keamanan database
- Jangan mengakses atau menggunakan `MYSQL_FINAPP`.
- Jangan mengubah service, port, konfigurasi, atau data directory Fingerspot.
- Simpan credential lokal di luar source code atau environment yang tidak di-commit.

## Sumber referensi
Dokumen awal proyek dipertahankan sebagai `PLANING`. Dokumen ini merangkum keputusan teknis yang telah disetujui dan dapat dikembangkan pada fase selanjutnya.

## Tahap saat ini
Fase 1A environment preparation telah selesai. Pembuatan Laravel, migration, dan database schema belum dilakukan.

## Status Phase 2 — Laravel Foundation

- Laravel: 13.44.1
- Livewire: 4.4.10
- Tailwind CSS: 4.3.5
- Vite: 8.3.8
- PHP: 8.3.28
- Composer: 2.8.12
- Node.js: 24.11.1
- npm: 11.18.0
- `.env` lokal menggunakan driver `mysql`, host `127.0.0.1`, port `3307`, dan database `intansejati_dev`.
- Password aplikasi diambil dari credential DPAPI luar workspace dan tidak dicatat dalam dokumentasi.
- `npm run build` berhasil.
- Koneksi Laravel ke MariaDB berhasil dengan hasil query `1`.
- Migration pada MariaDB belum dijalankan.
- Belum ada tabel database atau fitur website yang dibuat.
