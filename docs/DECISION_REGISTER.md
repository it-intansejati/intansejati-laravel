# Decision Register — PT Intan Sejati Laravel

Terakhir diperbarui: 2026-11-25.

Register ini merangkum status setiap keputusan. Detail teknis ada di `docs/architecture/22-schema-technical-design-correction.md` (22) dan `docs/architecture/23-final-database-specification.md` (23).

Status yang dipakai:
- **LOCKED**: keputusan final dari owner.
- **DECIDED-TECH**: keputusan teknis dalam kewenangan teknis, terdokumentasi.
- **PENDING OWNER**: menunggu persetujuan owner; default dipakai sebagai rekomendasi.
- **SUPERSEDED**: pernyataan lama yang digantikan.

---

## 1. Keputusan terkunci (LOCKED)
| ID | Keputusan | Sumber |
|---|---|---|
| L1 | Stack: Laravel 13.44.1, PHP 8.3.28, Blade, Livewire 4.4.10, Tailwind 4.3.5, Vite 8.3.8, MariaDB 10.11, modular monolith, custom admin Livewire (tanpa Filament) | PLANING §2, 11:3-9, TECHNICAL_DECISIONS |
| L2 | Baseline 32 tabel domain; tanpa page_revisions, counter RFQ, polymorphic media | 13:6-56, 17:79-86 |
| L3 | PK/FK BIGINT UNSIGNED | 17:80 |
| L4 | `rfq_items/rfq_attachments/rfq_activities.rfq_id` ON DELETE RESTRICT | 17:88-91 |
| L5 | SET NULL: `rfq_items.product_id`, `rfqs.assigned_user_id`, `rfq_attachments.uploaded_by`, `rfq_activities.user_id` | 17:92-95 |
| L6 | Nomor `RFQ-YYYY-{id padded 6}`, AUTO_INCREMENT global, tanpa reset/MAX(id)+1/counter, gap valid | 17:97-102 |
| L7 | Temporary UUID unik, tidak pernah ter-commit; tahun RFQ Asia/Jakarta, penyimpanan UTC | Prompt Phase 4.2.4 |
| L8 | 7 role; Sales hanya assigned (view, update_status, view_internal), tanpa view_all/assign/download_attachment/export; Sales Manager 7 permission RFQ | 07:99-117, 17:21-31 |
| L9 | Authorization = permission + data scope di Policy/Gate dan query | 07:5-10 |
| L10 | Slug soft-deleted tetap reserved; restore cek konflik | 17:117-121 |
| L11 | Tanpa hard delete RFQ via CRUD; purge terkontrol | 17:110-115 |
| L12 | Attachment RFQ di private storage | 11:39-41 |
| L13 | SEO polymorphic tanpa FK fisik, target pages/products/articles/galleries | 13:66-73 |
| L14 | `ip_hash BINARY(32)` HMAC; `permissions.slug` identifier unik dan `name` label; SHA-256 BINARY(32) untuk hash URL | Prompt Phase 4.2.4 |

