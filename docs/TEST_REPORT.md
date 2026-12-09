# Test Report — PT Intan Sejati Laravel

Hanya hasil yang benar-benar dijalankan yang dicatat di sini.

## 2026-11-27 — Partner Kami (D127)
**`php artisan test`: PASS — 301 test, 2.270 assertion.**

| File | Cakupan |
|---|---|
| `Feature/Admin/HomePartnersTest` (7) | Section tersembunyi sampai ada logo. Menu + halaman untuk Content Editor; Viewer dan Sales 403. Tambah, hapus, urutkan logo, sub judul, nama partner sebagai alt → tampil di beranda sesuai urutan, log aktivitas. Simpan tanpa perubahan tidak menulis ulang. Validasi: judul wajib, tiap kolom logo wajib berisi gambar yang ada. Upload logo masuk Media Library, tampil di beranda, tercatat sebagai pemakaian dan tidak bisa dihapus. Pilih logo dari Media Library |

Belum diuji di browser: gerak otomatis strip logo, geser dengan mouse/jari, fade tepi kiri-kanan.

## 2026-11-26 — Card Unggulan (D126), URL media per host, tampilan publik
**`php artisan test`: PASS — 294 test, 2.235 assertion.**

| File | Cakupan |
|---|---|
| `Feature/Admin/HomeAdvantagesTest` (8) | Beranda menampilkan teks awal sebelum disimpan. Menu + halaman untuk Content Editor; Viewer dan Sales 403. Ubah judul/sub judul, hapus, tambah, urutkan card, simpan → tampil di beranda, satu baris settings, log aktivitas. Simpan tanpa perubahan tidak menulis ulang. Validasi wajib (judul, judul/isi card, media tidak ada). Upload gambar card masuk Media Library, tampil di beranda, tercatat sebagai pemakaian dan tidak bisa dihapus. Pilih dan lepas gambar dari Media Library. Section disembunyikan bila tidak ada card |
| `Feature/Admin/MediaLibraryTest` (+1) | URL media disk `public` mengikuti host request (localhost, 127.0.0.1, 192.168.1.57) |

**Smoke test (`artisan serve`, `intansejati_dev`):** `/` → 200 dan memuat section Keunggulan; `/admin/home-advantages` tanpa login → 302 ke login.

**Belum diuji:** tampilan admin dan beranda di browser nyata, unggah gambar lewat browser.

## 2026-11-26 — Migrasi konten WordPress (importer REST API)
**`php artisan test`: PASS — 285 test, 2.190 assertion.**

| File | Cakupan |
|---|---|
| `Feature/WordPressSiteImportTest` (7) | Dry run: tidak ada data/file mapping, semua item berstatus DISCOVERED/SKIPPED/NEEDS OWNER REVIEW, log ditulis. Commit `--publish`: halaman terbit tanpa shortcode/gambar/script, koreksi ejaan; produk + kategori + 2 gambar ukuran penuh, 0 spesifikasi; item manufaktur dari butir sumber + gambar; artikel dengan tanggal asli + galeri foto beserta keterangan; pengaturan dari judul/footer; redirect 301 aktif, halaman demo tanpa redirect; menu bertingkat. Rerun tanpa duplikat. Slug milik record lain tidak ditimpa (FAILED). Mode default: draf, redirect nonaktif, pengaturan yang sudah diisi tidak ditimpa. Item menu lama dinonaktifkan, bukan dihapus. Fetch hanya GET, file 404 dicatat gagal. Command default dry run |
| `Feature/SecurityHardeningTest` | Test CSP tidak lagi gagal saat `npm run dev` berjalan (hot file diarahkan ke file yang tidak ada) |

**Smoke test (`artisan serve`, `intansejati_dev`):** 27 URL publik (beranda, 4 halaman profil, produk + kategori + 4 detail, manufaktur + 6 bagian, berita + 3 artikel, galeri, kontak, RFQ, sitemap) → 200; 75/75 gambar → 200; `/buku-majalah/`, `/post-2/`, `/hubungi-kami/`, `/mesin-cetak-tercanggih/`, `/tentang-pt-intan-sejati-klaten-2/` → 301 ke URL baru; `/sample-page/` → 404.

**Belum diuji:** tampilan visual dan responsif di browser nyata.

## 2026-11-26 — Phase G (hardening) dan Phase H (tool migrasi)
**`php artisan test`: PASS — 278 test, 2.135 assertion** (Unit + Feature SQLite + Integrity MariaDB 31 test).

