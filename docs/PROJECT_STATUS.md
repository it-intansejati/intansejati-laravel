# Project Status — PT Intan Sejati Laravel

Terakhir diperbarui: 2026-11-25.

| Fase | Tahap owner | Status | Catatan |
|---|---|---|---|
| Environment & instalasi Laravel | — | Passed | Terverifikasi ulang 2026-11-25 |
| Analisis kebutuhan & arsitektur | — | Passed | Dokumen 01–17 |
| A — Finalisasi spesifikasi database | Tahap 1 | **Passed** | Spesifikasi `docs/architecture/23-final-database-specification.md`; P1–P9 disetujui owner 2026-11-25 |
| B — Database implementation | Tahap 2 | **Passed** | 35 migration (32 domain + 3 framework), 27 model, 26 factory, seeder RBAC; 60/60 test lulus |
| C — Application foundation | Tahap 3 | **Passed** | Login/logout, Super Admin CLI, RBAC Gate/Policy + data scope RFQ, activity log, security headers, layout admin responsif; 88/88 test lulus |
| D — CMS modules | Tahap 4 | **Passed** | Semua modul admin selesai: Users & Roles, Media, Pages, Menus, Produk, Manufaktur, Berita, Galeri, RFQ admin, Pesan Kontak, SEO & Redirect, Settings, Log Aktivitas, Dashboard; 253/253 test lulus |
| E — Public website | Tahap 5 | **Passed** (template) | Semua halaman publik, menu, SEO, sitemap, redirect; noindex sampai peluncuran disetujui. Konten resmi menunggu owner/migrasi; 262/262 test lulus |
| F — RFQ workflow | Tahap 6 | **Passed** (purge ditunda) | Form RFQ + kontak publik, anti-spam, lampiran privat (default O2), nomor RFQ, notifikasi; 270/270 test + 30 Integrity lulus. Purge/retensi menunggu O1/O4 |
| G — Testing & security | Tahap 6 | **Passed** (lokal) | CSP, terjemahan Indonesia, 278 test + 31 Integrity lulus. Uji CSP di browser dan header HTTPS dilakukan di staging |
| H — WordPress content migration | Tahap 7 | **Tool siap** | Importer WXR (dry run, draf, tanpa overwrite, redirect nonaktif) teruji. Menunggu file ekspor dari owner; WordPress produksi tidak disentuh |
| I — Staging deployment | Tahap 8 | **Blocked: persetujuan owner** | Checklist lengkap di `DEPLOYMENT_CHECKLIST.md`. Tidak ada akses/perubahan Plesk tanpa persetujuan |
| J — Production readiness | Tahap 9 | **Blocked: persetujuan owner** | Cutover, DNS, robots, indexing hanya dengan persetujuan tertulis |

## Ringkasan posisi (2026-11-26)
- **Selesai dan teruji lokal:** Phase A–H (sisi kode).
- **Sisa pekerjaan yang membutuhkan owner:**
  1. Persetujuan staging (Phase I) dan go-live (Phase J). Plesk/DNS tidak disentuh.
  2. File ekspor WordPress + salinan uploads untuk migrasi, lalu review redaksi/fakta.
  3. Keputusan: O1/O4 (retensi RFQ, lalu purge service), O2 (lampiran: default dipakai), O13 (settings/notifikasi), O14 (CAPTCHA), P10 (editor WYSIWYG).
  4. Isi Settings dan konten resmi (tidak ada fakta perusahaan yang dikarang).
  5. Membuat Super Admin sendiri: `php artisan app:create-super-admin`.
  6. Menentukan apakah workspace dimasukkan ke Git.
- **Risiko terbuka:**
  - CSP belum diuji di browser nyata;
  - GD tidak ada di lokal (tanpa resize/strip EXIF);
  - email sinkron (tanpa antrean);
  - pesan validasi Indonesia aktif hanya setelah `APP_LOCALE=id`.

## Phase H — migrasi WordPress (tool)
- **Selesai:** `php artisan app:import-wordpress {file} [--uploads=] [--commit]`:
  - membaca file WXR lokal; dry run default;
  - halaman/artikel/kategori/tag/SEO Yoast/gambar utama;
  - semua draf, tanpa overwrite, redirect 301 nonaktif, laporan item yang dilewati.