## 2. Keputusan teknis (DECIDED-TECH)
- C1–C28: lihat 22 §10.1. Ringkasnya: koreksi FK, urutan migration (media #2), penamaan constraint, tanpa ON UPDATE, DATETIME UTC dikelola Eloquent, tanpa index VARCHAR(2048), normalisasi URL, purge states, anonimisasi anchor, collation `utf8mb4_unicode_ci`, status key snake_case, CHECK constraint.
- D1–D12: lihat 23 §2. Ringkasnya: engine/timezone koneksi, index minimal, created_at NOT NULL untuk append-only, CHECK redirects, satu migration per tabel, disk `rfq_private`, strategi test.

## 3. Keputusan owner

**P1–P9 DISETUJUI owner pada 2026-11-25 ("Setuju semua p1-p9") dan sudah diimplementasikan di Phase B.**

| ID | Pertanyaan | Keputusan | Memengaruhi schema? |
|---|---|---|---|
| P1 | Tambah `redirects.old_url_hash BINARY(32) NOT NULL` | Ya | Ya |
| P2 | Matriks soft delete (23 §6) | Ya | Ya |
| P3 | Email user soft-deleted tetap reserved | Ya | Tidak (perilaku) |
| P4 | Satu kategori per artikel | Ya | Ya |
| P5 | Kategori produk many-to-many + `parent_id` opsional | Ya | Ya |
| P6 | `products.sku` nullable unique | Ya | Ya |
| P7 | Field manufacturing sesuai 18 untuk MVP | Ya | Ya |
| P8 | Tabel framework Laravel (sessions, cache, jobs, dll.) di luar hitungan 32 tabel domain | Ya, pertahankan bawaan Laravel | Ya (jumlah tabel fisik) |
| P9 | Strategi test DB: jalankan migration di `intansejati_dev` (saat ini kosong), test integritas memakai transaksi rollback; tanpa `migrate:fresh` | Ya. Alternatif: buat `intansejati_test` | Tidak |

### Keputusan bisnis yang tidak memengaruhi schema
Keputusan ini memblokir fitur, bukan migration.

| ID | Keputusan | Default aman sementara | Memblokir |
|---|---|---|---|
| O1 | Angka retensi RFQ/attachment/activity | Tidak ada purge otomatis (simpan semua) | Purge service |
| O2 | Ukuran maksimum & MIME attachment | Rekomendasi: PDF, JPG/JPEG, PNG, DOCX, XLSX; maks 10 MB per file, 5 file per RFQ; tolak executable/arsip | Upload RFQ |
| O3 | Record attachment setelah file dihapus | Hapus record | Purge |
| O4 | Retensi activity vs RFQ | Opsi A (anchor) | Purge |
| O8 | PII di `rfq_activities.note` | Larang + redaksi oleh purge | Input/purge |
| O9 | Placeholder anonimisasi; `rfq_number` di log purge | `[dihapus]`; boleh | Purge |
| O12 | Kewenangan Administrator atas users/roles | Semua CMS + users/roles, kecuali memberi/mencabut role `super_admin` | Seeder permission |
| O13 | Lokasi menu, daftar settings, status contact, notifikasi | `header`/`footer`; settings menyusul; contact `new/read/handled/spam`; notifikasi email ke Sales Manager + PIC, tanpa WhatsApp | Seeder/fitur |

### Pemetaan ID lama (22 revisi pertama) → status sekarang
- O5 → P2. O6 → P3. O7 → C11. O10 → C18.
- O11 → P4–P7 dan O13. Page revisions sudah LOCKED (17:83).
- T1 → C24. T2 → C14. T3 → P1. T4 → C20. T5 dan T9 → C22. T6 → C21. T7 → C5. T8 → C19. T10 → C23.
- T11–T15: implementasi Phase B/C.

### Keputusan teknis Phase B (DECIDED-TECH)
| ID | Keputusan | Dasar |
|---|---|---|
| D13 | Content Editor mendapat `menus.*` selain `pages.*` | Matrix 07:125 "Pages/Menus — Content Editor: Semua"; daftar 07:144 tidak menyebut menus |
| D14 | `dashboard.view` diberikan ke ketujuh role | Semua role admin perlu halaman awal; matrix 07:122 menandai "Eksplisit", dan ini pemberian eksplisit. Viewer tidak mendapat permission lain |
| D15 | Administrator mendapat seluruh 71 permission (default O12, masih menunggu owner). Larangan memberi/mencabut role `super_admin` akan ditegakkan di Policy (Phase C) | 07:131-137, O12 |
| D16 | Katalog role/permission tunggal: `app/Support/PermissionCatalog.php`; seeder idempotent (updateOrCreate by slug, sync) | 16:212-215 |
| D17 | Status RFQ dan purge memakai backed enum PHP (`app/Enums`) | Nilai tersimpan tetap VARCHAR (G8) |
| D18 | Laravel Boost dipasang hanya untuk guidelines (`boost:install --guidelines`); tanpa skills/MCP | Instruksi CLAUDE.md; perubahan minimal |
| D19 | Pint tanpa `--dirty` karena workspace belum memakai Git | `--dirty` membutuhkan Git |

### Keputusan teknis Phase C (DECIDED-TECH)
| ID | Keputusan | Dasar |
|---|---|---|
| D20 | Login admin di `/admin/login` (Livewire). Rate limit 5 percobaan/60 detik per email+IP. Pesan gagal generik (tidak membedakan password salah, akun nonaktif, atau akun terhapus). Session diregenerasi setelah login | 10:3-10, 08:124 |
| D21 | Login gagal dicatat di `activity_logs` dengan email (huruf kecil) dan IP masked, **tanpa password** | Audit keamanan; minimisasi data |
| D22 | Super Admin: `hasPermission()` selalu true untuk akun aktif. Aturan bisnis tetap berlaku untuk semua: RFQ tidak bisa dihapus via CRUD (`RfqPolicy::delete` = false) | 07:14, 17:111 |
| D23 | Super Admin pertama dibuat lewat `php artisan app:create-super-admin`. Password dari prompt tersembunyi atau `--password-env=VAR`, minimal 12 karakter dengan huruf besar-kecil, angka, dan simbol. Command menolak bila Super Admin sudah ada. Tanpa pengecekan password bocor (HIBP) karena itu layanan eksternal | 16:191-202 |
| D24 | Security headers: nosniff, X-Frame-Options SAMEORIGIN, Referrer-Policy, Permissions-Policy, HSTS (HTTPS saja). Area admin `noindex` + `no-store`. **CSP ditunda ke Phase G** karena Livewire/Alpine memerlukan kebijakan yang diuji | 10:25-30 |
| D25 | Assign PIC memerlukan `rfqs.assign` **dan** `rfqs.view_all` | 07:109, 07:133 |
| D26 | Teks UI admin berbahasa Indonesia. Pesan validasi bawaan framework masih bahasa Inggris sampai file bahasa `id` ditambahkan (Phase D) | — |
| D27 | Palet admin netral (slate) tanpa logo, menunggu brand guideline (AD-12, 11:47-49) | 11:47-49 |
| D28 | Sidebar dibangun dari `App\Support\AdminNavigation`: item muncul hanya bila route ada dan user memiliki permission. Setiap route tetap memeriksa permission/policy sendiri | 07:10 |

### Keputusan teknis Phase D — modul Users & Roles (DECIDED-TECH)
| ID | Keputusan | Dasar |
|---|---|---|
| D29 | Hanya Super Admin yang dapat memberi/mencabut role `super_admin` atau mengubah/menghapus akun Super Admin | 07:15 "sesuai kewenangan"; mencegah eskalasi |
| D30 | Tidak ada yang dapat menonaktifkan/menghapus akunnya sendiri; Super Admin aktif terakhir tidak dapat dinonaktifkan, dihapus, atau kehilangan role | Mencegah lockout |
| D31 | Hapus pengguna = soft delete (P2) + restore; tanpa hapus permanen dari UI. Email akun terhapus tetap reserved (P3) | P2, P3 |
| D32 | Perubahan password/role/status mengakhiri sesi lain user tersebut (hapus baris `sessions` + rotasi `remember_token`); sesi admin yang sedang mengedit dipertahankan | 10:10 |
| D33 | Role tidak dapat ditambah/dihapus/diganti nama dari UI (tujuh role final). Permission `roles.create`/`roles.update`/`roles.delete` belum dipakai; menambah role memerlukan persetujuan owner | 07:12-20, L8 |
| D34 | Permission role dapat diubah oleh pemegang `roles.manage_permissions`, kecuali role `super_admin`, dan non-Super-Admin tidak dapat mengubah role yang dimilikinya sendiri. UI menandai bila berbeda dari default 07 dan menyediakan "Kembalikan ke default". Setiap perubahan dicatat (added/removed) | Mencegah eskalasi diri; audit 07:156 |
| D35 | Password yang diset admin: minimal 12 karakter dengan huruf besar-kecil, angka, dan simbol (sama dengan D23) | 10:5 |

### Keputusan Phase D — modul Media Library
| ID | Keputusan | Dasar |
|---|---|---|
| D36 | **Disetujui owner 2026-11-25:** media publik hanya JPG, PNG, WebP, maksimal 5 MB per file. SVG dan GIF ditolak | Rekomendasi diterima ("lanjut") |
| D37 | Validasi dua lapis: (1) aturan `mimes` + `mimetypes` + `max` saat unggah; (2) inspeksi isi file dengan `getimagesize()` di `MediaLibrary`, termasuk batas dimensi 10.000 px. Ekstensi file asli tidak dipercaya | 10:30 |
| D38 | Nama simpan acak 40 karakter huruf kecil di `media/YYYY/MM/`; nama asli hanya untuk tampilan (path dibuang); checksum SHA-256 dicatat | 22 §5.1 |
| D39 | Hapus media ditolak bila dirujuk salah satu dari 10 kolom (termasuk kolom SET NULL) dengan daftar pemakaian. Baris DB dihapus dulu, lalu file. File yang gagal dihapus dibersihkan `app:prune-orphan-media` (laporan saja, hapus hanya dengan `--force`, masa tenggang 24 jam) | 22 §5.3 |
| D40 | Tanpa resize/konversi/strip metadata gambar karena ekstensi GD/Imagick tidak tersedia di PHP lokal. **Risiko:** metadata EXIF (termasuk lokasi GPS) pada JPG ikut terpublikasi. Mitigasi: pengguna diminta mengunggah gambar yang sudah diekspor; pemrosesan otomatis ditambahkan bila GD tersedia di hosting (diperiksa di Phase I) | Lingkungan lokal |

### Keputusan Phase D — modul Pages
| ID | Keputusan | Dasar |
|---|---|---|
| D41 | Rich text disanitasi dengan `App\Support\HtmlSanitizer` (allowlist berbasis ext-dom, tanpa dependency baru): tag p, h2–h4, strong/b, em/i, u, s, ul/ol/li, blockquote, a, hr, table. Atribut hanya `a[href,title]` dan `colspan/rowspan`. href hanya http(s), mailto, tel, relatif, #anchor. Gambar di dalam isi belum diizinkan | 10:27; aturan "tanpa dependency baru tanpa persetujuan" |
| D42 | Editor isi saat ini textarea HTML. **Editor WYSIWYG memerlukan dependency npm baru → keputusan owner P10** | Aturan dependency |
| D43 | Halaman tampil di `/{slug}`. Slug top-level yang dicadangkan: admin, api, build, storage, livewire, up, login, logout, produk, manufaktur, berita, galeri, kontak, rfq, cari, sitemap, robots | 03:3-19 |
| D44 | Halaman baru boleh dibuat sebagai Draft dengan `pages.create`; status lain dan setiap perubahan status memerlukan `pages.publish` | 07:45-49 |
| D45 | `published_at` diinput dalam WIB dan disimpan UTC; Terbit tanpa waktu = sekarang; waktu di masa depan = terjadwal (scope `Page::published()`) | 23 G6, C6 |
| D46 | Field SEO dasar (meta title/description, canonical, robots, OG image) tertanam di form konten; tersimpan hanya bila user memiliki `seo.update`. Canonical harus URL http(s) | 07:84-85 |
| D47 | Tidak ada hapus permanen halaman dari CMS (soft delete + restore; slug tetap dicadangkan). Restore tetap memeriksa konflik slug secara defensif | 17:117-121 |
| D48 | Pemilih media memakai Media Library yang ada (upload tetap terpusat di modul Media); properti yang boleh diisi dibatasi allowlist per form | Satu jalur validasi upload |

### Keputusan Phase D — modul Menus
| ID | Keputusan | Dasar |
|---|---|---|
| D49 | Satu menu per lokasi (`header`, `footer`; default O13). Ditegakkan dengan validasi unik lokasi | O13 |
| D50 | Item menu menunjuk tepat satu target: halaman (yang belum dihapus), route publik dari allowlist `PublicRoutes::MENU_TARGETS`, atau URL aman (`SafeLinkUrl`: path relatif `/…`, `#anchor`, atau http(s); menolak `javascript:`, `data:`, `//host`, backslash, spasi) | 03:3-19, keamanan |
| D51 | Kedalaman item maksimal 2 level; induk harus item level atas pada menu yang sama. Menghapus induk memindahkan sub-item ke level atas (FK SET NULL) | 18:217 |
| D52 | Mengaktifkan/menonaktifkan menu memerlukan `menus.publish`; mengelola item = `menus.update`; menu baru default Nonaktif. Hapus menu = permanen beserta item (tanpa soft delete, P2) | 07:50-54, P2 |
| D53 | Route publik yang belum dibuat (Phase E) boleh dipilih; item tersebut tidak ditampilkan sampai route tersedia | Rencana Phase E |
| D54 | Default P10 sementara: editor isi tetap textarea HTML (tidak ada dependency baru sampai owner menjawab) | Aturan dependency |

### Keputusan Phase D — modul Kategori Produk & Produk
| ID | Keputusan | Dasar |
|---|---|---|
| D55 | Kategori produk bertingkat maksimal 2 level (P5 tidak menentukan kedalaman; mengikuti menu D51 dan URL `/produk/{kategori}`). Induk harus kategori level atas yang belum dihapus; kategori yang punya sub-kategori (termasuk yang terhapus) tidak bisa menjadi sub-kategori | P5, 03:7-9 |
| D56 | Status kategori (draft/terbit/arsip) diatur dengan `categories.update`, karena katalog permission tidak memiliki `categories.publish`. Tidak menambah permission (keputusan RBAC tetap) | 07:61-64, L-RBAC |
| D57 | Kategori dihapus secara soft delete hanya bila tidak punya sub-kategori aktif. Kategori dipulihkan hanya bila induknya aktif. Tautan produk ke kategori terhapus dipertahankan saat produk disimpan, sehingga pulih otomatis | P2, integritas data |
| D58 | Slug produk dan kategori tidak top-level (di bawah `/produk`), sehingga tidak memakai daftar reserved top-level. SKU opsional, unik termasuk produk terhapus (P6), dan di-trim | P6, 03:7-9 |
| D59 | Mengubah status produk memerlukan `products.publish`; mengubah tanda unggulan memerlukan `products.feature`. Keduanya dicatat terpisah di activity log | 07:55-60 |
| D60 | Galeri produk memakai media yang sudah ada di Media Library (upload tetap satu pintu, D37): maksimal 30 gambar, satu gambar unggulan, urutan, caption, dan alt khusus. Baris dicocokkan per `media_id` (unik per produk), bukan id dari browser. Spesifikasi: maksimal 50 baris label/nilai/satuan, tanpa atribut reusable (13:186) | D37, 13:75, 13:186 |
| D61 | Kategori dan produk tidak diisi data contoh. Data asli menunggu owner atau migrasi WordPress (Phase H) | Larangan mengarang fakta |

### Keputusan Phase D — modul Manufaktur
| ID | Keputusan | Dasar |
|---|---|---|
| D62 | Section tampil di `/manufaktur/{slug}` (03:10-14). Slug section dan item unik masing-masing termasuk yang terhapus, tidak top-level. Tidak ada section yang dibuat otomatis; empat section contoh di sitemap dibuat owner sesuai konten terverifikasi | 03:10-14, larangan mengarang fakta |
| D63 | Section maupun item memakai permission `manufacturing.*`. Mengubah status memerlukan `manufacturing.publish`. Sesuai mapping RBAC yang disepakati, default hanya Super Admin dan Administrator yang memiliki akses ini (Content Editor dan Marketing tidak) | 07:65-69, PermissionCatalog |
| D64 | Section dihapus (soft) hanya bila tidak punya item aktif. Item di section terhapus tidak dapat dibuka atau diedit sampai section dipulihkan. Item dapat dipindah ke section aktif lain | P2, integritas data |
| D65 | Deskripsi section = teks biasa (maks. 2.000). Deskripsi item = HTML tersanitasi (maks. 20.000 karakter, muat di kolom TEXT). Gambar item maksimal 30 dari Media Library, dengan urutan dan keterangan, disinkronkan per `media_id` (PK komposit) | D41, D37, 23 §4 |

### Keputusan Phase D — modul Berita
| ID | Keputusan | Dasar |
|---|---|---|
| D66 | Artikel tampil di `/berita/{slug}` (03:15-16). Tepat satu kategori (P4); isi wajib dan ditolak bila kosong setelah disanitasi; penulis = pembuat artikel, tidak berubah saat diedit | P4, 03:15-16, D41 |
| D67 | Kategori dan tag artikel tidak punya permission sendiri. Dipetakan ke `articles.update` (tambah/ubah) dan `articles.delete` (hapus/pulihkan). Tidak ada permission baru (RBAC tetap) | 07:70-74, L-RBAC |
| D68 | Status kategori artikel `active`/`inactive` (default skema). Kategori nonaktif tidak bisa dipilih untuk artikel lain, tetapi tetap valid untuk artikel yang sudah memakainya | 23 §4.18 |
| D69 | Kategori artikel hanya dapat dihapus (soft) bila tidak dipakai artikel aktif. Artikel di kategori terhapus tidak dapat dipulihkan sampai kategorinya dipulihkan | FK RESTRICT (P4), P2 |
| D70 | Tag dihapus secara soft delete, dan tautan artikel tetap disimpan sehingga tag kembali saat dipulihkan. Tag baru dapat dibuat langsung dari form artikel (nama yang sudah ada dipilih ulang; nama tag terhapus ditolak dengan petunjuk pulihkan). Maksimal 30 tag per artikel | P2, kegunaan |

### Keputusan Phase D — modul Galeri
| ID | Keputusan | Dasar |
|---|---|---|
| D71 | Galeri tampil di halaman `/galeri` (03:17). Slug galeri unik termasuk yang terhapus, tidak top-level; URL detail per galeri ditentukan di Phase E | 03:17 |
| D72 | Galeri berisi maksimal 100 gambar dari Media Library, dengan urutan, keterangan, dan alt khusus. Baris dicocokkan per `media_id` (unik per galeri), bukan id dari browser. Sampul opsional. Deskripsi teks biasa (maks. 2.000) | D37, D60 |
| D73 | Status galeri dan waktu terbit WIB/terjadwal mengikuti pola halaman/produk/artikel; perubahan status memerlukan `galleries.publish` | 07, D44 |

### Keputusan Phase D — modul RFQ admin
| ID | Keputusan | Dasar |
|---|---|---|
| D74 | Semua perubahan RFQ setelah submit lewat `RfqWorkflow`: transaksi + `lockForUpdate`, transisi dicek terhadap status terbaru di database, dan setiap perubahan menambah satu baris `rfq_activities` (append-only). RFQ tidak dicatat di `activity_logs` kecuali ekspor lintas-RFQ | 08 §Status, §Kebijakan rfq_activities |
| D75 | Status Rejected dan Cancelled wajib disertai alasan (disimpan di `note` aktivitas) | 08 §Workflow langkah 9 |
| D76 | Kandidat PIC = pengguna aktif, belum dihapus, yang memiliki `rfqs.view`. Menetapkan/mengganti/melepas PIC memerlukan `rfqs.assign` + `rfqs.view_all` (D25); aktivitas `assigned` menyimpan id PIC lama/baru | 08 §Keputusan PIC utama |
| D77 | Catatan internal dilihat dan diedit dengan `rfqs.view_internal`. Aktivitas `internal_note_added` hanya mencatat bahwa catatan berubah, bukan isinya (tidak menggandakan PII, default O8) | 08 §Keputusan internal notes, O8 |
| D78 | "Catat kontak pelanggan" (aktivitas `contacted_customer`) memerlukan `rfqs.update_status` dalam data scope | 08 §Aktivitas wajib |
| D79 | Unduh lampiran: route khusus dengan login + `rfqs.download_attachment` + data scope, lampiran harus milik RFQ tersebut, hanya status `retained` (lainnya 410), selalu sebagai attachment `application/octet-stream` dengan `nosniff` dan `no-store`, throttle 30/menit, dan setiap unduhan dicatat (`attachment_downloaded`) | 08 §Proteksi attachment, L12 |
| D80 | Ekspor CSV: hanya dalam data scope dan filter aktif, maksimal 5.000 baris, tanpa pesan pelanggan dan catatan internal, sel diawali `= + - @` diberi prefiks `'` (anti formula injection). Setiap RFQ yang diekspor mendapat aktivitas `exported`; `activity_logs` mencatat jumlah dan filter (tanpa isi kata pencarian) | 08 §Aktivitas wajib, keamanan |
| D81 | Halaman detail memuat ulang RFQ dalam data scope pada setiap request, sehingga Sales yang di-reassign langsung kehilangan akses (404/403) | 07 data scope |

### Keputusan Phase D — modul Pesan Kontak
| ID | Keputusan | Dasar |
|---|---|---|
| D82 | Status pesan `new`, `read`, `handled`, `spam` (default O13). Membuka pesan berstatus `new` menandainya `read`, hanya bila pengguna memiliki `contact_messages.update` (pengguna lihat-saja tidak mengubah data). Spam disembunyikan dari tampilan default | O13 |
| D83 | Status `handled` mencatat `handled_by`/`handled_at`; berpindah dari `handled` mengosongkannya. Setiap perubahan status dicatat di `activity_logs` hanya dengan from/to, tanpa data pribadi pengirim | O8 (prinsip minim PII) |
| D84 | Hapus = soft delete dan bisa dipulihkan. Hapus permanen menjadi bagian proses retensi (O1), bukan CMS | P2, O1 |
| D85 | Ekspor CSV pesan kontak: sesuai filter, maks. 5.000 baris, tanpa `ip_hash` dan URL asal. Helper `CsvExport` (BOM + anti formula injection) dipakai bersama dengan ekspor RFQ | D80 |
| D86 | Sesuai mapping RBAC yang disepakati, Pesan Kontak default hanya dapat diakses Super Admin dan Administrator | PermissionCatalog |

### Keputusan Phase D — modul SEO & Redirect
| ID | Keputusan | Dasar |
|---|---|---|
| D87 | Halaman SEO terpusat (halaman, produk, artikel, galeri) agar pemegang `seo.update` dapat mengisi metadata tanpa izin modul konten. `seo.view` saja = lihat. Filter "belum lengkap" = meta title atau description kosong | 07 (Marketing: seo.*), 04 |
| D88 | Field `og_title` dan `og_description` (sudah ada di skema) ditambahkan ke editor SEO bersama, sehingga juga tersedia di form halaman/produk/artikel/galeri | 23 §4.29 |
| D89 | Redirect: `old_url` = path di situs ini (+query), diawali `/`, tanpa `#`/spasi/karakter kontrol; beranda dan path sistem (`/admin`, `/livewire`, `/storage`, `/build`, `/up`) ditolak. `new_url` = path relatif atau http(s) (`SafeLinkUrl`) dan tidak boleh sama dengan `old_url` setelah normalisasi | C20, 22 §7.3, keamanan |
| D90 | Duplikat dideteksi lewat hash normalisasi + method (hanya `GET` yang dikelola). Hash sama tetapi bentuk normal berbeda = collision: ditolak, dilaporkan ke log error, tidak menimpa. UNIQUE database menjadi pengaman race | 22 §7.4 |
| D91 | 410 tidak menyimpan URL tujuan (CHECK D5). Redirect tanpa soft delete (P2): Nonaktifkan untuk sementara, Hapus = permanen dengan konfirmasi; semua tercatat di activity log | P2, D5 |
| D92 | Penerapan redirect ke pengunjung (fallback 404 → cari hash aktif → 301/302/410 + `hit_count`) dikerjakan di Phase E bersama route publik | Urutan fase |

### Keputusan Phase D — Settings, Log Aktivitas, Dashboard
| ID | Keputusan | Dasar |
|---|---|---|
| D93 | Daftar key settings didefinisikan di kode (`SettingsCatalog`), dalam 5 kelompok: umum, perusahaan, media sosial, notifikasi, SEO default. Semua nilai awal kosong (tidak ada fakta perusahaan yang dikarang). Baris tabel baru dibuat saat nilai pertama disimpan. Key di luar katalog diabaikan. Daftar final menunggu owner (O13) | O13, larangan mengarang fakta |
| D94 | Settings tidak pernah menyimpan secret (password, API key); kredensial tetap di `.env`. Setiap key bertanda publik/internal; hanya publik yang tersedia untuk website (`SiteSettings::publicValues()`). Email notifikasi bersifat internal | 23 §4.31, 18:757 |
| D95 | `seo_allow_indexing` default mati: website baru tidak diindeks sampai owner menyetujui peluncuran/cutover | Larangan cutover tanpa owner |
| D96 | Log aktivitas hanya-baca (tidak ada edit/hapus). Filter modul, pengguna/sistem, dan rentang tanggal WIB. Ekspor CSV memerlukan `activity_logs.export` (maks. 10.000 baris) dan dicatat | 07, AD-17 |
| D97 | Kartu dashboard tertaut ke modulnya; daftar 5 RFQ terbaru mengikuti data scope | 04 |

### Keputusan Phase E — website publik
| ID | Keputusan | Dasar |
|---|---|---|
| D98 | Website publik dirender server (Blade + controller), tanpa Livewire. URL: `/`, `/produk`, `/produk/{kategori}`, `/produk/{kategori}/{slug}`, `/manufaktur`, `/manufaktur/{section}`, `/berita` (`?kategori=`), `/berita/{slug}`, `/galeri`, `/galeri/{slug}`, `/kontak`, `/sitemap.xml`, `/{slug}` (halaman, paling akhir) | 03:3-19, 04 Rekomendasi Livewire |
| D99 | Hanya konten terbit (dan tidak terjadwal) yang dapat diakses; lainnya 404. Produk tampil hanya bila punya kategori terbit; sub-kategori tampil hanya bila induknya terbit. URL kanonis produk memakai kategori utama = kategori terbit dengan `sort_order` terkecil, lalu nama. Artikel di kategori terhapus tidak tampil | Spesifikasi status, 03 |
| D100 | Redirect dijalankan pada setiap 404 publik (exception handler): cari hash path+query, path, lalu path dengan trailing slash dibalik (server web bisa menambah/menghapusnya); verifikasi bentuk normal; hanya GET/HEAD; `/admin` dan `/livewire` tidak pernah dialihkan; hit dihitung dengan increment mentah (tanpa mengubah `updated_at`); 410 menampilkan halaman "sudah tidak tersedia" | 22 §7.4, D92 |
| D101 | HTML konten disanitasi ulang saat ditampilkan (pertahanan berlapis untuk data hasil migrasi WordPress atau perubahan langsung di DB) | D41 |
| D102 | Sebelum peluncuran disetujui (`seo_allow_indexing` mati), semua respons publik membawa `X-Robots-Tag: noindex, nofollow` dan meta robots noindex. Sitemap tidak memuat konten dengan robots `noindex`. `public/robots.txt` bawaan (mengizinkan semua) tidak diubah; penggantiannya masuk checklist peluncuran | D95, larangan cutover |
| D103 | Tidak ada klaim perusahaan di template. Nama situs default "PT Intan Sejati" (nama proyek); tagline, alamat, kontak, dan media sosial hanya tampil bila diisi di Settings | Larangan mengarang fakta |
| D104 | Dengan route fallback publik, `GET /admin/logout` kini 404 (sebelumnya 405). Logout tetap hanya lewat POST; test diperbarui untuk membuktikan GET tidak mengeluarkan pengguna | Phase C |
| D105 | Menu publik memakai elemen `<details>` (tanpa JavaScript). Alpine hanya dimuat Livewire pada halaman yang memiliki komponen, dan tidak ada dependency baru | Aturan dependency |

### Keputusan Phase F — form kontak dan RFQ publik
| ID | Keputusan | Dasar |
|---|---|---|
| D106 | `ip_hash` = HMAC-SHA256 IP dengan kunci terpisah untuk RFQ dan kontak, diturunkan dari `APP_KEY` lewat HKDF (`IpHasher`). IP mentah tidak disimpan, tidak ada secret baru, `.env` tidak diubah. Konsekuensi: rotasi `APP_KEY` memutus korelasi hash lama (dapat diterima, karena hash hanya untuk anti-abuse) | 23 §4.24/§4.28, 22 |
| D107 | Anti-spam: honeypot, waktu isi minimal 3 detik, rate limit per jam (10 per hash IP, 5 per email) untuk tiap form. CAPTCHA tidak dipasang karena butuh layanan pihak ketiga (keputusan owner baru O14) | 08 §Proteksi spam |
| D108 | Form publik meminta persetujuan pemakaian data (checkbox wajib). Tidak ada email konfirmasi ke pelanggan (08: opsional, harus disetujui) | 08 §Notifikasi, prinsip PDP |
| D109 | Nomor RFQ: insert dengan nilai sementara unik (UUID hex 32), lalu diubah menjadi `RFQ-{tahun WIB}-{id 6 digit}` dalam transaksi yang sama, bersama item, lampiran, dan aktivitas `created`/`attachment_uploaded`. Bila transaksi gagal, file yang sudah tersimpan dihapus | L6, L7 |
| D110 | Item RFQ: produk terbit dari katalog (nama, SKU, dan spesifikasi di-snapshot) atau nama bebas; jumlah > 0 (maks. 3 desimal); target tidak di masa lalu (WIB); maksimal 10 item | 08 §rfq_items |
| D111 | Lampiran RFQ memakai **rekomendasi default O2** (PDF, JPG/JPEG, PNG, DOCX, XLSX; 10 MB; 5 file) di `config/rfq.php` sampai owner memutuskan. Validasi dua lapis: ekstensi + ukuran, lalu isi file (MIME finfo, header PDF, `getimagesize`, struktur ZIP Office). Disimpan di disk privat `rfq_private/{Y}/{m}/{acak}.{ext}` dengan checksum SHA-256; nama asli dibersihkan dari path | O2, 08 §Proteksi attachment, L12 |
| D112 | Notifikasi internal (O13): RFQ baru → Sales Manager aktif + daftar email di Settings; RFQ ditugaskan → PIC; pesan kontak → daftar email di Settings. Isi email minimal (nomor/perusahaan atau subjek + tautan admin). Pengiriman sinkron; kegagalan dicatat ke log tanpa menggagalkan submit/aksi admin | 08 §Notifikasi, O13 |

### Keputusan Phase G — hardening
| ID | Keputusan | Dasar |
|---|---|---|
| D113 | Content-Security-Policy same-origin untuk semua respons web: `default-src 'self'`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'self'`, gambar `self data: blob:`. `script-src` memuat `'unsafe-inline' 'unsafe-eval'` karena Livewire/Alpine membutuhkannya; pengetatan dengan nonce/CSP build ditunda. CSP tidak dikirim saat Vite dev server aktif. Wajib diuji di browser saat staging | D24, 10:25-30 |
| D114 | Terjemahan bahasa Indonesia di `lang/id` (validasi lengkap terhadap file bawaan framework, auth, pagination, passwords). `lang/` adalah folder standar Laravel (`lang:publish`). Aktif dengan `APP_LOCALE=id` di `.env` server, yang diatur saat deploy karena `.env` tidak diubah oleh asisten | D26 |
| D115 | Settings: bila validasi gagal, tab yang berisi field bermasalah pertama otomatis dibuka (error di tab tersembunyi sebelumnya tidak terlihat) | Temuan test Phase G |

### Keputusan Phase H — migrasi WordPress
| ID | Keputusan | Dasar |
|---|---|---|
| D116 | Migrasi memakai command `app:import-wordpress` yang hanya membaca file ekspor WXR lokal (XML diparse dengan `LIBXML_NONET`, entitas eksternal tidak dimuat). WordPress produksi tidak pernah dihubungi; cara memperoleh ekspor diputuskan owner (09: tanpa login admin oleh tim) | 09 §Prinsip, larangan mengubah WP |
| D117 | Default dry run; `--commit` untuk menyimpan. Halaman → Pages, post → Articles (kategori pertama, selain "uncategorized"; tag), Yoast title/description → SEO. **Semua berstatus draf** (tanggal terbit asli disimpan); komentar, author, attachment selain gambar utama, dan halaman demo/template tidak diimpor | 09 §Mapping, larangan mengarang fakta |
| D118 | Slug yang sudah ada (termasuk terhapus) atau slug sistem tidak pernah ditimpa; item dilewati dan dilaporkan, sehingga impor ulang aman. HTML melewati sanitizer; shortcode dan komentar blok dibuang; gambar di dalam isi dilaporkan, tidak dibawa | D41, D43 |
| D119 | Gambar utama diambil dari salinan lokal `wp-content/uploads` (`--uploads`, path dibatasi di folder tersebut) lewat validasi Media Library. Redirect 301 URL lama → URL baru dibuat **nonaktif**, diaktifkan setelah konten diterbitkan; tidak dibuat bila hanya berbeda trailing slash (mencegah loop) | 09 §Tahapan 8-10, D100 |
| D120 | Data contoh (dummy) untuk pratinjau lokal lewat `DemoContentSeeder`: tidak dipanggil `DatabaseSeeder`, hanya berjalan di `APP_ENV=local` dengan database `intansejati_dev`, semua berlabel "Contoh"/slug `contoh-`, tanpa fakta perusahaan (batasan 14), gambar placeholder PNG di `storage/app/public/media/contoh`. Settings tidak diisi (data owner). Idempoten: dilewati bila data contoh sudah ada | Permintaan user 2026-11-26 |
| D121 | Pratinjau lokal memakai foto dari folder `Bahan web` lewat `BahanWebContentSeeder` (khusus `local` + `intansejati_dev`). Folder hanya berisi foto, jadi judul diambil dari nama file/folder dan isi foto; deskripsi berisi catatan "menunggu data resmi", tanpa spesifikasi/kapasitas/sertifikasi (batasan 14). TIF (terlalu besar, bukan format web), grafis stok, dan file teks tidak diimpor. Data contoh (D120) **diarsipkan**, tidak dihapus. Foto hasil cetak memuat merek klien (mis. penerbit, majalah alumni): izin menampilkannya di website publik adalah keputusan owner (O15) | Permintaan user 2026-11-26 |
| D122 | Sumber migrasi konten = **REST API publik WordPress** (dibaca saja, snapshot lokal). File WXR dari owner tidak dipakai untuk impor karena ekspornya terpotong (memori PHP server habis): tanpa halaman inti dan tanpa artikel. Draf/privat WordPress tidak terlihat lewat REST API | Tugas migrasi 2026-11-26 §7 |
| D123 | Importer khusus `app:import-wordpress-site`: peta struktur di `config/wordpress_import.php` (ID WordPress → jenis konten CMS, hanya struktur; semua teks, gambar, tanggal dari snapshot). Pemetaan ID sumber → CMS disimpan di `storage/app/private/wordpress-import/mapping.json` (bukan tabel baru, batasan 9). Dry run default, log JSON per run, slug yang sudah ada tidak ditimpa, rerun tanpa duplikat. Verifikasi TLS selalu aktif; opsi `--ca-bundle` untuk PHP tanpa CA bundle | Tugas migrasi §5 |
| D124 | Halaman WordPress produk → kategori "Ragam Produk" + 4 produk; halaman "Produksi" → 6 bagian manufaktur, item dipecah per paragraf/butir sumber (judul = judul/keterangan gambar/frasa pembuka sumber); 4 halaman profil → Page. Foto di dalam isi artikel → galeri per artikel (isi teks CMS tidak mengizinkan gambar). Item menu lama dinonaktifkan, tidak dihapus. Pengaturan hanya diisi bila kosong | Tugas migrasi §4–5 |
| D125 | Di dev, konten diimpor dengan `--publish` (terbit + redirect aktif) agar bisa ditinjau. Pratinjau `Bahan web` (produk/manufaktur) diarsipkan dan slug bagian "Finishing" pratinjau menjadi `finishing-pratinjau`. Default importer tetap draf + redirect nonaktif untuk staging/produksi | Tugas migrasi §10, D95 |
| D126 | Section beranda "Keunggulan Layanan" dikelola dari menu admin **Card Unggulan** (judul, sub judul, card berurutan: gambar opsional, judul, isi; tambah/hapus/urutkan; maks. 12). Disimpan sebagai satu baris JSON `home_advantages` di tabel `settings` yang ada (tanpa tabel baru; di luar `SettingsCatalog` sehingga tidak muncul di form Pengaturan). Akses memakai permission yang ada (RBAC tidak diubah): lihat `pages.view`, simpan `pages.update` + `pages.publish` (langsung tayang), unggah gambar `media.upload` lewat `MediaLibrary::store()`. Gambar yang dipakai card tercatat di `MediaLibrary::usages()` sehingga tidak bisa dihapus. Teks awal = teks dari owner; card tanpa gambar memakai ikon bawaan | Permintaan owner 2026-11-26; baseline 32 tabel; D-RBAC |
| D127 | Section beranda **Partner Kami** (di bawah Manufaktur) dikelola dari menu admin **Partner Kami**: judul, sub judul, daftar logo berurutan (tambah/hapus/urutkan; maks. 40; nama partner opsional sebagai teks alternatif). Disimpan sebagai satu baris JSON `home_partners` di tabel `settings` (pola D126, tanpa tabel baru). Permission sama dengan D126 (RBAC tidak diubah). Logo lewat `MediaLibrary::store()` dan tercatat di `MediaLibrary::usages()`. Tidak ada nama/logo partner yang diisi otomatis; section disembunyikan selama belum ada logo | Permintaan owner 2026-11-27; baseline 32 tabel; D-RBAC; D126 |

### Pertanyaan owner baru
| ID | Pertanyaan | Rekomendasi | Memblokir? |
|---|---|---|---|
| O14 | Pasang CAPTCHA (mis. Cloudflare Turnstile / Google reCAPTCHA) pada form publik? Memerlukan akun layanan pihak ketiga dan kunci di `.env` | Mulai tanpa CAPTCHA (honeypot + rate limit sudah aktif); pasang bila spam muncul setelah peluncuran | Tidak |
| P10 | Pasang editor WYSIWYG untuk isi halaman/artikel (dependency npm baru)? | Ya: **Trix** (lisensi MIT, ringan, output HTML sederhana yang tetap melewati sanitizer D41). Alternatif: tetap textarea HTML | Tidak; editor HTML sudah berfungsi |

## 4. Superseded (penyelarasan dokumen 05–22)
Dokumen lama tidak ditulis ulang. Pernyataan di kolom pertama digantikan oleh kolom kedua.

| Pernyataan lama | Digantikan oleh |
|---|---|
| 05:150-151, 18 (semua tabel) — `TIMESTAMP`, `created_at DEFAULT CURRENT_TIMESTAMP` | 23 G6: `DATETIME` UTC, dikelola Eloquent |
| 05:168 — RESTRICT untuk user pembuat | SET NULL (23 §5) |
| 05:169 — `rfqs.updated_by` | Kolom tidak ada |
| 05:164, 15:204, 18:739 — UNIQUE `old_url` | `uq_redirects_old_url_hash_method` |
| 05:187 — status ENUM | VARCHAR(32) |
| 08:9 — `rfq_number VARCHAR(50)` | VARCHAR(32) |
| 05:190, 08:15, 18:586, 18:693 — `ip_hash VARCHAR(64)` | BINARY(32) HMAC |
| 08:18, 11:29, 18:590 — soft delete RFQ | Tanpa soft delete RFQ |
| 08:26 — rfq_items cascade | RESTRICT (17:35-45) |
| 08:166, 11:65, 15:212, 16:224, 21:178 — "timezone server" | Asia/Jakarta |
| 12:21, 14 — sequence harian | Global AUTO_INCREMENT (17:65-68) |
| 14:139-144 — checklist izin Sales belum disetujui | 17:21-31 |
| 15:110, 18:87, 18:850, 19:103, 20:189 — `permissions.name` unique/identifier, `guard_name` | `permissions.slug` unique; name label; tanpa guard_name |
| 15:142 — menu parent CASCADE atau SET NULL | SET NULL |
| 15:198, 18:545, 18:560, 18:868 — unique `(disk, path)` | `uq_media_stored_name`; path tanpa index |
| 15:49-80, 17:125-156 — media di urutan 12 | Media di urutan 2 |
| 18:116, 21:253 — ON UPDATE CASCADE | Tanpa ON UPDATE |
| 18:417, 21:281 — `articles.category_id` | `article_category_id` |
| 18:582 — status RFQ `'New'` | `'new'` (key snake_case) |
| 18:587 — `requested_at` default DB | Diisi service |
| 18:637, 18:715, 18:740 — index kolom 2048 | Dihapus |
| 18:741 — `method` nullable | NOT NULL DEFAULT 'GET' |
| 18:791 — `ip_address` hashed atau masked | `ip_address_masked` |
| 18:794 — `activity_logs.updated_at` | Dihapus |
| 18:806-840 — daftar 30 FK | 23 §5 (44 FK) |
| 18 — index pada created_at dan kolom non-query | 23 D3 |
| 19:22, 19:47, 20:72 — hash `CHAR(64)`, `path_hash` | BINARY(32); tanpa path_hash |
| 21:47 — nama `fk_<table>_<referenced_table>` | `fk_<table>_<column>` |
| 21:185-199 — opsi `rfq_number` NULL sementara | UUID hex 32 |
| 21:259 — nullable permission_id | NOT NULL |
| 21:326-332 — "CONFIRMED NO" tanpa sumber | P2 |
| 21:403-404 — `ON UPDATE CURRENT_TIMESTAMP` | G6 |
| 21:432 butir 12 — izin Sales open | L8 |
| 21:88, 21:91 — collapse `//`, decode percent | 22 §7.3 |
