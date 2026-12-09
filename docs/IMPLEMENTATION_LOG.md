# Implementation Log — PT Intan Sejati Laravel

Entri terbaru di atas. Setiap entri memuat pekerjaan, file, perintah, dan hasil.

## 2026-11-27 — Garis brush di bawah judul hero

- Judul hero (`$siteName`, saat ini "One Stop Printing Solutions") diberi garis dekoratif SVG bergaya coretan kuas: sedikit melengkung, ujung bulat, tebal tetap ±7 px (`vector-effect: non-scaling-stroke`), warna `brand-red`, plus titik kecil di kiri. Diposisikan absolut di bawah teks dan diukur dalam `em`, sehingga mengikuti ukuran dan lebar judul tanpa menggeser layout. Kelas `<h1>` tidak diubah; `aria-hidden`.
- File: `resources/views/site/home.blade.php`. Build berhasil; `tests/Feature/Site` 17 tes lulus.

## 2026-11-27 — Video latar hero beranda

- Video `resources/img/ISKCPweb.mp4` (3 menit, 51 MB) disalin ke `public/videos/hero-iskcp.mp4` (file asli tetap). Dipasang di lapisan parallax hero (`muted loop playsinline`, `preload="none"`), di atas foto hero yang ada.
- `site-ui.js` → `initHeroVideo`: video hanya dimuat pada layar ≥ 768 px (`data-min-width`), tanpa Save-Data dan tanpa `prefers-reduced-motion`. Video muncul perlahan begitu benar-benar berputar, dan dijeda saat hero tidak terlihat. Kondisi lain (HP, tanpa JS, gagal autoplay) tetap menampilkan foto.
- CSP tidak diubah (`media-src 'self'`). Efek parallax dan bingkai putih hero tetap.
- Catatan: 51 MB berat untuk hero; disarankan versi terkompresi (±5–10 MB, 1080p, ±20–30 detik) sebelum produksi. `php artisan serve` tidak melayani range request (200, bukan 206); server produksi (Apache/Nginx) melayaninya.
- File: `resources/views/site/home.blade.php`, `resources/css/app.css`, `resources/js/site-ui.js`. Build berhasil; `tests/Feature/Site` 17 tes lulus; video tersaji `video/mp4`.

## 2026-11-27 — Judul section Manufaktur & Berita terbaru diseragamkan

- Judul kedua section memakai gaya Keunggulan/Partner Kami: garis merah di atas, rata tengah, lebih besar.
- Warna judul: Berita terbaru `text-brand-navy`. Manufaktur `text-indigo-200` (biru muda), karena navy tidak terbaca di atas overlay gelap.
- Konten rata tengah: grid diganti flex-wrap `justify-center` dengan lebar kolom yang sama (Manufaktur 2/4 kolom, Berita 3 kolom), jadi baris terakhir yang tidak penuh berada di tengah. Teks card rata tengah; "Semua berita →" dipindah ke bawah, di tengah. Desain card tidak diubah; partial `article-card` tidak disentuh (halaman Berita lain tetap sama).
- File: `resources/views/site/home.blade.php`. Build berhasil; `tests/Feature/Site` 17 tes lulus.

## 2026-11-27 — Section Partner Kami + menu admin (D127)

**Pekerjaan**
- Beranda: section "Partner Kami" di bawah Manufaktur (judul, sub judul, strip logo). Strip berjalan sendiri ke kiri (40 px/detik), bisa digeser kiri-kanan dengan tahan klik kiri atau jari, lalu lanjut berjalan 0,8 detik setelah dilepas. Tepi kiri-kanan memudar ke latar section (`mask-image`). Logo diduplikasi (duplikat `aria-hidden`) agar putarannya tanpa jeda. Hanya berjalan saat terlihat; `prefers-reduced-motion` → tidak berjalan sendiri, tetap bisa digeser. Tanpa JS: logo tampil berjajar di tengah.
- Admin: menu **Partner Kami** (setelah Card Unggulan). Judul, sub judul, kolom logo (Upload / Pilih dari Media, nama partner opsional), tambah/hapus/urutkan. Tiap kolom wajib berisi logo saat disimpan.
- Penyimpanan: `settings.home_partners` (JSON), cache dibersihkan saat simpan. Logo yang dipakai tidak bisa dihapus dari Media Library.

**File**: `app/Services/HomePartners.php`, `app/Livewire/Admin/HomePartners/Index.php`, `resources/views/livewire/admin/home-partners/index.blade.php`, `resources/views/site/partials/partners.blade.php`, `resources/views/site/home.blade.php`, `app/Http/Controllers/Site/HomeController.php`, `app/Services/MediaLibrary.php`, `app/Support/AdminNavigation.php`, `routes/web.php`, `resources/css/app.css`, `resources/js/site-ui.js`, `tests/Feature/Admin/HomePartnersTest.php`.

**Hasil**: Pint lulus; `npm run build` berhasil; suite penuh 301 tes lulus; beranda 200, `/admin/home-partners` 302 ke login tanpa sesi. Belum dicek di browser.

## 2026-11-27 — Background tetap (fixed) untuk section Manufaktur di beranda