- **Pengujian:** 4 test (dry run, impor lengkap, impor ulang tidak menimpa, file tidak valid + XXE).
- **Menunggu:** file ekspor dari owner (rencana 09: tanpa login admin oleh tim).

## Phase G — hardening
- **Selesai:**
  - CSP same-origin di semua respons;
  - terjemahan `lang/id` lengkap (diverifikasi terhadap file bawaan framework);
  - perbaikan UX Settings (tab error otomatis terbuka);
  - checklist deploy diperbarui.
- **Pengujian:** 3 test baru (CSP di halaman publik/admin/404, kelengkapan terjemahan, pesan Indonesia).

## Phase F — form kontak dan RFQ publik
- **Selesai:**
  - form kontak (`/kontak`) dan form RFQ (`/rfq`, prefill `?produk=`): beberapa item (produk katalog atau nama bebas), lampiran, persetujuan data, halaman terima kasih dengan nomor referensi;
  - anti-spam (honeypot, waktu minimal, rate limit IP/email), hash IP berkunci per konteks;
  - nomor `RFQ-YYYY-000123` berdasarkan tahun WIB; snapshot produk/spesifikasi; lampiran diperiksa isinya dan disimpan privat;
  - email internal untuk RFQ baru, penugasan PIC, dan pesan kontak;
  - perbaikan: menu publik tanpa Alpine (sebelumnya menu mobile tidak berfungsi di halaman tanpa Livewire).
- **Pengujian:** 270 test / 2.067 assertion lulus (8 baru) + Integrity 30/30 di MariaDB (penyimpanan RFQ, `BINARY(32)`, CHECK quantity, rollback). Smoke test `/kontak` dan `/rfq` 200 dengan skrip Livewire.
- **Belum:** purge/retensi RFQ (O1/O4), CAPTCHA (O14), antrean email (butuh worker di server, Phase I).
- **Berikutnya:** Phase G (hardening: CSP, pesan validasi bahasa Indonesia, review keamanan).

## Phase E — website publik
- **Selesai:**
  - layout publik responsif: menu header (dengan sub-menu) dan footer dari modul Menu, info perusahaan dari Settings, tombol RFQ muncul otomatis setelah route RFQ ada;
  - beranda (produk unggulan, section manufaktur, berita terbaru), produk (daftar, kategori, detail dengan galeri/spesifikasi/SKU), manufaktur, berita (filter kategori, detail, terkait), galeri, halaman statis, kontak;
  - SEO head (title, description, canonical, robots, Open Graph, verifikasi Google), sitemap.xml, noindex sampai peluncuran;
  - redirect 301/302/410 untuk URL lama + hitung hit; halaman 404/410.
- **Pengujian:** 262 test / 1.973 assertion lulus (9 baru). Smoke test HTTP pada `intansejati_dev`: 10 URL (status dan header noindex sesuai).
- **Catatan:** database dev berisi konten hasil migrasi WordPress (REST API, D122–D125; laporan `docs/WORDPRESS_CONTENT_MIGRATION_REPORT.md`): 4 halaman profil, 4 produk, 6 bagian manufaktur, 3 berita, galeri, pengaturan kontak, menu, 21 redirect. Pratinjau `Bahan web` (produk/manufaktur) dan data contoh diarsipkan; galeri `Bahan web` tetap tayang. Menunggu owner: deskripsi/spesifikasi produk, konfirmasi spesifikasi mesin dan ISO, izin merek klien (O15), keputusan 410 untuk halaman demo WordPress.
- **Berikutnya:** Phase F (form kontak + RFQ publik, anti-spam, notifikasi).

## Phase D — Settings, Log Aktivitas, Dashboard (penutup Phase D)
- **Selesai:**
  - Settings: 5 kelompok, 18 key, semuanya kosong sampai diisi owner; validasi email/URL/daftar email; cache; publik vs internal; log key yang berubah;
  - Log Aktivitas: daftar hanya-baca, filter modul/pengguna/tanggal WIB, detail, ekspor CSV;
  - Dashboard: kartu tertaut ke modul, jumlah terbit/draf, 5 RFQ terbaru sesuai data scope.
