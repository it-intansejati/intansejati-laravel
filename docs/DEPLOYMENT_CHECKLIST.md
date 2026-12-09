# Deployment Checklist — PT Intan Sejati Laravel

Status: **Siap untuk Phase I, menunggu persetujuan owner.** Semua langkah hosting dan produksi memerlukan persetujuan owner sebelum dijalankan. Tidak ada langkah di dokumen ini yang sudah dijalankan pada server mana pun.

## Prasyarat sebelum staging (owner)
- [ ] Persetujuan owner untuk mulai staging (Phase I)
- [ ] Keputusan terbuka yang memengaruhi go-live: O1/O4 (retensi RFQ), O2 (lampiran RFQ: saat ini memakai default rekomendasi), O13 (daftar settings/notifikasi), O14 (CAPTCHA), P10 (editor WYSIWYG)
- [ ] Workspace dimasukkan ke Git (saat ini belum ada riwayat versi), atau metode rilis lain disepakati

## Staging (`staging.intansejati.co.id`) — Phase I
### Server
- [ ] Validasi paket Exabytes: PHP 8.3, ekstensi pdo_mysql, mbstring, openssl, fileinfo, intl, bcmath, **zip** (wajib untuk pemeriksaan DOCX/XLSX lampiran RFQ), curl; gd/imagick untuk gambar (D40)
- [ ] Validasi MariaDB 10.11 dan hak user database (CREATE, ALTER, INDEX, REFERENCES)
- [ ] Aplikasi di luar folder WordPress; document root → `public/`
- [ ] `storage/` dan `bootstrap/cache/` writable; `php artisan storage:link` untuk disk public (bila Plesk tidak mengizinkan symlink, siapkan alternatif sebelum go-live)
- [ ] Disk privat `rfq_private` (`storage/app/private/rfq`) tidak dapat diakses dari web
- [ ] Cron `* * * * * php artisan schedule:run` (bila dibutuhkan); queue worker hanya bila email dipindah ke antrean (saat ini email dikirim sinkron, D112)

### `.env` staging (dibuat di server, tidak di-commit, tidak dicatat di dokumentasi)
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`
- [ ] `APP_KEY` baru khusus staging (hash IP RFQ/kontak diturunkan dari kunci ini, D106)
- [ ] **`APP_LOCALE=id`** agar pesan validasi berbahasa Indonesia (D114; file `lang/id` sudah tersedia)
- [ ] `SESSION_SECURE_COOKIE=true`; pertimbangkan `SESSION_ENCRYPT=true`
- [ ] `MAIL_*` SMTP yang valid; uji kirim (D112)
- [ ] `CACHE_STORE`/`SESSION_DRIVER`/`QUEUE_CONNECTION` sesuai kemampuan hosting (default `database`)

### Database dan data awal
- [ ] Backup sebelum migrasi; `php artisan migrate --force` hanya setelah persetujuan
- [ ] `php artisan db:seed --force` (hanya role & permission). **Jangan** menjalankan `DemoContentSeeder` atau `BahanWebContentSeeder` (khusus pratinjau lokal, D120/D121; keduanya menolak berjalan di luar `local`/`intansejati_dev`)
- [ ] Super Admin pertama dibuat **oleh owner** lewat `php artisan app:create-super-admin` (password tidak dibagikan)
- [ ] Isi Settings (identitas perusahaan, kontak, media sosial, email notifikasi) oleh owner/admin; `seo_allow_indexing` tetap **mati** di staging

### Konten (Phase H)
- [x] Audit konten WordPress dan importer REST API (`app:import-wordpress-site`) diuji di dev (D122–D125, `docs/WORDPRESS_CONTENT_MIGRATION_REPORT.md`). WXR owner terpotong; tidak dipakai
- [ ] Staging: `php artisan app:import-wordpress-site --fetch` (tambah `--ca-bundle=` bila PHP tidak punya CA bundle), dry run, lalu `--commit` (draf + redirect nonaktif)
- [ ] Review redaksi dan verifikasi fakta oleh owner: deskripsi/spesifikasi produk, spesifikasi mesin, ISO 9001:2015, kantor pemasaran (laporan §12)
- [ ] Terbitkan konten yang disetujui; aktifkan redirect terkait; buat 410 untuk URL yang tidak dipertahankan

### Optimasi dan verifikasi
- [ ] `php artisan config:cache`, `route:cache`, `view:cache`; `npm run build` (atau unggah `public/build`)
- [ ] `php artisan app:prune-orphan-media` (laporan) terjadwal; `--force` hanya setelah laporan ditinjau
- [ ] **CSP di browser nyata** (D113): login admin, semua form Livewire (upload media, pemilih media, form produk/RFQ/kontak), menu publik. Periksa console browser untuk pelanggaran CSP
- [ ] Smoke test: login admin, CMS per modul, submit RFQ dan kontak (email terkirim), unduh lampiran RFQ, data scope Sales/Sales Manager, redirect, sitemap
- [ ] Header keamanan (CSP, HSTS di HTTPS, X-Frame-Options, noindex) dan performa
- [ ] Backup database dan file staging terjadwal

## Produksi — Phase J
- [ ] Persetujuan go-live tertulis dari owner
- [ ] Backup WordPress lama (file + database), disimpan terpisah
- [ ] Rencana cutover dan rollback disetujui (WordPress lama tetap utuh sampai cutover berhasil)
- [ ] Redirect 301/410 dari URL WordPress lama terverifikasi (aktif, tanpa loop)
- [ ] `seo_allow_indexing` dinyalakan **setelah** cutover disetujui (D95)
- [ ] `public/robots.txt` diperbarui untuk produksi (mis. `Disallow: /admin`, baris `Sitemap: https://…/sitemap.xml`) (D102)
- [ ] Verifikasi DNS, SSL, login admin, RFQ, kontak, email setelah cutover
- [ ] Daftarkan sitemap di Google Search Console (kode verifikasi lewat Settings)
- [ ] Monitoring error dan spam pasca peluncuran (pertimbangkan O14 CAPTCHA bila spam muncul)