| File | Cakupan |
|---|---|
| `Feature/SecurityHardeningTest` (3) | CSP identik di `/`, `/kontak`, `/rfq`, `/admin/login`, 404, dan dashboard admin; direktif wajib ada; tanpa host pihak ketiga/wildcard. `lang/id/validation.php` memuat semua key (dan sub-key) file bawaan framework. Dengan locale `id`: pesan email/required berbahasa Indonesia; Settings berpindah ke tab Perusahaan dan menampilkan "Email umum harus berupa alamat email yang valid." |
| `Feature/WordPressImportTest` (4) | Dry run tanpa perubahan data. `--commit`: halaman + artikel draf, tanggal asli, paragraf dari teks klasik, script/komentar blok/shortcode dibuang, kategori + tag, SEO Yoast, gambar utama dari folder uploads lewat Media Library, halaman demo dan slug sistem dilewati, post di trash dilewati, 2 redirect 301 nonaktif, log impor, halaman draf tetap 404. Impor ulang tidak menimpa konten yang ada dan tidak menggandakan. File bukan XML / tidak ada → gagal; entitas eksternal (XXE) tidak membaca file lokal |

**Belum diuji (butuh lingkungan staging):** CSP di browser nyata, HSTS di HTTPS, pengiriman email SMTP, kinerja di hosting.

## 2026-11-26 — Phase F: form kontak dan RFQ publik
**`php artisan test`: PASS — 270 test, 2.067 assertion. `--testsuite=Integrity`: PASS — 30 test (MariaDB `intansejati_dev`, rollback terverifikasi: tabel RFQ 0 baris sesudahnya).**

| File | Cakupan |
|---|---|
| `Feature/Site/PublicFormsTest` (8) | Kontak: tersimpan status `new` + hash IP 32 byte (berbeda dari kunci RFQ) + email ke penerima Settings. Validasi wajib/persetujuan; honeypot dan isi terlalu cepat ditolak tanpa data/email; pesan ke-6 dari email yang sama dalam 1 jam ditolak. RFQ: prefill produk, 2 item (katalog + bebas), snapshot nama/SKU/spesifikasi, jumlah desimal, 2 lampiran (nama aman tanpa `../`, MIME terdeteksi, checksum, path `Y/m`), aktivitas created + 2 attachment_uploaded, email ke Sales Manager aktif + Settings (bukan yang nonaktif), halaman terima kasih sekali pakai. Tahun WIB: 23:59 → 2026, 00:00 → 2027 tanpa reset nomor. Validasi item (produk/nama, jumlah > 0, produk draf, tanggal lampau), `.exe` ditolak, PDF palsu dan PNG berisi PDF ditolak; tidak ada RFQ/file/email. DOCX asli diterima, ZIP biasa bernama `.docx` dan DOCX bernama `.xlsx` ditolak. Email PIC sekali per penugasan. `IpHasher` deterministik, berbeda per konteks, bukan SHA-256 polos, IP tidak valid → null |
| `Integrity/ConstraintBehaviourTest` (+1) | Di MariaDB: submit RFQ menyimpan nomor final, `ip_hash` biner, quantity `12.345`, aktivitas `created`; quantity 0 ditolak CHECK dan seluruh submit di-rollback |
| `Feature/Site/PublicWebsiteTest` | Kasus menu diperbarui: item ke `rfq.create` tampil; route di luar allowlist tidak tampil |

### Smoke test HTTP (`intansejati_dev`)
| URL | Hasil |
|---|---|
| `/kontak`, `/rfq` | 200, skrip Livewire dimuat |
| `/` | 200, tanpa skrip Livewire (menu tanpa JavaScript) |