- **Pengujian:** 253 test / 1.846 assertion lulus (5 baru).
- **Phase D Passed.** Berikutnya: Phase E (website publik).

## Phase D — modul SEO & Redirect
- **Selesai:**
  - halaman SEO terpusat per jenis konten: status kelengkapan, filter "belum lengkap", cari, editor inline (meta, canonical, robots, Open Graph termasuk gambar);
  - field Open Graph title/description ditambahkan ke editor SEO semua form konten;
  - redirect: daftar, cari, filter jenis/nonaktif, tambah/ubah inline, aktif/nonaktif, hapus;
  - validasi URL, deteksi duplikat dan collision hash;
  - `RedirectPolicy`, `RedirectRules`, activity log.
- **Pengujian:** 248 test / 1.790 assertion lulus (8 baru: 7 modul, 1 Integrity MariaDB untuk pencarian hash biner).
- **Belum termasuk (Phase E):** menjalankan redirect untuk pengunjung dan menghitung hit.
- **Berikutnya:** Settings (identitas perusahaan, kontak, media sosial), dengan nilai faktual menunggu owner.

## Phase D — modul Pesan Kontak
- **Selesai:**
  - inbox dengan jumlah per status, cari, filter (spam disembunyikan default), terhapus;
  - detail pesan: otomatis "dibaca" untuk pengguna yang boleh mengubah, tandai baru/dibaca/ditangani/spam, hapus;
  - pulihkan, ekspor CSV, `ContactMessagePolicy`, service `ContactMessageInbox`, activity log tanpa PII;
  - helper bersama `CsvExport`; ekspor RFQ dialihkan ke helper ini.
- **Pengujian:** 240 test / 1.694 assertion lulus (16 baru: 10 unit `CsvExport`, 6 modul).
- **Belum termasuk (Phase E/F):** form kontak publik, rate limit, honeypot, hash IP.
- **Berikutnya:** SEO & Redirect (daftar metadata SEO, redirect 301/302/410).

## Phase D — modul RFQ admin
- **Selesai:**
  - inbox RFQ dengan data scope (Sales hanya yang ditugaskan), cari, filter status, filter PIC/"belum ada PIC" (khusus `view_all`);
  - detail: data pemohon, item (snapshot produk), lampiran, riwayat aktivitas;
  - ubah status sesuai transisi (alasan wajib untuk Rejected/Cancelled), tetapkan/ganti/lepas PIC, catatan internal, catat kontak pelanggan;
  - unduh lampiran privat dan ekspor CSV, keduanya tercatat;
  - service `RfqWorkflow`, `RfqAttachmentController`.
- **Pengujian:** 224 test / 1.641 assertion lulus (9 baru).
- **Belum termasuk (Phase F):** form RFQ publik, upload lampiran (menunggu O2), notifikasi email, purge/retensi (menunggu O1/O4).
- **Berikutnya:** Pesan Kontak (inbox, detail, tandai dibaca/ditangani, hapus).

## Phase D — modul Galeri
- **Selesai:**
  - daftar galeri (sampul, jumlah gambar, status, cari, filter, terhapus);
  - form galeri: slug, deskripsi, status + waktu terbit WIB, urutan, sampul, gambar dari Media Library (urutan, keterangan, alt khusus), SEO;
  - soft delete + pulihkan, `GalleryPolicy`, activity log.
- **Pengujian:** 215 test / 1.555 assertion lulus (7 baru).
- **Berikutnya:** RFQ admin (inbox, detail, status, PIC, catatan internal, unduh lampiran, ekspor), sesuai RBAC dan data scope Sales.

## Phase D — modul Berita
- **Selesai:**
  - daftar artikel: cari, filter status/kategori/terhapus, pagination;
  - form artikel: slug, satu kategori, tag (pilih atau buat langsung), ringkasan, isi HTML tersanitasi, status + waktu terbit WIB, gambar utama, SEO, penulis otomatis;
  - halaman Kategori Artikel dan Tag dengan editor inline, soft delete, dan pulihkan;
  - `ArticlePolicy`, `ArticleCategoryPolicy`, `ArticleTagPolicy`, activity log.
- **Pengujian:** 208 test / 1.501 assertion lulus (10 baru).
- **Berikutnya:** Galeri (galeri dan item gambar).