**Pekerjaan**
- Section "Manufaktur" kini selebar layar dengan foto mesin sebagai latar yang diam. Judul dan card tetap mengikuti scroll dan berada dalam alur layout normal; tidak ada `position: fixed` pada section atau card.
- Desktop (pointer halus): `background-attachment: fixed`, `background-size: cover`, `background-position: center center` pada section.
- Perangkat sentuh: `background-attachment: fixed` tidak didukung atau patah-patah, jadi lapisan `<img>` digeser oleh `initParallax` yang sudah ada (`data-parallax`, overscan 22%).
- Overlay `bg-slate-950/65`; judul "Manufaktur" menjadi putih. Grid, ukuran, jarak, border, radius, dan desain card tidak diubah.
- `prefers-reduced-motion`: latar ikut scroll biasa.
- Gambar: `resources/img/Bahan web/Gabungan/mesin1.png` (1536×1024, 2 MB) diperkecil ke `public/images/brand/manufaktur-mesin-1536.jpg` (203 KB) dan `-960.jpg` (95 KB). Gambar asli tidak diubah.

**File**: `resources/views/site/home.blade.php`, `resources/css/app.css`, `resources/js/site-ui.js` (lapisan yang disembunyikan CSS dilewati).

**Hasil**: `npm run build` berhasil; `tests/Feature/Site` 17 tes lulus; beranda dev memuat `fixed-bg`, gambar 200. Belum dicek visual di browser.

## 2026-11-26 — Parallax scroll-linked untuk Card Unggulan

- Card di section Keunggulan bergeser vertikal mengikuti scroll: pergeseran = jarak pusat card ke tengah layar × kecepatan per card (0,08–0,18, berbeda antarcard), dibatasi ±56 px (±28 px di bawah 768 px). Diperhalus dengan easing; loop `requestAnimationFrame` berhenti begitu posisi stabil.
- Memakai properti CSS `translate` pada `<li>`, terpisah dari `transform` (reveal di `<li>`, hover di `<article>`), sehingga ukuran, grid, desain, dan isi card tidak berubah. Posisi diukur dari `<ul>` (bukan card yang sedang bergeser) agar tidak terjadi umpan balik. Hanya berjalan saat section terlihat; mati bila *reduce motion*.
- File: `resources/views/site/partials/service-advantages.blade.php` (atribut `data-parallax-cards` + `relative` pada `<ul>`), `resources/css/app.css`, `resources/js/site-ui.js`. `npm run build`; tes Site + Card Unggulan lulus (25).

## 2026-11-26 — Hero beranda: layar penuh, parallax + sticky mask

- Hero setinggi layar (`100svh` dikurangi header sticky: 5rem di layar lebar, 7,4rem di bawah `lg` karena ada baris "☰ Menu").
- Foto landscape baru dipotong dari `depan_01.jpg` (area gedung): `public/images/brand/hero-wide-1920.jpg` (225 KB) dan `-1024.jpg` (81 KB). File `hero-depan-*` tetap dipakai header halaman.
- Parallax: lapisan foto 14% lebih tinggi di atas dan bawah, digeser lewat `transform` (GPU) sesuai progres scroll section, dengan easing ringan. Hanya berjalan saat section terlihat (IntersectionObserver), satu `requestAnimationFrame` per rangkaian scroll. Mati bila *reduce motion*; tanpa JS foto tetap diam.
- Sticky mask: dua bilah putih (12 px di ponsel, 20 px dari `sm`) di atas dan bawah section tidak ikut bergerak, sehingga foto tampak bergeser di balik bingkai. `overflow-hidden` mencegah scroll horizontal.
- File: `resources/views/site/home.blade.php`, `resources/css/app.css`, `resources/js/site-ui.js`. `npm run build`; tes Site + Card Unggulan lulus (25).

## 2026-11-26 — Menu admin Card Unggulan (D126)

- Section beranda "Keunggulan Layanan" sekarang diedit dari Admin → **Card Unggulan**: judul, sub judul, dan card (upload/pilih gambar, judul card, isi card), bisa tambah, hapus, dan urutkan.
- File baru: `app/Services/HomeAdvantages.php`, `app/Livewire/Admin/HomeAdvantages/Index.php`, `resources/views/livewire/admin/home-advantages/index.blade.php`, `tests/Feature/Admin/HomeAdvantagesTest.php`.
- File diubah: `routes/web.php` (route `admin.home-advantages.index`), `app/Support/AdminNavigation.php`, `app/Http/Controllers/Site/HomeController.php`, `resources/views/site/partials/service-advantages.blade.php` (membaca CMS; gambar card menggantikan ikon), `app/Services/MediaLibrary.php` (pemakaian media oleh card).
- Tanpa migration, tanpa tabel baru, tanpa permission baru, tanpa dependency baru. Data disimpan di baris `settings.key_name = home_advantages` saat pertama kali disimpan; sebelum itu beranda memakai teks awal dari owner.
- `php artisan make:livewire` membuat komponen single-file secara default; file itu dihapus dan komponen dibuat ulang dengan `--class` sesuai pola proyek.
- Pint lulus; `npm run build`; suite penuh 294 tes lulus.

## 2026-11-26 — URL media mengikuti host pengunjung

- Masalah: gambar Media Library terblokir CSP (`img-src 'self'`) bila website dibuka lewat host yang berbeda dari `APP_URL` (localhost / 127.0.0.1 / 192.168.1.57), karena URL disk `public` dibangun dari `APP_URL`.
- Perbaikan: `Media::publicUrl()` untuk disk `public` lokal memakai `asset('storage/…')`, sehingga URL mengikuti host request. Di luar request (CLI) tetap memakai `APP_URL`. Disk lain tidak berubah. CSP tidak dilonggarkan; `.env` tidak diubah.
- Tes baru `public_media_urls_follow_the_host_the_visitor_uses`. Suite penuh: 286 tes lulus. Pint lulus.