## 2026-11-25 — Phase E: website publik
**`php artisan test`: PASS — 262 test, 1.973 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Site/PublicWebsiteTest` (9) | DB kosong: semua halaman 200 dengan header + meta noindex, `/up` 200, teks kontak cadangan. Halaman: terbit tampil; draf, terjadwal, terhapus, beda huruf besar 404. HTML berbahaya di DB dibersihkan saat tampil. Produk: kategori/sub-kategori terbit, kategori draf dan sub-kategori berinduk draf 404, produk draf/kategori tidak terkait 404, spesifikasi/SKU/alt gambar, canonical ke kategori utama. Manufaktur/berita/galeri: hanya terbit, filter kategori berita, artikel terjadwal atau berkategori terhapus 404. Menu: hanya item aktif yang dapat di-resolve, `noopener`, menu nonaktif hilang. SEO: title/description/OG/robots dari metadata, settings tampil, tanpa header noindex setelah indexing diizinkan. Redirect: 301 dengan/tanpa trailing slash + hit, query 302 ke luar, query berbeda 404, 410, nonaktif 404, POST 405, slug lama di bawah `/produk/…` dialihkan, `/admin/…` tidak pernah dialihkan. Sitemap: terbit masuk, noindex dan draf tidak |
| `Feature/ExampleTest`, `Feature/Admin/AuthenticationTest` | Disesuaikan: beranda memakai database; GET logout = 404 dan pengguna tetap login (D104) |

### Smoke test HTTP (`php artisan serve`, database `intansejati_dev`)
| URL | Hasil |
|---|---|
| `/`, `/produk`, `/manufaktur`, `/berita`, `/galeri`, `/kontak`, `/sitemap.xml` | 200, `X-Robots-Tag: noindex, nofollow` |
| `/up` | 200 |
| `/tidak-ada` | 404 |
| `/admin/login` | 200, noindex |

## 2026-11-25 — Phase D: Settings, Log Aktivitas, Dashboard
**`php artisan test`: PASS — 253 test, 1.846 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/SettingsActivityLogDashboardTest` (5) | Settings: awal kosong/false; email, URL `javascript:`, dan daftar email salah ditolak tanpa menyimpan; simpan 4 nilai (daftar email dinormalisasi, bool), baris berisi kelompok/publik/updated_by, nilai internal tidak masuk `publicValues()`, log key; simpan ulang "tidak ada perubahan"; key tak dikenal diabaikan. Tanpa `settings.view` 403; `settings.view` saja tidak bisa menyimpan. Log aktivitas: filter modul, sistem/tamu, rentang tanggal WIB (23:30 vs 00:30 WIB), detail; Content Editor/Marketing/Sales Manager 403. Ekspor log + log ekspor; tanpa izin ekspor 403. Dashboard: Sales hanya melihat RFQ miliknya, tanpa kartu "tanpa PIC"; Sales Manager melihat semua + tautan filter; Marketing melihat kartu produk tanpa daftar RFQ |

## 2026-11-25 — Phase D modul SEO & Redirect
**`php artisan test`: PASS — 248 test, 1.790 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/SeoAndRedirectManagementTest` (7) | Halaman SEO untuk Marketing, ganti jenis konten, Content Editor 403. Marketing (tanpa `pages.*`) mengisi SEO halaman termasuk OG title/description/gambar dan robots + log; filter belum lengkap; canonical `javascript:` ditolak. `seo.view` saja tidak bisa mengedit (403); form halaman menyimpan OG title. Redirect: dibuat (trim, hash, method GET, log); `%2D` dianggap duplikat, beda huruf besar/kecil path tidak. Ditolak: path tanpa `/`, `//host`, URL absolut, `/admin/...`, `/livewire/...`, beranda, `#`, spasi; tujuan `javascript:`, `//host`, sama dengan asal, `#`, kosong untuk 301. 410 menyimpan tujuan null. Collision hash ditolak tanpa menimpa. Edit + log field, nonaktifkan + filter, hapus + log, Marketing 403 |
| `Integrity/ConstraintBehaviourTest` (+1) | Di MariaDB: pencarian duplikat redirect lewat hash `BINARY(32)` menemukan URL setara (`%42` = `B`), membedakan huruf besar/kecil path, dan mengabaikan baris yang sedang diedit |