## Phase D — modul Manufaktur
- **Selesai:**
  - daftar section (status, jumlah item, urutan, terhapus);
  - form section: slug otomatis, deskripsi, status, urutan, gambar;
  - daftar item per section;
  - form item: pindah section, deskripsi HTML tersanitasi, status, urutan, gambar dari Media Library dengan urutan dan keterangan;
  - soft delete + pulihkan section/item, `ManufacturingSectionPolicy`, `ManufacturingItemPolicy`, activity log.
- **Pengujian:** 198 test / 1.402 assertion lulus (8 baru).
- **Catatan akses:** sesuai mapping RBAC, default hanya Super Admin dan Administrator yang mengelola Manufaktur (D63).
- **Berikutnya:** Berita (artikel, kategori artikel, tag).

## Phase D — modul Kategori Produk & Produk
- **Selesai:**
  - kategori produk: daftar bertingkat (kategori dan sub-kategori, maksimal 2 level), cari, tampilan terhapus, form (slug otomatis, induk, deskripsi, status, urutan, gambar), soft delete dengan cek sub-kategori, pulihkan dengan cek induk;
  - produk: daftar dengan cari nama/slug/SKU, filter status/kategori/unggulan/terhapus;
  - form produk: slug, SKU opsional, ringkasan, deskripsi HTML tersanitasi, banyak kategori, status + waktu terbit WIB, tanda unggulan, gambar utama, galeri (tambah dari Media Library, urutan, unggulan, caption, alt khusus), spesifikasi (label/nilai/satuan, urutan), SEO;
  - `ProductPolicy` (termasuk `publish` dan `feature`), `ProductCategoryPolicy`, activity log untuk setiap perubahan.
- **Pengujian:** 190 test / 1.330 assertion lulus (17 baru: 6 kategori, 11 produk).
- **Tidak ada data produk yang diisi** (D61).
- **Berikutnya:** Manufaktur (section dan item mesin/fasilitas beserta media).

## Phase D — modul Menus
- **Selesai:**
  - daftar menu (lokasi, jumlah item, status) dan hapus menu beserta item;
  - form menu: slug otomatis, satu menu per lokasi, aktivasi dengan `menus.publish`;
  - pengelola item: tambah/ubah item ke halaman/route publik/URL aman, induk 2 level, buka di tab baru, sembunyikan item, urutan naik/turun, hapus (sub-item naik level);
  - `MenuPolicy`, `SafeLinkUrl`, `PublicRoutes`, activity log.
- **Pengujian:** 173 test / 1.191 assertion lulus (26 baru: 16 uji `SafeLinkUrl`, 10 uji modul Menus).
- **Berikutnya:** Kategori Produk dan Produk (termasuk gambar dan spesifikasi).

## Phase D — modul Pages
- **Selesai:**
  - daftar halaman: cari, filter status/terhapus, pagination;
  - form halaman: slug otomatis dari judul, validasi slug (format, unik termasuk terhapus, slug sistem dicadangkan), ringkasan, isi HTML tersanitasi, template, status + waktu terbit WIB/terjadwal, gambar utama dari Media Library;
  - field SEO dasar (khusus `seo.update`);
  - soft delete + restore;
  - activity log (created/updated/status_changed/deleted/restored, seo.updated).
- **Komponen reusable untuk modul berikutnya:** `HtmlSanitizer`, `ContentSlug`, `PublicationStatus`, trait `PicksMedia` + partial pemilih media, trait `EditsSeo` + partial field SEO.
- **Pengujian:** 147 test / 1.121 assertion lulus (29 baru: 19 uji sanitizer termasuk 16 vektor XSS, 10 uji modul Pages).
- **Keputusan owner baru:** P10 (editor WYSIWYG), tidak memblokir.
- **Berikutnya:** modul Menus (header/footer, item hierarkis ke halaman/route/URL).

## Phase D — modul Media Library
- **Selesai:**
  - halaman `/admin/media`: grid gambar, cari, filter jenis, pagination;
  - unggah hingga 10 file sekaligus dengan validasi dua lapis (D37);
  - edit alt text/caption dengan peringatan "Alt belum diisi";
  - daftar tempat media dipakai;
  - hapus dengan cek 10 referensi;
  - command `app:prune-orphan-media`;
  - `MediaPolicy` (`media.view/upload/update/delete`);
  - `storage:link` dibuat (`public/storage`).