## 2026-11-26 — Logo admin dan favicon

- Header website publik memakai logo yang sama (`logo-isk.png`, tinggi 32 px di ponsel, 40 px di layar lebar). Teks alt diambil dari setting nama situs.
- Sidebar admin memakai logo `resources/img/Logo/LogoISK.png` (diperkecil ke `public/images/brand/logo-isk.png`, 640×99, di atas latar putih karena sidebar gelap).
- Favicon semua layout (publik, admin, login) dari `resources/img/Logo/Logo ISK.png`: komponen `<x-favicons />`, file `public/images/brand/favicon-192.png` dan `apple-touch-icon.png`. `public/favicon.ico` sebelumnya kosong (0 byte) dan kini berisi ikon 32×32.
- Gambar diperkecil dengan System.Drawing (PowerShell); file sumber di `resources/img` tidak diubah.
- `php artisan test`: 285 tes lulus.

## 2026-11-26 — Dropdown header dan animasi website publik

- Perbaikan: dropdown header (Perusahaan/Produksi) bisa terbuka bersamaan. Sekarang hanya satu yang terbuka (`<details name="menu-utama">` plus JS), dan dropdown tertutup saat klik di luar atau tombol Escape.
- Animasi: dropdown muncul dengan fade/slide, tanda ▾ berputar, header diberi bayangan saat halaman di-scroll, dan konten di bawah layar (judul, kartu grid, paragraf artikel) muncul perlahan saat di-scroll. Semua animasi mati bila pengguna memilih *reduce motion*. Tanpa JavaScript, menu tetap berfungsi dan konten tetap tampil.
- File: `resources/js/site-ui.js` (baru), `resources/js/app.js`, `resources/css/app.css`, `resources/views/layouts/site.blade.php`. Tanpa dependency baru; lolos CSP (`script-src 'self'`).
- `npm run build`; tes Site + SecurityHardening lulus (20 tes).
- Hero beranda memakai foto gedung `resources/img/Bahan web/picture/depan_01.jpg` (diperkecil ke `public/images/brand/hero-depan-1920.jpg` 279 KB dan `-960.jpg` 88 KB, `srcset`). Foto aslinya pucat, jadi teks gelap di atas gradasi putih dari kiri.
- Beranda: section "Produk unggulan" diganti section "Keunggulan Layanan Produksi Cetak Kami" (`site/partials/service-advantages.blade.php`): 5 kartu (1/2/3 per baris, baris terakhir di tengah), ikon SVG inline, nomor urut, hover halus, reveal bertahap. Teks dari owner dan masih statis di Blade (belum bisa diedit dari CMS). Token warna `brand-navy` (#31318a) dan `brand-red` (#e52329) dari logo ditambahkan ke `@theme`. Query `featuredProducts` di `HomeController` sekarang tidak dipakai di view; dibiarkan.
- Header halaman (judul + breadcrumb, `site/partials/page-header.blade.php`) di semua halaman publik memakai foto yang sama dengan gradasi putih.

## 2026-11-26 — Migrasi konten WordPress ke CMS (D122–D125)

Laporan lengkap: `docs/WORDPRESS_CONTENT_MIGRATION_REPORT.md`.

**Audit**
- WXR owner (41,5 MB) terpotong di baris 617.745 (fatal error memori PHP di server): 9 halaman, 83 attachment, 17 item menu, 0 artikel, 36.285 komentar. Hanya dipakai untuk audit.
- REST API publik: 33 halaman, 3 artikel, 83 media, 3 kategori, 0 tag; sitemap ada; tanpa Yoast/meta description. Footer beranda: alamat, telepon, email.

**File dibuat/diubah**
- `config/wordpress_import.php`, `app/Services/WordPressSiteImporter.php`, `app/Console/Commands/ImportWordPressSite.php` (baru)
- `app/Services/SiteSettings.php`: `save()` menerima `?int $userId` (impor oleh sistem)
- `tests/Feature/WordPressSiteImportTest.php` (7 test)
- `docs/WORDPRESS_CONTENT_MIGRATION_REPORT.md`

**Perintah dan hasil**
- `app:import-wordpress-site --fetch --ca-bundle=…`: 5 koleksi + 117/120 URL upload (3 URL 404) ke `storage/app/private/wordpress-import/snapshot`.
- Dry run, lalu `--commit --publish`: 4 halaman, 1 kategori + 4 produk, 6 bagian + 14 item manufaktur, 1 kategori + 3 artikel, 3 galeri, 79 file media, 6 pengaturan, 2 menu (21 item), 21 redirect 301. FAILED 3 gambar (2× 404, 1× > 5 MB). Rerun: semua SKIPPED, tanpa duplikat.
- Sebelum commit (tinker, dev): pratinjau `Bahan web` produk/manufaktur diarsipkan, slug `finishing` pratinjau → `finishing-pratinjau`, menu contoh diganti nama. Tidak ada data dihapus.
- Smoke test: 27 URL publik 200, 75/75 gambar termuat, 5 redirect 301 benar, `/sample-page/` 404.
- `php artisan test`: 285 test / 2.190 assertion lulus.

## 2026-11-26 — Konten pratinjau dari folder `Bahan web` (D121)

**File dibuat/diubah**
- `database/seeders/BahanWebContentSeeder.php` (baru)
- `tests/Feature/SecurityHardeningTest.php`: test CSP memakai hot file yang tidak ada, agar tidak gagal saat developer menjalankan `npm run dev` (CSP memang dimatikan saat Vite hot, D113)

**Perintah dan hasil**
- `php artisan db:seed --class=BahanWebContentSeeder` di `intansejati_dev`: 74 foto disalin ke `storage/app/public/media/bahan-web` (±135 MB; file asli tidak diubah), 2 kategori dan 7 produk, 4 bagian manufaktur dan 13 item, 5 galeri, plus logo di Media Library. Data contoh `contoh-*` diarsipkan.
- Smoke test `artisan serve`: beranda, produk, manufaktur, dan galeri → 200 dengan foto; URL data contoh → 404.
- `php artisan test`: 278 test / 2.135 assertion lulus.

**Catatan**
- `Bahan web/log.txt` berisi kredensial akun (email, username, password). Isinya tidak disalin ke mana pun; owner disarankan memindahkan file dan mengganti password.
- Belum ada teks resmi (profil perusahaan, deskripsi produk, spesifikasi mesin); halaman Tentang dan Berita masih kosong.

## 2026-11-26 — Data contoh untuk pratinjau lokal (D120)

**File dibuat**
- `database/seeders/DemoContentSeeder.php`

**Perintah dan hasil**
- `php artisan db:seed --class=DemoContentSeeder` di `intansejati_dev`: 3 kategori produk, 9 produk (spesifikasi dan gambar), 3 bagian manufaktur, 9 item, 2 kategori artikel, 3 tag, 6 artikel, 2 galeri, 1 halaman, menu header/footer, 5 RFQ, 3 pesan kontak, 52 gambar placeholder. Dijalankan ulang: dilewati (idempoten).
- Smoke test `artisan serve`: beranda, produk, kategori, detail produk, manufaktur, berita, galeri, halaman, kontak, RFQ, sitemap, dan gambar → 200.
- `php artisan test`: 278 test / 2.135 assertion lulus.

**Catatan**
- Data contoh wajib dihapus sebelum konten resmi diisi; semuanya berslug/berlabel `contoh-`. Settings tidak diisi.

## 2026-11-26 — Phase G (hardening) dan Phase H (tool migrasi WordPress)

**File dibuat**
- `lang/id/{validation,auth,pagination,passwords}.php`
- `app/Services/WordPressImporter.php`, `app/Console/Commands/ImportWordPress.php`
- `tests/Feature/SecurityHardeningTest.php` (3), `tests/Feature/WordPressImportTest.php` (4)

**File diubah**
- `app/Http/Middleware/SecurityHeaders.php` (CSP)
- `app/Livewire/Admin/Settings/Index.php` (buka tab berisi error)
- `docs/DEPLOYMENT_CHECKLIST.md` (disusun ulang untuk Phase I/J)

**Perintah dijalankan**
- `php artisan test` (278 lulus), `vendor/bin/pint app database tests config routes lang`
- Pembacaan key non-rahasia `.env` (`APP_LOCALE`, `APP_ENV`, `APP_DEBUG`, driver session/cache/queue/mail) untuk menentukan langkah locale. Tidak ada nilai rahasia yang dibaca atau dicatat, dan `.env` tidak diubah.

**Catatan jujur**
- `lang/` adalah folder baru di root proyek. Ini folder standar Laravel untuk terjemahan; dicatat di D114 agar owner dapat menolaknya bila tidak dikehendaki.
- Saat mengisi DECISION_REGISTER, beberapa kali saya keliru menyisipkan baris sementara sebelum anchor. Semuanya sudah dikembalikan dan diverifikasi bersih.

## 2026-11-26 — Phase F: form kontak dan RFQ publik

**File dibuat**
- `app/Support/{IpHasher,SpamGuard,RfqAttachmentInspector}.php`, `config/rfq.php`
- `app/Services/{RfqSubmission,ContactSubmission,StaffNotifier}.php`
- `app/Mail/{RfqSubmitted,RfqAssigned,ContactMessageReceived}.php`, `resources/views/mail/*.blade.php` (3)
- `app/Livewire/Site/{ContactForm,RfqForm}.php`, `resources/views/livewire/site/{contact-form,rfq-form}.blade.php`
- `resources/views/site/rfq/{create,thanks}.blade.php`
- `tests/Feature/Site/PublicFormsTest.php` (8)

**File diubah**
- `app/Services/RfqWorkflow.php`: email ke PIC setelah assign (di luar transaksi, hanya bila berubah)
- `app/Http/Controllers/Site/ContentController.php` (halaman RFQ + terima kasih), `routes/web.php` (2 route)
- `resources/views/layouts/site.blade.php` (menu `<details>`), `resources/views/site/contact.blade.php`
- `tests/Feature/Site/PublicWebsiteTest.php` (kasus menu: route di luar allowlist), `tests/Integrity/ConstraintBehaviourTest.php` (+1)

**Perintah dijalankan**
- `php artisan test` (270 lulus), `php artisan test --testsuite=Integrity` (30 lulus), `php artisan db:show --counts` (tabel RFQ tetap 0 baris)
- `vendor/bin/pint app database tests config routes`, `npm run build`
- `php artisan serve --port=8125` untuk smoke test, lalu dihentikan beserta proses anaknya

**Catatan jujur**
- Pemeriksaan setelah Phase E menemukan menu mobile/dropdown publik memakai Alpine yang tidak dimuat di halaman publik, sehingga tidak berfungsi. Diganti dengan `<details>`.
- Satu test awalnya gagal karena time travel lebih dari sebulan membuat Livewire kehilangan metadata nama file temporer (artefak test). Batas tahun WIB kini diuji langsung pada service; alur form diuji dengan waktu nyata.

## 2026-11-25 — Phase E: website publik

**File dibuat**
- `app/Http/Controllers/Site/{HomeController,ProductController,ContentController,SitemapController,FallbackController}.php`
- `app/Services/{PublicSeo,PublicNavigation,RedirectResolver}.php`, `app/Support/{SeoData,PublicUrl}.php`
- `resources/views/layouts/site.blade.php`
- `resources/views/site/**` (beranda, halaman, produk ×3, manufaktur ×2, berita ×2, galeri ×2, kontak, sitemap, 5 partial)
- `resources/views/errors/{404,410}.blade.php`
- `tests/Feature/Site/PublicWebsiteTest.php` (9)

**File diubah**
- `routes/web.php`: route publik menggantikan halaman `welcome`; fallback
- `bootstrap/app.php`: render 404 publik → `RedirectResolver::respond()`. Tidak dirapikan Pint (aturan proyek)
- `app/Http/Middleware/SecurityHeaders.php`: noindex publik sebelum peluncuran
- `app/Providers/AppServiceProvider.php`: view composer situs, `SiteSettings` scoped
- `app/Services/SiteSettings.php`: memo per request
- `resources/css/app.css`: gaya `.prose-site`
- `tests/Feature/ExampleTest.php` (+`RefreshDatabase`), `tests/Feature/Admin/AuthenticationTest.php` (`logout_requires_post`, D104)

**Perintah dijalankan**
- `php artisan test` (262 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`, `php artisan route:list`
- `php artisan serve --port=8124` sementara untuk smoke test, lalu dihentikan (termasuk proses server anaknya)

**Catatan jujur**
- Pembuatan view lewat heredoc bash gagal karena quoting; view dibuat ulang dengan tool Write.
- Draf awal `RedirectResolver` memiliki perhitungan path yang keliru; diganti sebelum test dijalankan.
- Desain awal hanya menjalankan redirect di route fallback, sehingga URL satu segmen (tertangkap `/{slug}`) tidak pernah dialihkan. Test menangkapnya; redirect dipindah ke penanganan 404.

## 2026-11-25 — Phase D: Settings, Log Aktivitas, Dashboard

**File dibuat**
- `app/Support/SettingsCatalog.php`, `app/Services/SiteSettings.php`
- `app/Livewire/Admin/Settings/Index.php`, `app/Livewire/Admin/ActivityLogs/Index.php`
- `resources/views/livewire/admin/settings/index.blade.php`, `resources/views/livewire/admin/activity-logs/index.blade.php`
- `tests/Feature/Admin/SettingsActivityLogDashboardTest.php` (5)

**File diubah**
- `app/Livewire/Admin/Dashboard.php` + view (tautan kartu, jumlah terbit/draf, RFQ terbaru)
- `routes/web.php` (2 route), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (253 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`

## 2026-11-25 — Phase D modul: SEO & Redirect

**File dibuat**
- `app/Policies/RedirectPolicy.php`, `app/Support/RedirectRules.php`
- `app/Livewire/Admin/Seo/Index.php`, `app/Livewire/Admin/Redirects/Index.php`
- `resources/views/livewire/admin/seo/index.blade.php`, `resources/views/livewire/admin/redirects/index.blade.php`
- `tests/Feature/Admin/SeoAndRedirectManagementTest.php` (7)

**File diubah**
- `app/Livewire/Concerns/EditsSeo.php` dan `resources/views/livewire/admin/partials/seo-fields.blade.php`: tambah `og_title`/`og_description`
- `tests/Integrity/ConstraintBehaviourTest.php`: +1 test pencarian duplikat redirect di MariaDB
- `routes/web.php` (2 route; import dirapikan Pint), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (248 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`

## 2026-11-25 — Phase D modul: Pesan Kontak

**File dibuat**
- `app/Policies/ContactMessagePolicy.php`, `app/Services/ContactMessageInbox.php`, `app/Support/CsvExport.php`
- `app/Livewire/Admin/ContactMessages/{Index,Show}.php`, `resources/views/livewire/admin/contact-messages/{index,show}.blade.php`
- `tests/Feature/Admin/ContactMessageManagementTest.php` (6), `tests/Unit/CsvExportTest.php` (10)

**File diubah**
- `app/Models/ContactMessage.php` (konstanta status, `statusOptions()`, `statusLabel()`)
- `app/Livewire/Admin/Rfqs/Index.php`: ekspor memakai `CsvExport`; `csvSafe()` lokal dihapus. Test ekspor RFQ tetap lulus.
- `routes/web.php` (2 route), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (240 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`

## 2026-11-25 — Phase D modul: RFQ admin

**File dibuat**
- `app/Services/RfqWorkflow.php`, `app/Exceptions/RfqRuleViolation.php`
- `app/Http/Controllers/Admin/RfqAttachmentController.php`
- `app/Livewire/Admin/Rfqs/{Index,Show}.php`
- `resources/views/livewire/admin/rfqs/{index,show}.blade.php`, `resources/views/livewire/admin/rfqs/partials/status-badge.blade.php`
- `tests/Feature/Admin/RfqManagementTest.php` (9)

**File diubah**
- `routes/web.php` (3 route: index, detail, unduh lampiran dengan throttle), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (224 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`

**Catatan jujur**
- Test reassign awalnya gagal dua kali karena artefak test Livewire, yaitu user aktif yang berganti dan snapshot komponen setelah respons 404. Perilaku aplikasi sudah benar: setelah reassign, request pertama Sales langsung 404. Test disusun ulang untuk membuktikan hal itu; kode aplikasi tidak berubah.

## 2026-11-25 — Phase D modul: Galeri

**File dibuat**
- `app/Policies/GalleryPolicy.php`
- `app/Livewire/Admin/Galleries/{Index,Form}.php`, `resources/views/livewire/admin/galleries/{index,form}.blade.php`
- `tests/Feature/Admin/GalleryManagementTest.php` (7)

**File diubah**
- `app/Models/Gallery.php` (cast status enum, scope `published`), `database/factories/GalleryFactory.php` (state `published`, setara ProductFactory)
- `routes/web.php` (3 route), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (215 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`

**Catatan jujur**
- Satu test awalnya gagal karena factory galeri belum memiliki state `published`. State ditambahkan; kode aplikasi tidak berubah.

## 2026-11-25 — Phase D modul: Berita

**File dibuat**
- `app/Policies/ArticlePolicy.php`, `app/Policies/ArticleCategoryPolicy.php`, `app/Policies/ArticleTagPolicy.php`
- `app/Livewire/Admin/Articles/{Index,Form,Categories,Tags}.php`
- `resources/views/livewire/admin/articles/{index,form,categories,tags}.blade.php`
- `tests/Feature/Admin/ArticleManagementTest.php` (10)

**File diubah**
- `app/Models/Article.php` (cast status enum, scope `published`), `app/Models/ArticleCategory.php` (konstanta status, `statusOptions()`, `isActive()`)
- `routes/web.php` (5 route), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (208 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`

## 2026-11-25 — Phase D modul: Manufaktur

**File dibuat**
- `app/Policies/ManufacturingSectionPolicy.php`, `app/Policies/ManufacturingItemPolicy.php`
- `app/Livewire/Admin/Manufacturing/{Index,SectionForm,Items,ItemForm}.php`
- `resources/views/livewire/admin/manufacturing/{index,section-form,items,item-form}.blade.php`
- `tests/Feature/Admin/ManufacturingManagementTest.php` (8)

**File diubah**
- `app/Models/ManufacturingSection.php`, `app/Models/ManufacturingItem.php` (cast status enum, scope `published`)
- `routes/web.php` (6 route), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (198 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`

**Catatan jujur**
- Policy dibuat lewat heredoc shell, dan import model awalnya rusak karena escaping. `php -l` mendeteksinya; sudah diperbaiki dengan Edit sebelum test dijalankan.

## 2026-11-25 — Phase D modul: Kategori Produk & Produk

**File dibuat**
- `app/Policies/ProductPolicy.php`, `app/Policies/ProductCategoryPolicy.php`
- `app/Livewire/Admin/ProductCategories/{Index,Form}.php`, `app/Livewire/Admin/Products/{Index,Form}.php`
- `resources/views/livewire/admin/product-categories/{index,form}.blade.php`, `resources/views/livewire/admin/product-categories/partials/row.blade.php`
- `resources/views/livewire/admin/products/{index,form}.blade.php`
- `tests/Feature/Admin/ProductCategoryManagementTest.php` (6), `tests/Feature/Admin/ProductManagementTest.php` (11)

**File diubah**
- `app/Models/Product.php` (cast status enum, scope `published`), `app/Models/ProductCategory.php` (cast status, scope `published`, `MAX_DEPTH`, urutan `children`)
- `app/Livewire/Concerns/PicksMedia.php`: menolak properti pseudo yang tidak ada di komponen
- `routes/web.php` (6 route), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (190 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`, `php artisan route:list --name=product`

**Catatan jujur**
- Penambahan route lewat `sed` awalnya menghilangkan backslash namespace dan import. Sudah diperbaiki dengan Edit dan diverifikasi lewat test render HTTP.
- Satu test awalnya gagal karena komponen Livewire uji tidak bisa dipakai lagi setelah respons 403. Test dipecah menjadi instance terpisah; kode aplikasi tidak berubah.

## 2026-11-25 — Phase D modul: Menus

**File dibuat**
- `app/Rules/SafeLinkUrl.php`, `app/Support/PublicRoutes.php`, `app/Policies/MenuPolicy.php`
- `app/Livewire/Admin/Menus/{Index,Form,Items}.php`
- `resources/views/livewire/admin/menus/{index,form,items}.blade.php`, `resources/views/livewire/admin/menus/partials/item-row.blade.php`
- `tests/Unit/SafeLinkUrlTest.php` (16), `tests/Feature/Admin/MenuManagementTest.php` (10)

**File diubah**
- `app/Models/Menu.php` (lokasi, status, `rootItems`), `app/Models/MenuItem.php` (`linkType`, `TARGETS`, urutan), `routes/web.php` (4 route), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (173 lulus), `vendor/bin/pint …`, `npm run build`

## 2026-11-25 — Phase D modul 3: Pages

**File dibuat**
- `app/Support/HtmlSanitizer.php`, `app/Support/ContentSlug.php`, `app/Enums/PublicationStatus.php`
- `app/Livewire/Concerns/PicksMedia.php`, `app/Livewire/Concerns/EditsSeo.php`
- `app/Livewire/Admin/Pages/Index.php`, `app/Livewire/Admin/Pages/Form.php`
- `app/Policies/PagePolicy.php`, `app/Policies/SeoMetadataPolicy.php`
- `resources/views/livewire/admin/pages/{index,form}.blade.php`
- `resources/views/livewire/admin/partials/{media-field,media-picker,seo-fields}.blade.php`
- `tests/Unit/HtmlSanitizerTest.php` (19), `tests/Feature/Admin/PageManagementTest.php` (10)

**File diubah**
- `app/Models/Page.php` (cast status enum, `TEMPLATES`, scope `published`), `routes/web.php` (3 route), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (147 lulus), `vendor/bin/pint …`, `npm run build`

**Catatan jujur**
- Draf awal memakai method publik (`canPublish()`, `canEditSeo()`, `selectedMedia()`) yang dapat dipanggil sebagai action Livewire. Sudah diubah menjadi properti `#[Computed]` dan method protected sebelum test dijalankan.

## 2026-11-25 — Phase D modul 4: Media Library

**File dibuat**
- `app/Services/MediaLibrary.php`, `app/Exceptions/MediaRuleViolation.php`, `app/Policies/MediaPolicy.php`
- `app/Livewire/Admin/Media/Index.php`, `resources/views/livewire/admin/media/index.blade.php`
- `app/Console/Commands/PruneOrphanMedia.php`
- `tests/Feature/Admin/MediaLibraryTest.php` (11)

**File diubah**
- `app/Models/Media.php` (`publicUrl()`), `routes/web.php` (route `admin.media.index`), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (118 lulus), `vendor/bin/pint …`, `npm run build`
- `php artisan storage:link`: membuat `public/storage` → `storage/app/public`

**Catatan jujur**
- Versi awal komponen memiliki method publik `url()` yang dapat dipanggil sebagai action Livewire dari browser. Sudah dipindah ke `Media::publicUrl()` sebelum test dijalankan.
- Satu test awalnya gagal karena di lingkungan test MIME file palsu ditebak dari ekstensi. Test dipecah agar membuktikan masing-masing lapisan: SVG ditolak validasi, dan payload PHP bernama `.png` ditolak inspeksi isi file.

## 2026-11-25 — Phase D modul 2: Users & Roles

**File dibuat**
- `app/Livewire/Admin/Users/Index.php`, `app/Livewire/Admin/Users/Form.php`
- `app/Livewire/Admin/Roles/Index.php`, `app/Livewire/Admin/Roles/Permissions.php`
- `app/Policies/UserPolicy.php`, `app/Policies/RolePolicy.php`
- `app/Services/UserAccountService.php`, `app/Exceptions/AccountRuleViolation.php`
- `resources/views/livewire/admin/users/{index,form}.blade.php`, `resources/views/livewire/admin/roles/{index,permissions}.blade.php`
- `resources/views/components/admin/{alert,page-header}.blade.php`
- `tests/Feature/Admin/UserManagementTest.php` (13), `tests/Feature/Admin/RolePermissionManagementTest.php` (6)

**File diubah**
- `app/Support/PermissionCatalog.php` (`modules()`), `routes/web.php` (5 route admin), `public/build/*`

**Perintah dijalankan**
- `php artisan test` (107 lulus), `vendor/bin/pint app database tests config routes`, `npm run build`

## 2026-11-25 — Phase C: fondasi aplikasi dan keamanan

**File dibuat**
- `app/Livewire/Admin/Auth/Login.php`, `app/Livewire/Admin/Dashboard.php`
- `app/Http/Controllers/Admin/LogoutController.php`
- `app/Http/Middleware/EnsureUserIsActive.php`, `app/Http/Middleware/SecurityHeaders.php`
- `app/Policies/RfqPolicy.php`, `app/Services/ActivityLogger.php`
- `app/Support/IpAddress.php`, `app/Support/AdminNavigation.php`
- `app/Console/Commands/CreateSuperAdmin.php`
- `resources/views/layouts/admin.blade.php`, `resources/views/layouts/guest.blade.php`
- `resources/views/livewire/admin/auth/login.blade.php`, `resources/views/livewire/admin/dashboard.blade.php`
- `tests/Concerns/InteractsWithRoles.php`
- `tests/Feature/Admin/AuthenticationTest.php`, `AuthorizationTest.php`, `CreateSuperAdminCommandTest.php`
- `tests/Unit/IpAddressTest.php`

**File diubah**
- `app/Models/User.php` (hasRole/hasPermission/permissionSlugs)
- `app/Models/Rfq.php` (scope `visibleTo`, `isAssignedTo`)
- `app/Providers/AppServiceProvider.php` (Gate per permission)
- `bootstrap/app.php` (middleware web/alias, redirect guest/user)
- `routes/web.php`, `resources/css/app.css` (`x-cloak`)
- `public/build/*` (hasil `npm run build`)

**Perintah dijalankan**
- `npm run build`
- `php artisan test` (semua suite)
- `vendor/bin/pint app database tests config routes bootstrap`
- `php artisan clear-compiled` + `php artisan package:discover`, untuk meregenerasi `bootstrap/cache/packages.php` dan `services.php` yang ikut dirapikan Pint. Ini kesalahan saya karena menyertakan `bootstrap`; file tersebut adalah cache yang digenerate otomatis.
- `php artisan route:list --name=admin`
- `php artisan serve --port=8123` sementara untuk smoke test HTTP, lalu dihentikan

## 2026-11-25 — Phase B: implementasi database

**Pekerjaan**
- Owner menyetujui P1–P9.
- Laravel Boost dipasang. Cadangan `CLAUDE.md`, `AGENTS.md`, `composer.json`, dan `composer.lock` sebelum pemasangan disimpan di scratchpad sesi.
- Konfigurasi:
  - koneksi `mysql` engine InnoDB dan timezone `+00:00`;
  - `app.business_timezone` = Asia/Jakarta;
  - disk privat `rfq_private`.
- Migration 32 tabel domain. Migration `users` bawaan disesuaikan; tabel framework dipertahankan (P8).
- Model, enum, morph map, factory, `UrlNormalizer`, `PermissionCatalog`, seeder RBAC.
- Test suite Integrity (MariaDB, transaksi rollback) ditambahkan ke `phpunit.xml`.

**File dibuat**
- `database/migrations/2026_11_25_100002_create_media_table.php` … `2026_11_25_100032_create_activity_logs_table.php` (31 file)
- `app/Models/*` (26 model baru), `app/Enums/RfqStatus.php`, `app/Enums/AttachmentPurgeStatus.php`
- `app/Support/UrlNormalizer.php`, `app/Support/PermissionCatalog.php`
- `database/factories/*` (26 factory baru)
- `database/seeders/RoleSeeder.php`, `PermissionSeeder.php`, `RolePermissionSeeder.php`
- `tests/Unit/UrlNormalizerTest.php`, `tests/Unit/RfqStatusTest.php`
- `tests/Feature/Database/ModelRelationshipTest.php`, `tests/Feature/Database/RolePermissionSeederTest.php`
- `tests/Integrity/IntegrityTestCase.php`, `SchemaStructureTest.php`, `ConstraintBehaviourTest.php`
- `boost.json`

**File diubah**
- `database/migrations/0001_01_01_000000_create_users_table.php`, `app/Models/User.php`, `database/factories/UserFactory.php`
- `database/seeders/DatabaseSeeder.php`: tidak lagi membuat user uji dengan password `password`
- `app/Providers/AppServiceProvider.php` (morph map)
- `config/database.php`, `config/app.php`, `config/filesystems.php`, `phpunit.xml`
- `composer.json`/`composer.lock` (laravel/boost dev), `CLAUDE.md`/`AGENTS.md` (digenerate Boost)
- Dokumen: `docs/PROJECT_STATUS.md`, `docs/DECISION_REGISTER.md`, `docs/TEST_REPORT.md`, `docs/PROJECT_SETUP.md`

**Perintah dijalankan**
- `composer require laravel/boost --dev`, `php artisan boost:install --guidelines`
- `php artisan make:model <Model> --factory` (26×)
- `php artisan migrate --pretend`, `php artisan migrate` (pada `intansejati_dev`)
- `php artisan db:seed`
- `php artisan test` (semua suite)
- `vendor/bin/pint app database tests config`
- Uji rollback penuh: `migrate` → `migrate:rollback` → `migrate` pada file SQLite sementara di scratchpad (bukan MariaDB)

**Catatan jujur**
- Pengecekan nama database tepat sebelum `migrate` gagal karena quoting PowerShell. Koneksi yang dipakai sama dengan yang diverifikasi sebelumnya (`.env` tidak berubah), dan `db:show` sesudahnya mengonfirmasi `intansejati_dev`.
- `migrate:fresh` dan rollback penuh tidak pernah dijalankan di MariaDB.

## 2026-11-25 — Phase A: finalisasi spesifikasi database

**Pekerjaan**
- Audit workspace:
  - tidak ada Git repository;
  - ada `docs.zip`, berkas `PLANING`, `AGENTS.md`/`CLAUDE.md` berisi bootstrap Laravel Boost;
  - 3 migration bawaan Laravel belum dijalankan;
  - hanya model `User` bawaan.
- Verifikasi environment (perintah read-only; detail di TEST_REPORT).
- Revisi dokumen 22 (klasifikasi koreksi vs keputusan owner, audit konsistensi, register untuk spesifikasi).
- Pembuatan spesifikasi final 23 dan dokumen manajemen proyek.

**File dibuat**
- `docs/architecture/23-final-database-specification.md`
- `docs/PROJECT_STATUS.md`, `docs/IMPLEMENTATION_LOG.md`, `docs/DECISION_REGISTER.md`, `docs/TEST_REPORT.md`, `docs/DEPLOYMENT_CHECKLIST.md`

**File diubah**
- `docs/architecture/22-schema-technical-design-correction.md`. Salinan versi pertama ada di scratchpad sesi, bukan di workspace.

**Perintah dijalankan**
- `php -v`, `composer -V`, `node -v`, `npm -v`, `php artisan --version`, `composer show`, `npm ls`
- `Get-Service MariaDB-IntanSejati-Dev` (status saja)
- `php artisan tinker` untuk query read-only `SELECT DATABASE(), VERSION(), …` dan `information_schema`
- `php artisan test`

**Tidak dilakukan (sengaja)**
- Tidak ada migration, perubahan `.env`/config, `composer require`, atau `composer run setup`.
- Laravel Boost (diminta `AGENTS.md`/`CLAUDE.md`) belum dipasang. Pemasangannya menambah dependency dev dan file konfigurasi, dan akan dilakukan pada awal Phase B bersama perubahan kode pertama.
- Tidak menyentuh MYSQL_FINAPP, SQL Server, WordPress, atau Plesk.