## 2026-11-25 — Phase D modul Pesan Kontak
**`php artisan test`: PASS — 240 test, 1.694 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Unit/CsvExportTest` (10) | Prefiks untuk sel diawali `=`, `+`, `-`, `@`, tab, CR; teks biasa, email, `=` di tengah, dan string kosong tidak diubah |
| `Feature/Admin/ContactMessageManagementTest` (6) | Administrator bisa membuka inbox dan detail; Content Editor/Marketing/Sales/Sales Manager 403. Membuka pesan baru: pengguna lihat-saja tidak mengubah status, Administrator menandai dibaca dan log berisi from/to tanpa email. Ditangani mencatat penangan + waktu, pindah ke spam mengosongkannya, status tak dikenal 422. Tanpa update/delete/export → 403. Spam tersembunyi default, filter spam, cari, hapus (detail 404), pulihkan + log. Ekspor: prefiks formula, isi pesan ada, spam tidak ikut, log jumlah |

## 2026-11-25 — Phase D modul RFQ admin
**`php artisan test`: PASS — 224 test, 1.641 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/RfqManagementTest` (9) | Data scope: Sales Manager melihat semua termasuk tanpa PIC (filter "belum ada PIC"); Sales hanya RFQ miliknya, filter PIC diabaikan, detail RFQ orang lain 403; Content Editor/Marketing 403. Transisi: New→Quoted ditolak, jalur lengkap sampai Closed dengan old/new/aktor/catatan, Closed tidak bisa berubah; Rejected tanpa alasan ditolak. Sales mengubah status RFQ miliknya, tidak bisa assign (403), setelah di-reassign request berikutnya 404 dan detail 403. PIC: tetapkan, ganti, lepas, Content Editor dan user nonaktif ditolak, timeline menampilkan nama. Catatan internal: tidak berubah → tanpa aktivitas, berubah → aktivitas tanpa isi; tanpa `view_internal` catatan tidak tampil dan simpan 403. Kontak pelanggan tercatat; tanpa `update_status` 403. Lampiran: unduh sebagai file dengan `nosniff` + aktivitas, lampiran RFQ lain 404, Sales tanpa izin 403, purged 410, file hilang 404, tamu dialihkan ke login. Ekspor: formula diberi prefiks, catatan internal tidak ikut, aktivitas `exported` per RFQ + activity log, filter status berlaku, Sales 403 |

## 2026-11-25 — Phase D modul Galeri
**`php artisan test`: PASS — 215 test, 1.555 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/GalleryManagementTest` (7) | Render index/create/edit (Content Editor), Sales 403; buat galeri: slug, sampul, gambar duplikat diabaikan, urutan, keterangan dan alt, log; edit sinkron gambar (baris lama diperbarui di tempat), simpan tanpa perubahan tidak mencatat log; terbit terjadwal WIB → UTC dan tidak live + log, tanpa `galleries.publish` 403; slug terhapus tetap dicadangkan, media ganda dan media tidak ada ditolak, clear pseudo-properti 403, pemilih gambar OG tanpa `seo.update` 403; SEO tersimpan untuk Marketing; filter status/cari, soft delete (edit 404), pulihkan + log |

## 2026-11-25 — Phase D modul Berita
**`php artisan test`: PASS — 208 test, 1.501 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/ArticleManagementTest` (10) | Render 5 halaman (Content Editor), Sales 403; buat artikel: slug, kategori, tag inline (nama yang ada dipilih ulang, tag baru + log), isi disanitasi (`javascript:` dan script dibuang), penulis, log; validasi isi/kategori wajib, kategori nonaktif dan tag terhapus ditolak, isi kosong setelah sanitasi ditolak, tag inline dengan nama tag terhapus atau tanpa huruf/angka ditolak; kategori nonaktif tetap valid untuk artikel lamanya; terbit terjadwal WIB → UTC dan tidak live, tanpa `articles.publish` 403; tautan tag terhapus dipertahankan + log `tags`; SEO hanya tersimpan dengan `seo.update`; kategori inline: buat/ubah, slug unik, hapus ditolak bila dipakai, artikel di kategori terhapus tidak bisa dipulihkan; tag inline: buat, ganti nama tanpa mengubah slug, soft delete dengan pivot tetap, pulihkan; Viewer dengan `articles.view` saja tidak bisa edit/hapus/membuat tag/mengubah kategori |