- **Pengujian:** 118 test / 785 assertion lulus (11 test baru).
- **Risiko tersisa:** EXIF/GPS tidak dibuang dan tidak ada thumbnail/resize karena GD belum tersedia (D40).
- **Berikutnya:** modul Pages (CRUD halaman, slug reserved, publish, gambar utama dari Media, SEO dasar).

## Phase D — modul Users & Roles
- **Selesai:**
  - daftar pengguna: cari nama/email, filter role, filter status (aktif/nonaktif/terhapus), pagination;
  - tambah/ubah pengguna: validasi, kebijakan password, role;
  - aktifkan/nonaktifkan, hapus (soft), pulihkan;
  - daftar role (jumlah pengguna/permission) dan editor permission per role dengan "kembalikan ke default";
  - `UserPolicy`, `RolePolicy`, `UserAccountService` (aturan D29–D32), activity log setiap perubahan;
  - komponen Blade `x-admin.page-header` dan `x-admin.alert`.
- **Pengujian:** 107 test / 740 assertion lulus (19 test baru untuk modul ini, termasuk render semua halaman via HTTP).
- **Risiko tersisa:** pesan validasi aturan password masih bahasa Inggris (D26); belum ada uji browser manual karena akun admin dibuat owner.
- **Berikutnya:** modul Media Library (upload aman, validasi MIME/ukuran gambar, cek referensi sebelum hapus).

## Phase C — ringkasan
- **Selesai:**
  - login admin (Livewire) dengan rate limit, penolakan akun nonaktif/terhapus, regenerasi session, dan `last_login_at`;
  - logout POST yang meng-invalidasi session;
  - middleware `active` yang mengakhiri session user yang dinonaktifkan;
  - command `app:create-super-admin`;
  - Gate per permission slug (71), `RfqPolicy`, dan scope query `Rfq::visibleTo()`;
  - `ActivityLogger` (IP masked);
  - middleware security headers;
  - layout admin responsif (sidebar mobile, topbar) dan dashboard berbasis permission.
- **Pengujian:** 88 test / 657 assertion lulus. Smoke test HTTP via `php artisan serve`: `/admin/login` 200 dengan header keamanan; `/admin` sebagai tamu 302 ke login.
- **Risiko tersisa:**
  - CSP belum diterapkan (Phase G);
  - pesan validasi framework masih bahasa Inggris;
  - belum ada akun admin di `intansejati_dev`. Owner perlu menjalankan `php artisan app:create-super-admin` sendiri agar password tidak pernah melewati asisten.
- **Fase berikutnya:** Phase D modul 2 (Users & Roles), dengan aturan hanya Super Admin yang boleh memberi/mencabut role `super_admin`.

## Phase B — ringkasan
- **Selesai:**
  - migration seluruh 32 tabel domain sesuai spesifikasi 23 (FK, index, unique, CHECK, DATETIME, BINARY(32));
  - migration dijalankan di `intansejati_dev` (40 tabel: 32 domain + 8 framework);
  - 27 model Eloquent dengan relasi, cast, enum, dan morph map;
  - factory untuk semua model;
  - seeder 7 role, 71 permission, dan mapping default (206 relasi);
  - `UrlNormalizer` untuk hash redirect.
- **Pengujian:** 60 test / 531 assertion lulus. Rinciannya: Unit 4 file, Feature (SQLite) 2 file + bawaan, Integrity (MariaDB, transaksi rollback) 2 file. Rollback seluruh migration diuji di file SQLite sementara. Lihat TEST_REPORT.
- **Risiko tersisa:**
  - ekstensi PHP `gd`/`exif` tidak ada di lokal, sehingga pemrosesan gambar ditunda;
  - Administrator memakai default O12 (pending owner);
  - workspace belum memakai Git, sehingga tidak ada riwayat versi kode.
- **Keputusan owner yang masih dibutuhkan:** O1, O2, O3, O4, O8, O9, O12, O13 (DECISION_REGISTER §3). Tidak ada yang memblokir Phase C.
- **Fase berikutnya:** Phase C — authentication admin, layout, RBAC Gate/Policy, activity log, security hardening.