## 2026-11-25 — Phase D modul Manufaktur
**`php artisan test`: PASS — 198 test, 1.402 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/ManufacturingManagementTest` (8) | Render 6 halaman (Administrator); Marketing dan Content Editor 403; buat section + slug + gambar + log; tanpa `manufacturing.publish` perubahan status section/item dan item baru berstatus terbit → 403; section ber-item tidak bisa dihapus, section terhapus → halaman item dan edit item 404, pulihkan + log; buat item: urutan default, deskripsi disanitasi (img onerror dibuang), gambar duplikat diabaikan, urutan dan keterangan, log; pindah ke section lain (section terhapus ditolak), sinkron gambar, simpan tanpa perubahan tidak mencatat log; slug item terhapus tetap dicadangkan, media ganda ditolak, clear pseudo-properti 403; hapus/pulihkan item hanya dalam section-nya (item section lain 404), edit item terhapus 404 |

## 2026-11-25 — Phase D modul Kategori Produk & Produk
**`php artisan test`: PASS — 190 test, 1.330 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/ProductCategoryManagementTest` (6) | Render index/create/edit (Marketing); Content Editor 403, Viewer edit 403; buat kategori + slug otomatis + gambar + log, sub-kategori; slug regex/unik termasuk terhapus; batas 2 level (induk sub-kategori/terhapus ditolak, kategori ber-anak tidak bisa jadi anak, induk diri sendiri ditolak); hapus ditolak bila ada sub-kategori, pulihkan ditolak bila induk terhapus, log hapus/pulih; daftar terhapus dan pencarian |
| `Feature/Admin/ProductManagementTest` (11) | Render index/create/edit (Marketing), Content Editor 403; buat produk lengkap: SKU di-trim, deskripsi disanitasi, 2 kategori, galeri (duplikat diabaikan, urutan, unggulan, caption), 2 spesifikasi, created_by, log; slug/SKU produk terhapus tetap dicadangkan, kategori terhapus ditolak, baris spesifikasi kosong ditolak; tanpa `products.publish`/`products.feature` → 403; terbit terjadwal WIB 09:00 → UTC 02:00 + log status/unggulan, tidak masuk scope `published`; edit sinkron galeri (baris lama diperbarui di tempat) dan spesifikasi, simpan tanpa perubahan tidak mencatat log; tautan ke kategori terhapus dipertahankan; manipulasi galeri dari browser (clear pseudo-properti 403, dua unggulan, media ganda) ditolak; SEO tersimpan; filter SKU/kategori/unggulan, soft delete (edit 404), pulihkan + log; Viewer dengan `products.view` saja tidak bisa menghapus/mengedit |

## 2026-11-25 — Phase D modul Menus
**`php artisan test`: PASS — 173 test, 1.191 assertion.**

| File | Cakupan |
|---|---|
| `Unit/SafeLinkUrlTest` (16) | Diterima: path relatif, query, anchor, http/https. Ditolak: `javascript:` (termasuk huruf besar dan sisipan tab), `data:`, `//host`, `/\host`, ftp, mailto, kata tanpa `/`, `#` kosong, spasi |
| `Feature/Admin/MenuManagementTest` (10) | Render 4 halaman (Content Editor), Marketing 403; buat menu + slug + log, lokasi ganda ditolak; aktivasi tanpa `menus.publish` 403; item ke halaman/route/URL dengan urutan otomatis dan kolom target eksklusif; tolak URL `javascript:`, route admin, halaman terhapus; batas 2 level, induk dari menu lain ditolak, induk yang punya sub-item tidak bisa jadi sub-item; urut naik + hapus induk memindahkan anak + log; item menu lain 404; Viewer dengan `menus.view` saja 403 saat menghapus; hapus menu menghapus item + log |

## 2026-11-25 — Phase D modul Pages
**`php artisan test`: PASS — 147 test, 1.121 assertion.**

| File | Cakupan |
|---|---|
| `Unit/HtmlSanitizerTest` (19) | 16 vektor XSS: script, event handler, `javascript:` termasuk varian obfuscated dengan entity/tab, `data:`, `vbscript:`, img onerror, svg onload, iframe, style attr/tag, wrapper bersarang, form/input, href protocol-relative, komentar HTML, meta refresh. Format dan link aman dipertahankan persis; tag tak dikenal di-unwrap; UTF-8 utuh; input kosong → null |
| `Feature/Admin/PageManagementTest` (10) | Render index/create/edit (Content Editor), Sales 403; buat halaman: slug otomatis, body disanitasi, gambar utama via picker, created_by, log; validasi slug (format, unik termasuk terhapus, `produk`/`admin` dicadangkan); terbit = sekarang, jadwal WIB 09:00 → UTC 02:00 dan tidak masuk scope `published`; tanpa `pages.publish` perubahan status 403; SEO hanya tersimpan dengan `seo.update`, canonical `javascript:` ditolak, Marketing tanpa `pages.*` 403; picker menolak properti di luar allowlist; soft delete/restore + edit terhapus 404; cari/filter status; edit tidak mengubah slug otomatis + log status_changed |

## 2026-11-25 — Phase D modul Media Library
**`php artisan test`: PASS — 118 test, 785 assertion.**

| File | Cakupan |
|---|---|
| `Feature/Admin/MediaLibraryTest` (11) | Akses `media.view` (Content Editor ya, Sales tidak); unggah PNG valid: nama acak, path `media/Y/m`, nama asli tanpa path traversal, MIME/dimensi/checksum/uploader, file tersimpan, log; SVG ditolak validasi; payload PHP bernama `.png` ditolak inspeksi isi dan tidak ada file/baris tersimpan; >5 MB ditolak; tanpa `media.upload` 403; edit alt/caption + log; hapus ditolak bila dipakai produk/halaman dengan pesan pemakaian; hapus media tak terpakai beserta file + log; Content Editor tidak bisa menghapus; pencarian; prune orphan: dry-run lalu `--force` |

Catatan: GD tidak tersedia, sehingga gambar uji memakai byte PNG 1×1 asli, bukan `UploadedFile::fake()->image()`.

## 2026-11-25 — Phase D modul Users & Roles
**`php artisan test`: PASS — 107 test, 740 assertion** (semua suite, termasuk Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/UserManagementTest` (13) | Render semua halaman users/roles via HTTP; akses ditolak untuk Sales/Content Editor; cari & filter role/status; buat pengguna + role + log; tolak password lemah dan email dipakai (termasuk akun terhapus); Administrator tidak bisa memberi `super_admin`, Super Admin bisa; Administrator tidak bisa mengubah/menghapus Super Admin; ganti password mengakhiri sesi lain dan log tanpa password; log perubahan role from/to; tidak bisa menonaktifkan/menghapus diri sendiri; Super Admin aktif terakhir tidak bisa kehilangan role; hapus + restore (edit akun terhapus 404); tanpa `users.manage_roles` role tidak berubah |
| `Feature/Admin/RolePermissionManagementTest` (6) | Akses `roles.view`; Administrator mengubah permission Sales + log added/removed; kembalikan ke default; non-Super-Admin tidak dapat mengubah role miliknya; role `super_admin` tidak dapat diubah; slug permission tak dikenal ditolak |

## 2026-11-25 — Phase C (fondasi aplikasi)

### Automated tests — `php artisan test`
**PASS: 88 test, 657 assertion** (Unit + Feature SQLite + Integrity MariaDB).

| File | Cakupan |
|---|---|
| `Feature/Admin/AuthenticationTest` (11) | Halaman login; redirect tamu; login sukses (email case-insensitive, `last_login_at`, activity log); password salah (log tanpa password); akun nonaktif dan soft-deleted ditolak; rate limit setelah 5 percobaan; logout POST + log; GET logout 405; user login dialihkan dari halaman login; user dinonaktifkan saat sesi berjalan di-logout; 7 role bisa membuka dashboard, user tanpa role 403; security headers |
| `Feature/Admin/AuthorizationTest` (8) | Super Admin lolos semua Gate; user nonaktif tanpa izin; Content Editor/Marketing/Viewer tanpa akses RFQ; Sales hanya RFQ assigned (view/status/internal), tanpa download/export/assign/view_all; Sales Manager melihat semua termasuk tanpa PIC + assign/download/export; RFQ tidak bisa dihapus siapa pun; gabungan permission multi-role dan role nonaktif diabaikan; user tanpa role tanpa izin |
| `Feature/Admin/CreateSuperAdminCommandTest` (5) | Gagal tanpa seed; sukses dari env var tanpa mencetak password; tolak password lemah; tolak mode non-interaktif tanpa `--password-env`; tolak bila Super Admin sudah ada |
| `Unit/IpAddressTest` (4) | Mask IPv4 /24, IPv6 /48, IPv4-mapped, input invalid |

### Smoke test HTTP (`php artisan serve`)
| Request | Hasil |
|---|---|
| `GET /admin/login` | 200; `X-Frame-Options: SAMEORIGIN`; `X-Robots-Tag: noindex, nofollow`; form dan Livewire ter-render |
| `GET /admin` (tamu) | 302 → `/admin/login` |

Login menyeluruh di browser belum diuji manual karena belum ada akun admin di `intansejati_dev` (lihat PROJECT_STATUS).

## 2026-11-25 — Phase B (database)

### Automated tests — `php artisan test`
**PASS: 60 test, 531 assertion.**

| Suite | Database | File | Isi |
|---|---|---|---|
| Unit | — | `UrlNormalizerTest`, `RfqStatusTest`, `ExampleTest` | Normalisasi URL konservatif (13 kasus), hash 32 byte, transisi status RFQ, aturan download purge_status |
| Feature | SQLite in-memory (RefreshDatabase) | `ModelRelationshipTest`, `RolePermissionSeederTest`, `ExampleTest` | 32 tabel terbentuk, relasi semua domain, morph map, 7 role, 71 permission, mapping Sales/Sales Manager/Viewer, seeder idempotent |
| Integrity | MariaDB `intansejati_dev` (DatabaseTransactions; guard nama database) | `SchemaStructureTest`, `ConstraintBehaviourTest` | Lihat di bawah |

Isi suite Integrity:
- Tepat 32 tabel domain + 8 framework; semua InnoDB + `utf8mb4_unicode_ci`.
- 44 FK cocok persis dengan registry: tabel referensi, ON DELETE, tanpa ON UPDATE, nama `fk_<table>_<column>`.
- Tiga FK child RFQ adalah RESTRICT.
- Nama index ≤ 64 karakter; tidak ada index pada kolom > 255 karakter/TEXT.
- Kolom waktu domain DATETIME tanpa default/ON UPDATE.
- Matriks soft delete P2; hash `binary(32)`; composite PK pada 5 pivot; CHECK constraint ada.
- Perilaku:
  - RFQ tidak bisa dihapus selama ada item/attachment/activity, dan bisa dihapus setelah child dihapus eksplisit;
  - SET NULL pada user dan produk (snapshot utuh);
  - CHECK quantity > 0;
  - media in-use RESTRICT, cover SET NULL;
  - CASCADE gambar/pivot produk;
  - kategori artikel RESTRICT;
  - slug dan email soft-deleted tetap reserved (email case-insensitive);
  - permission slug unik tetapi name tidak;
  - redirect unik per hash + method dengan path case-sensitive;
  - CHECK target redirect 301/302/410;
  - `rfq_number` unik;
  - `rfq_activities.created_at` wajib.

### Verifikasi tambahan
| Pemeriksaan | Hasil |
|---|---|
| `php artisan migrate --pretend` | SQL ditinjau: DATETIME, `binary(32)`, CHECK, InnoDB, `utf8mb4_unicode_ci`, tanpa `on update` |
| `php artisan migrate` di `intansejati_dev` | 35 migration DONE |
| `php artisan db:show --counts` | 40 tabel; `roles` 7, `permissions` 71, `permission_role` 206; `rfqs`/`users`/`media` 0 setelah test (rollback transaksi terbukti) |
| Rollback penuh (SQLite sementara di scratchpad) | `migrate` → `migrate:rollback` (35 down() urut terbalik) → `migrate` ulang: sukses, 40 tabel |
| `vendor/bin/pint app database tests config` | 2 file dirapikan (urutan import) |

## 2026-11-25 — Verifikasi environment (Phase A)
| Pemeriksaan | Hasil |
|---|---|
| PHP | 8.3.28 NTS x64 |
| Composer | 2.8.12 |
| Node.js / npm | 24.11.1 / 11.18.0 |
| Laravel | 13.44.1 |
| Livewire | 4.4.10 |
| Tailwind CSS / Vite | 4.3.5 / 8.3.8 |
| Ekstensi PHP | pdo_mysql, pdo_sqlite, mbstring, openssl, fileinfo, intl, bcmath, zip, curl tersedia; **gd dan exif tidak tersedia** |
| Service `MariaDB-IntanSejati-Dev` | Running |
| Koneksi Laravel | `SELECT DATABASE()` = `intansejati_dev`, versi `10.11.15-MariaDB`, port 3307 |
| Database | charset `utf8mb4`, default collation `utf8mb4_unicode_ci`, **0 tabel** |
| Server | `innodb_strict_mode=1`; sql_mode memuat `STRICT_TRANS_TABLES`; `time_zone=SYSTEM`; collation server `utf8mb4_general_ci` (koneksi Laravel memaksa `utf8mb4_unicode_ci`) |
| Konfigurasi Laravel | `app.timezone=UTC`; koneksi `mysql` strict, engine NULL (akan diset InnoDB, D1) |

## 2026-11-25 — Automated tests
| Suite | Perintah | Hasil |
|---|---|---|
| Bawaan (Unit + Feature example) | `php artisan test` | **PASS** — 2 test, 2 assertion (SQLite in-memory) |

Belum ada test schema/database. Migration belum dibuat, dan test akan ditambahkan di Phase B (23 §11).
