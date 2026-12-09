# 22. Schema Technical Design Correction and Consistency Audit

## Status
- Fase: 4.2.4 — koreksi desain teknis dan audit konsistensi atas dokumen 18–21 terhadap keputusan 05–17.
- Baseline: tepat 32 tabel (13:6-54, 17:81). Tidak ada tabel baru.
- Target: Laravel 13 (11:5), MariaDB 10.11 + InnoDB (18:4-5).
- Dokumen 05–21 tidak diubah. Dokumen ini tidak membuat migration, source code, atau perubahan database.
- Setiap perubahan kolom, tipe, atau index yang diusulkan di sini berstatus **PERLU PERSETUJUAN** sampai disetujui pengguna.

### Konvensi referensi
`NN:a-b` berarti dokumen `NN-*.md` baris `a` sampai `b` di `docs/architecture/`. Contoh: `18:575` = dokumen 18 baris 575.

### Hierarki sumber
1. Keputusan terkunci di 17:77-121 dan RBAC di 07:99-117 / 17:21-31.
2. Spesifikasi kolom dokumen 18.
3. Temuan 19/20 dan proposal 21.
4. Bila dokumen 22 bertentangan dengan 18–21, dokumen 22 berlaku sebagai koreksi, setelah disetujui.

---

## 1. Koreksi FK registry

### 1.1. Kesalahan pada 21:251-300
| # | Lokasi | Kesalahan | Koreksi |
|---|---|---|---|
| F1 | 21:259 | Kolom `Nullable` untuk `permission_role.permission_id` berisi `CASCADE`. Isi kolom bergeser. | Nullable = **NO**, ON DELETE = **CASCADE** (sesuai 18:130, 18:139). |
| F2 | 21:253 | "ON UPDATE recommended CASCADE" diberlakukan ke semua FK. | Tidak ada ON UPDATE otomatis. Lihat 1.2. |
| F3 | 18:116 | `role_user` menulis `ON UPDATE CASCADE`. | Digantikan oleh aturan 1.2. |
| F4 | 18:806-840 | Daftar "Foreign key final" hanya memuat 30 FK. Ada 14 FK di bagian per-tabel yang tidak tercantum (pages ×3, menu_items.page_id, product_categories ×2, products ×3, manufacturing_sections.featured_media_id, articles.author_id/featured_media_id, galleries.cover_media_id, media.uploaded_by). | Registry 1.3 memuat 44 FK lengkap dan menjadi acuan tunggal. |
| F5 | 05:168 | RESTRICT untuk "user pembuat". | Digantikan SET NULL sesuai 18:166, 18:271, 20:271. Kolom audit actor tidak boleh menghalangi penghapusan user. |
| F6 | 05:169 | Menyebut `rfqs.updated_by`. | Kolom ini tidak ada di 18:572-590 dan tidak ditambahkan. |
| F7 | 18:417 vs 05:63, 06:60, 13:85 | Nama kolom `articles.category_id` (18) berbeda dengan `articles.article_category_id` (05/06/13). | **Dikoreksi langsung:** `article_category_id`. Tiga dokumen keputusan (05/06/13) mengalahkan satu baris spesifikasi, dan nama ini sesuai konvensi Eloquent `belongsTo(ArticleCategory::class)`. |
| F8 | 17:125-156, 15:49-80 | Urutan migration membuat `pages` (6), `product_categories` (9), dan `products` (10) sebelum `media` (12), padahal ketiganya memiliki FK ke `media.id`. Migration akan gagal. | Lihat 1.4. Dikoreksi langsung (C4). |

### 1.2. Aturan ON UPDATE dan ON DELETE
- Semua PK adalah `BIGINT UNSIGNED AUTO_INCREMENT` dan tidak pernah diubah. ON UPDATE CASCADE tidak memiliki use-case dan hanya menyembunyikan kesalahan.
- **Keputusan koreksi:** tidak mendeklarasikan klausa ON UPDATE. Default InnoDB adalah `RESTRICT`/`NO ACTION`, sehingga perubahan PK parent yang masih direferensikan akan ditolak. Di Laravel artinya `constrained()` tanpa `cascadeOnUpdate()`.
- ON DELETE hanya memakai tiga nilai, sesuai 18:842-845:
  - `CASCADE`: pivot atau child yang tidak bermakna tanpa parent.
  - `RESTRICT`: rantai historis RFQ, media yang sedang dipakai, kategori artikel.
  - `SET NULL`: actor audit, PIC, target opsional. Kolomnya wajib nullable.
- FK action hanya berjalan saat hard delete. Soft delete (`deleted_at`) tidak memicu CASCADE, RESTRICT, maupun SET NULL. Pengecekan referensi untuk tabel soft delete adalah tanggung jawab aplikasi.

### 1.3. Registry FK final (44 FK)
Diurutkan menurut urutan migration terkoreksi (1.4). Semua kolom bertipe `BIGINT UNSIGNED`, identik dengan PK parent (18:9).

| # | Tabel sumber | Kolom | Referensi | Nullable | ON DELETE | Sumber 18 | Catatan |
|---|---|---|---|---|---|---|---|
| 1 | media | uploaded_by | users.id | YES | SET NULL | 18:555, 18:562 | Actor audit |
| 2 | role_user | role_id | roles.id | NO | CASCADE | 18:109, 18:116 | Pivot |
| 3 | role_user | user_id | users.id | NO | CASCADE | 18:110, 18:116 | Pivot |
| 4 | permission_role | permission_id | permissions.id | **NO** | CASCADE | 18:130, 18:139 | Koreksi F1 |
| 5 | permission_role | role_id | roles.id | NO | CASCADE | 18:131, 18:139 | Pivot |
| 6 | pages | featured_media_id | media.id | YES | SET NULL | 18:158, 18:166 | Cover opsional |
| 7 | pages | created_by | users.id | YES | SET NULL | 18:159, 18:166 | Actor audit |
| 8 | pages | updated_by | users.id | YES | SET NULL | 18:160, 18:166 | Actor audit |
| 9 | menu_items | menu_id | menus.id | NO | CASCADE | 18:204, 18:217 | Child menu |
| 10 | menu_items | parent_id | menu_items.id | YES | SET NULL | 18:205, 18:217 | Hierarki (15:142) |
| 11 | menu_items | page_id | pages.id | YES | SET NULL | 18:209, 18:217 | Target opsional |
| 12 | product_categories | parent_id | product_categories.id | YES | SET NULL | 18:230, 18:241 | Hierarki |
| 13 | product_categories | featured_media_id | media.id | YES | SET NULL | 18:234, 18:241 | Cover opsional |
| 14 | products | featured_media_id | media.id | YES | SET NULL | 18:261, 18:271 | Cover opsional |
| 15 | products | created_by | users.id | YES | SET NULL | 18:264, 18:271 | Actor audit |
| 16 | products | updated_by | users.id | YES | SET NULL | 18:265, 18:271 | Actor audit |
| 17 | product_category_product | product_id | products.id | NO | CASCADE | 18:285, 18:294 | Pivot |
| 18 | product_category_product | category_id | product_categories.id | NO | CASCADE | 18:286, 18:294 | Pivot |
| 19 | product_images | product_id | products.id | NO | CASCADE | 18:307, 18:318 | Milik produk |
| 20 | product_images | media_id | media.id | NO | RESTRICT | 18:308, 18:318 | Media in use |
| 21 | product_specifications | product_id | products.id | NO | CASCADE | 18:331, 18:339 | Milik produk |
| 22 | manufacturing_sections | featured_media_id | media.id | YES | SET NULL | 18:355, 18:362 | Cover opsional |
| 23 | manufacturing_items | section_id | manufacturing_sections.id | NO | CASCADE | 18:375, 18:385 | Child section |
| 24 | manufacturing_item_media | manufacturing_item_id | manufacturing_items.id | NO | CASCADE | 18:397, 18:820 | Pivot |
| 25 | manufacturing_item_media | media_id | media.id | NO | RESTRICT | 18:398, 18:821 | Media in use |
| 26 | articles | article_category_id *(18: `category_id`)* | article_categories.id | NO | RESTRICT | 18:417, 18:430 | Kategori dipertahankan |
| 27 | articles | author_id | users.id | YES | SET NULL | 18:418, 18:430 | Actor |
| 28 | articles | featured_media_id | media.id | YES | SET NULL | 18:423, 18:430 | Cover opsional |
| 29 | article_tag | article_id | articles.id | NO | CASCADE | 18:479, 18:823 | Pivot |
| 30 | article_tag | tag_id | article_tags.id | NO | CASCADE | 18:480, 18:824 | Pivot |
| 31 | galleries | cover_media_id | media.id | YES | SET NULL | 18:500, 18:508 | Cover opsional |
| 32 | gallery_items | gallery_id | galleries.id | NO | CASCADE | 18:521, 18:531 | Child item |
| 33 | gallery_items | media_id | media.id | NO | RESTRICT | 18:522, 18:531 | Media in use |
| 34 | rfqs | assigned_user_id | users.id | YES | SET NULL | 18:583, 18:592 | PIC, terkunci 17:93 |
| 35 | rfq_items | rfq_id | rfqs.id | NO | **RESTRICT** | 18:609, 18:620 | **Terkunci** 17:89 |
| 36 | rfq_items | product_id | products.id | YES | SET NULL | 18:610, 18:620 | Snapshot, terkunci 17:92 |
| 37 | rfq_attachments | rfq_id | rfqs.id | NO | **RESTRICT** | 18:633, 18:646 | **Terkunci** 17:90 |
| 38 | rfq_attachments | uploaded_by | users.id | YES | SET NULL | 18:634, 18:646 | Terkunci 17:94 |
| 39 | rfq_activities | rfq_id | rfqs.id | NO | **RESTRICT** | 18:661, 18:669 | **Terkunci** 17:91 |
| 40 | rfq_activities | user_id | users.id | YES | SET NULL | 18:662, 18:669 | Terkunci 17:95 |
| 41 | contact_messages | handled_by | users.id | YES | SET NULL | 18:690, 18:698 | PIC opsional |
| 42 | seo_metadata | og_image_id | media.id | YES | SET NULL | 18:718, 18:726 | OG opsional |
| 43 | settings | updated_by | users.id | YES | SET NULL | 18:768, 18:772 | Actor audit |
| 44 | activity_logs | causer_id | users.id | YES | SET NULL | 18:785, 18:796 | Actor audit |

Relasi tanpa FK fisik (dipertahankan): `seo_metadata.(seoable_type, seoable_id)` (18:726, 13:72) dan `activity_logs.(subject_type, subject_id)` (18:798, 06:78). `redirects` tidak memiliki FK (18:837).

### 1.4. Koreksi urutan migration (dikoreksi langsung, C4)
`media` hanya bergantung pada `users` (FK #1), jadi dipindah ke posisi 2. Urutan lain dari 17:125-156 tetap.

1. users → 2. **media** → 3. roles → 4. permissions → 5. role_user → 6. permission_role → 7. pages → 8. menus → 9. menu_items → 10. product_categories → 11. products → 12. product_category_product → 13. product_images → 14. product_specifications → 15. manufacturing_sections → 16. manufacturing_items → 17. manufacturing_item_media → 18. article_categories → 19. article_tags → 20. articles → 21. article_tag → 22. galleries → 23. gallery_items → 24. rfqs → 25. rfq_items → 26. rfq_attachments → 27. rfq_activities → 28. contact_messages → 29. seo_metadata → 30. redirects → 31. settings → 32. activity_logs.

Urutan rollback adalah kebalikan persis dari urutan di atas. `media` di-drop tepat sebelum `users`, setelah semua tabel yang mereferensikannya.

### 1.5. Nama constraint
- Pola 21:47 `fk_<table>_<referenced_table>` **salah**. Nama constraint InnoDB wajib unik per database, sedangkan `pages.created_by` dan `pages.updated_by` sama-sama akan bernama `fk_pages_users`.
- Koreksi: `fk_<table>_<column>`, `uq_<table>_<columns>`, `idx_<table>_<columns>`, maksimum 64 karakter. Gunakan singkatan yang terdokumentasi bila melebihi batas.
- Contoh di 21:52 `uq_permissions_name` diganti `uq_permissions_slug` (bagian 7.1).

---

## 2. RFQ numbering

### 2.1. Format dan aturan (terkunci)
- `RFQ-{YYYY}-{id padded minimal 6 digit}` dengan AUTO_INCREMENT global yang tidak di-reset (17:97-102, 08:156-171).
- Tidak ada `MAX(id)+1`, pencarian gap, tabel counter, atau sequence tahunan (17:101-102, 13:187).
- Padding minimal 6 digit tanpa memotong angka. ID 1234567 menjadi `RFQ-2031-1234567`.

### 2.2. Tahun bisnis: Asia/Jakarta (koreksi)
- 08:166 menyebut "timezone server yang disetujui". 11:65, 15:212, 16:224, dan 21:178 menyebut "timezone server". Dokumen ini **menetapkan** zona yang disetujui itu: tahun RFQ dihitung pada zona waktu bisnis **Asia/Jakarta** (UTC+7, tanpa DST). Jam server tidak dipakai.
- Penyimpanan timestamp tetap UTC (bagian 6).
- Tahun diambil dari instant yang sama dengan `rfqs.requested_at`, yang dikonversi ke Asia/Jakarta. Nomor dan tanggal permintaan tidak boleh berasal dari dua pembacaan jam yang berbeda.
- Contoh batas tahun: submit pada `2026-12-31 17:30:00 UTC` = `2027-01-01 00:30 WIB` → `RFQ-2027-…`.
- Zona bisnis adalah nilai konfigurasi aplikasi (bukan kolom). Dokumen ini tidak mengubah `.env` atau file konfigurasi.

### 2.3. Temporary value: UUID
- `rfq_number` tetap `VARCHAR(32) NOT NULL UNIQUE` (18:575). Opsi `NULL` sementara (21:185, 21:198-199) **dihapus**.
- Bentuk UUID kanonik 36 karakter **tidak muat** di `VARCHAR(32)`. Karena itu temporary value = **UUID v4 dalam 32 digit heksadesimal tanpa tanda hubung**. Panjangnya tepat 32, unik, dan tidak mungkin sama dengan format final, karena format final selalu diawali `RFQ-` dan mengandung `-`.
- Format final terpanjang: `RFQ-` + 4 + `-` + 20 digit (BIGINT UNSIGNED maksimum) = 29 karakter, jadi tetap muat dalam 32.
- Konflik panjang: 08:9 menyebut `VARCHAR(50)`. Yang dipertahankan adalah `VARCHAR(32)` sesuai 18:575. Tidak ada perubahan kolom.

### 2.4. Algoritma (satu transaksi database)
1. `BEGIN` (Laravel `DB::transaction`). Penomoran tidak dilakukan di model event (16:48).
2. Tentukan `now` UTC satu kali. `requested_at = now`. `tahun = now` dikonversi ke Asia/Jakarta.
3. `INSERT rfqs` dengan `rfq_number = <uuid-hex-32>`, `status = 'New'`, dan seluruh data header.
4. Ambil ID AUTO_INCREMENT hasil insert.
5. `final = 'RFQ-' . tahun . '-' . str_pad(id, 6, '0', STR_PAD_LEFT)`.
6. `UPDATE rfqs SET rfq_number = final WHERE id = ? AND rfq_number = <uuid-hex-32>`. Pastikan affected rows = 1.
7. `INSERT rfq_items` (minimal satu item).
8. `INSERT rfq_activities` dengan `activity_type = 'created'` (08:58, 08:96).
9. Periksa invariant sebelum commit: `rfq_number` cocok dengan `^RFQ-[0-9]{4}-[0-9]{6,}$`.
10. `COMMIT`.

Notifikasi dan upload attachment ke storage dijalankan setelah commit dan tidak menjadi bagian transaksi.

### 2.5. Jaminan temporary value tidak pernah committed
- Langkah 3–10 berada dalam satu transaksi. Kegagalan di mana pun → `ROLLBACK`, dan baris dengan UUID tidak pernah terlihat oleh transaksi lain (isolasi InnoDB).
- Batasan: MariaDB tidak memiliki constraint deferred, jadi tidak ada `CHECK` yang bisa menolak UUID saat commit tetapi mengizinkannya saat insert. Karena itu jaminannya berlapis:
  1. transaksi tunggal;
  2. invariant check di langkah 9;
  3. feature test (15:239-240, 16:246);
  4. query integritas berkala `WHERE rfq_number NOT LIKE 'RFQ-%'` yang harus selalu kosong.

### 2.6. Concurrency dan retry
- ID dialokasikan atomik oleh InnoDB. Gap akibat rollback valid dan tidak ditutup (17:17).
- Duplicate key pada **temporary** UUID (praktis mustahil): rollback dan ulangi seluruh transaksi satu kali dengan UUID baru.
- Duplicate key pada **nomor final**: tidak di-retry. Karena nomor diturunkan dari ID unik, kejadian ini berarti data dimasukkan manual atau korup. Rollback, catat sebagai incident, dan tolak submission dengan pesan umum.
- Deadlock: boleh di-retry oleh mekanisme transaksi selama tidak ada efek samping di luar database (16:230).

---

## 3. RFQ purge lifecycle

### 3.1. Yang dipertahankan
- `rfq_items.rfq_id`, `rfq_attachments.rfq_id`, `rfq_activities.rfq_id`: **RESTRICT** (17:88-91). Tidak diubah.
- RFQ tidak dihapus melalui CRUD biasa (17:111, 13:123). Purge hanya melalui service berwenang (08:176).
- Filesystem dan database tidak atomik (17:113, 15:187).

### 3.2. Konflik yang diselesaikan
- Retensi RFQ, attachment, dan activity adalah kebijakan terpisah (10:87, 20:247). Namun dengan RESTRICT, baris `rfqs` **tidak dapat dihapus selama masih ada satu saja** `rfq_activities` atau `rfq_attachments` yang merujuknya.
- Jika retensi activity lebih panjang dari retensi RFQ, "hapus RFQ saat retensi RFQ habis" mustahil tanpa melanggar RESTRICT atau menghapus audit lebih awal.
- **Resolusi:** pisahkan "retensi data RFQ" dari "umur baris `rfqs`". Baris `rfqs` adalah **anchor** yang hidup selama `max(retensi RFQ, retensi record attachment, retensi activity)`. Ketika retensi RFQ habis lebih dulu, yang dihapus adalah **isi pribadinya** (anonimisasi), bukan barisnya.

### 3.3. Alternatif yang dipertimbangkan
| Opsi | Mekanisme | Tabel/kolom baru | Integritas FK | Rekomendasi |
|---|---|---|---|---|
| A. Anonimisasi in-place | Saat retensi RFQ habis: hapus `rfq_items`, kosongkan PII header, pertahankan baris `rfqs` sebagai anchor activity. Baris `rfqs` dihapus saat retensi activity habis. | Tidak ada | Utuh | **Direkomendasikan** |
| B. Samakan retensi | Activity dan RFQ memakai periode yang sama, lalu dihapus bersama secara berurutan. | Tidak ada | Utuh | Valid jika pemilik bisnis setuju. Lebih sederhana tetapi kehilangan audit lebih awal. |
| C. Arsip file | Ekspor RFQ + activity ke file arsip terenkripsi di private storage, lalu hapus semua baris. | Tidak ada tabel. Butuh kebijakan storage arsip. | Utuh | Hanya bila diminta. Arsip adalah salinan PII dengan retensi dan akses sendiri. |
| D. Ubah RESTRICT / tabel arsip | — | Ya | — | **Ditolak.** Melanggar 17:88-91 dan baseline 32 tabel. |

### 3.4. Anonimisasi header RFQ (opsi A)
Kolom NOT NULL di 18:576-579 tidak boleh di-NULL-kan, jadi diganti placeholder tetap.

| Kolom | Tindakan |
|---|---|
| company_name, contact_name, email, phone | Diganti placeholder tetap (nilai teks placeholder = keputusan bisnis O9) |
| country, message, internal_notes, source_url, ip_hash | `NULL` |
| rfq_number, status, assigned_user_id, requested_at, created_at | Dipertahankan sebagai konteks audit non-PII |

- Penanda anonimisasi **tidak memerlukan kolom baru**: cukup append `rfq_activities` dengan `activity_type = 'anonymized'` (`user_id` NULL = sistem) dan satu entri `activity_logs`. `activity_type` adalah VARCHAR(64) (18:663), jadi nilai baru tidak memerlukan perubahan schema.
- Risiko PII di activity: `rfq_activities.note`, `old_value`, dan `new_value` (18:664-666) dapat memuat data pelanggan, sementara tabel ini append-only (18:671, 08:174-176). Keputusan bisnis O8:
  - (i) larang PII pelanggan pada `note` sejak penulisan; dan/atau
  - (ii) izinkan purge service me-redaksi `note` sebagai satu-satunya pengecualian append-only yang diaudit.
  Rekomendasi: (i) sebagai aturan utama, (ii) sebagai cadangan.

### 3.5. Status attachment
18:641 hanya menulis 4 status. Koreksi: 5 status. `file_deleted_record_pending` = 27 karakter, muat di `VARCHAR(32)` yang sudah ada.

| Status | File | Baris DB | Disimpan di `purge_status`? | Download |
|---|---|---|---|---|
| retained | ada | ada | Ya | Diizinkan (permission + scope) |
| pending_purge | ada/tidak pasti | ada | Ya | Ditolak |
| purge_failed | tidak pasti | ada | Ya | Ditolak |
| file_deleted_record_pending | tidak ada | ada | Ya | Ditolak |
| purged | tidak ada | lihat bawah | Lihat bawah | — |

**Arti `purged` bila baris sudah dihapus.** Status tidak dapat disimpan di baris yang sudah tidak ada. Jadi:
- Jika kebijakan **menghapus record**, `purged` adalah **status logis terminal** yang dibuktikan oleh (1) tidak adanya baris, dan (2) entri `activity_logs` dengan `subject_type = 'rfq_attachment'` dan `subject_id = <id>`. Entri ini tidak memiliki FK sehingga tetap ada setelah baris dihapus (18:798). `properties` memuat metadata non-PII (rfq_id, checksum, size_bytes, waktu purge). Selama activity RFQ masih ada, juga di-append `rfq_activities` `attachment_purged`.
- Jika kebijakan **mempertahankan metadata** setelah file dihapus, baris tetap ada dengan `purge_status = 'purged'`. Artinya file sudah tidak ada dan metadata sengaja dipertahankan. Baris tersebut tetap menahan `rfqs` lewat RESTRICT sampai metadata dihapus.
- Pilihan antara keduanya = keputusan bisnis O3.

Metadata retry yang tersedia hanya `purge_attempted_at` (18:642). Alasan gagal dan jumlah percobaan dicatat di `activity_logs`/log aplikasi, **bukan kolom baru**.

### 3.6. Urutan purge
**Per attachment**:
1. Cek kelayakan retensi. Titik awal retensi (dari `requested_at` atau dari status terminal) = O1. Tidak ada kolom `closed_at`; waktu status terminal diambil dari `rfq_activities` `status_changed`.
2. Klaim atomik: `UPDATE … SET purge_status='pending_purge', purge_attempted_at=now WHERE id=? AND purge_status IN ('retained','purge_failed')`. Affected rows 0 = sudah diproses worker lain.
3. Hapus file private. File yang sudah tidak ada diperlakukan sebagai terhapus dan dicatat.
4. Gagal → `purge_failed`, berhenti. Baris tetap ada untuk retry (08:154).
5. Berhasil → `file_deleted_record_pending`.
6. Dalam satu transaksi DB: hapus baris (atau set `purged` bila metadata dipertahankan) + append `rfq_activities` + tulis `activity_logs`.
7. Rekonsiliasi berkala: baris yang macet di `pending_purge` dicek keberadaan filenya, lalu dipindah ke `file_deleted_record_pending` atau `purge_failed`. Baris `file_deleted_record_pending` mengulang langkah 6.

**Per RFQ** (satu transaksi DB, setelah semua attachment selesai):
1. Retensi RFQ habis → hapus `rfq_items`, anonimisasi header (3.4), append `anonymized`.
2. Retensi activity habis **dan** tidak ada `rfq_attachments` tersisa → hapus `rfq_activities`, lalu hapus `rfqs`.
3. Tulis `activity_logs` hasil purge tanpa PII (apakah `rfq_number` boleh disimpan = O9).
4. RESTRICT tetap menjadi backstop. Bila ada child tersisa, `DELETE rfqs` gagal dan transaksi di-rollback.

---

## 4. IP HMAC

### 4.1. Kebijakan per tabel
| Tabel | Kolom | Kebijakan | Status |
|---|---|---|---|
| rfqs | `ip_hash` | HMAC-SHA-256, `BINARY(32)`, kunci khusus RFQ | Tipe dikoreksi dari `VARCHAR(64)` (18:586, 08:15) |
| contact_messages | `ip_hash` | HMAC-SHA-256, `BINARY(32)`, **kunci terpisah** dari RFQ | Tipe dikoreksi dari `VARCHAR(64)` (18:693) |
| activity_logs | `ip_address` (18:791) | **Masked**: IPv4 /24, IPv6 /48. Bukan HMAC, bukan plaintext. | Label "hashed atau masked" (18:791) ambigu. Lihat 19:200, 20:177. **Dikoreksi langsung:** rename ke `ip_address_masked VARCHAR(45) NULL`, sesuai tuntutan nama eksplisit di 19:200 dan 20:177. Ini rename, bukan kolom baru. |

Alasan memisahkan kebijakan:
- RFQ/contact adalah submission anonim. Hash dipakai untuk korelasi penyalahgunaan antar-submission tanpa menyimpan IP.
- `activity_logs` adalah aksi user terautentikasi. Identitas sudah ada di `causer_id`, dan IP hanya dibutuhkan sebagai konteks jaringan forensik, jadi masked lebih mudah dibaca dan lebih minim data.
- Rate limiting tidak bergantung pada kolom ini. Rate limiter Laravel memakai cache, bukan tabel.

### 4.2. Normalisasi input
1. Parse IP. Tolak jika tidak valid (simpan `NULL`).
2. IPv4-mapped IPv6 (`::ffff:a.b.c.d`) diubah ke IPv4.
3. HMAC dihitung atas **bentuk biner kanonik** (4 byte IPv4 / 16 byte IPv6), bukan string, sehingga perbedaan penulisan IPv6 tidak menghasilkan hash berbeda.
4. Output HMAC mentah 32 byte disimpan ke `BINARY(32)`. `INDEX(ip_hash)` tetap ada (32 byte, aman).

### 4.3. Kunci dan `ip_hash_key_id`
- Secret minimal 32 byte acak, disimpan di environment/secret manager server. **Tidak pernah** di source code, migration, seeder, atau dokumentasi (16:194).
- Tidak memakai `APP_KEY`, karena rotasi `APP_KEY` memengaruhi enkripsi dan session dan tidak boleh terikat dengan hash IP.
- **Rekomendasi MVP: tanpa `ip_hash_key_id`**. Rotasi memakai jendela verifikasi ganda:
  1. Tambahkan kunci baru sebagai aktif. Kunci lama menjadi "verify-only".
  2. Data baru di-hash dengan kunci aktif.
  3. Selama jendela rotasi, pencocokan menghitung HMAC dengan kunci aktif **dan** kunci lama, lalu membandingkan keduanya.
  4. Setelah jendela berakhir, kunci lama dimusnahkan.
- `ip_hash_key_id` (misalnya `TINYINT UNSIGNED NULL`) hanya diperlukan bila korelasi harus bertahan lintas banyak rotasi atau bila kunci lama harus dipertahankan tanpa batas. Ini kolom baru pada `rfqs` dan `contact_messages` = **PERLU PERSETUJUAN**, dan tidak direkomendasikan untuk MVP.

### 4.4. Keterbatasan rehash
- HMAC satu arah. Tanpa IP asli, hash historis **tidak dapat** di-rehash ke kunci baru.
- Setelah kunci lama dimusnahkan, hash lama tidak dapat dikorelasikan dengan data baru. Ini disengaja dan sejalan dengan minimisasi data.
- Saat kunci lama dimusnahkan, nilai lama di-set `NULL`, karena sudah tidak berguna untuk korelasi dan lebih minim data. Ini default teknis. Lama jendela rotasi adalah nilai konfigurasi operasional, bukan schema.

---

## 5. Media lifecycle

### 5.1. Struktur (tanpa tabel/kolom baru)
- `stored_name VARCHAR(255) NOT NULL UNIQUE` dipertahankan (18:547, 19:44, 20:69). Nama dibangkitkan acak secara kriptografis dan huruf kecil. Bila terjadi collision, generate ulang (21:138-139).
- `path VARCHAR(2048) NOT NULL` **tanpa index apa pun**. Koreksi untuk 18:545: `UNIQUE(stored_name), composite(disk,path)` pada baris `path` dihapus, termasuk alternatif `(disk, path)` di 18:560, 18:868, dan 15:198.
- `path_hash`: **tidak ditambahkan** (21:141). Tidak ada query yang membutuhkannya. Lookup dan rekonsiliasi memakai `stored_name`.
- RFQ attachment tetap terpisah dari media publik (06:67, 06:83, 11:39-41).

### 5.2. Apakah soft delete media diperlukan? Rekomendasi: TIDAK
- Soft delete tidak memicu FK. Media yang di-soft-delete tetap dirujuk oleh 3 FK RESTRICT dan 7 FK SET NULL (registry #6, #13, #14, #20, #22, #25, #28, #31, #33, #42), sehingga gambar hilang di sisi Eloquent tanpa perlindungan DB.
- File pada disk **public** tetap dapat diakses lewat URL setelah soft delete. "Terhapus" di admin tetapi masih publik adalah risiko konten.
- Use-case "trash/restore" tidak tercantum di keputusan 05–17. 18:558 hanya PROPOSED.
- Konsekuensi: kolom `media.deleted_at` dihapus dari spesifikasi = **PERLU PERSETUJUAN** (keputusan P2). Jika pemilik ingin fitur trash, soft delete harus disertai pemindahan file ke lokasi non-publik. Itu desain terpisah.

### 5.3. Penghapusan
Tidak ada kolom status "pending" pada `media`. 21:152 ("mark pending") **dikoreksi** karena tidak ada tempat penyimpanannya.
1. Aplikasi memeriksa referensi pada **10 kolom** di atas, termasuk kolom SET NULL. Jika ada referensi, tolak dengan daftar pemakai (05:178, 13:82, 15:245). Melepas cover dilakukan eksplisit oleh user, bukan efek samping.
2. Hapus baris `media` dalam transaksi DB. FK RESTRICT menjadi backstop bila ada referensi yang terlewat (error ditangkap dan ditampilkan sebagai pesan).
3. Setelah commit, hapus file.
4. Jika penghapusan file gagal, hasilnya file **orphan**, bukan record rusak. Maintenance terjadwal membandingkan isi disk dengan `media.stored_name` dan menghapus orphan setelah masa tenggang (sesuai 05:178 "maintenance terkontrol").

Urutan "DB dulu, file kemudian" dipilih karena kegagalan menyisakan file tanpa record yang aman dibersihkan, bukan record yang menunjuk ke file yang sudah tidak ada.

---

## 6. Timestamp

### 6.1. Keputusan: dikelola Eloquent, bukan database
| Kolom | Definisi | Pengisi |
|---|---|---|
| created_at, updated_at | `DATETIME NULL` (lihat 6.3), **tanpa** `DEFAULT CURRENT_TIMESTAMP`, **tanpa** `ON UPDATE` | Eloquent (`$table->datetimes()`) |
| deleted_at | `DATETIME NULL`, hanya pada tabel dengan soft delete yang disetujui | Trait `SoftDeletes` (`$table->softDeletesDatetime()`) |
| rfq_activities.created_at | Satu-satunya timestamp (18:667, 18:671). Model `UPDATED_AT = null`. | Eloquent |
| requested_at, published_at, handled_at, last_login_at, purge_attempted_at | Tanpa default DB | Service/aplikasi |

- **Dikoreksi:** 18 menulis `created_at NOT NULL DEFAULT CURRENT_TIMESTAMP` di setiap tabel dan `requested_at DEFAULT CURRENT_TIMESTAMP` (18:587). 21:403-404 menulis `updated_at … ON UPDATE CURRENT_TIMESTAMP`. Keduanya mencampur pengelolaan DB dan Eloquent. DB `ON UPDATE` juga akan mengubah `updated_at` pada update mentah (misalnya increment `redirects.hit_count`) dengan semantik yang berbeda dari Eloquent.
- Pilihan ini sejalan dengan 05:150-151 dan 16:41 ("timestamps laravel native").
- Pivot `role_user`, `permission_role`, `product_category_product`, `manufacturing_item_media`, dan `article_tag` memiliki timestamps (18:111-112 dst.), jadi relasi wajib memakai `withTimestamps()` (16:66-67).

### 6.2. UTC dan Asia/Jakarta
- Timezone aplikasi = UTC. Sesi koneksi DB = `+00:00`, agar fungsi waktu SQL seperti `NOW()` juga UTC. Ini catatan konfigurasi untuk tahap implementasi; dokumen ini tidak mengubahnya.
- Asia/Jakarta hanya untuk: (1) tahun nomor RFQ (2.2), dan (2) tampilan dan batas filter tanggal di UI. Filter "hari ini WIB" dikonversi ke rentang UTC di aplikasi sebelum query.
- Tidak memakai `CONVERT_TZ` di SQL.

### 6.3. Catatan batas `TIMESTAMP` di MariaDB 10.11
`TIMESTAMP` pada MariaDB 10.11 berakhir pada `2038-01-19 03:14:07 UTC`. Data RFQ dengan retensi panjang dapat mendekati batas ini.

**Dikoreksi langsung:** semua kolom waktu memakai `DATETIME` yang diisi UTC oleh aplikasi (Laravel `datetimes()`, `softDeletesDatetime()`, `dateTime()`), tanpa konversi zona oleh server. Ini tidak mengubah keputusan bisnis mana pun. 13:63 hanya mensyaratkan "tipe MariaDB 10.11 yang konsisten", dan semua tabel memakai tipe yang sama.

---

## 7. Permission dan URL

### 7.1. permissions.slug dan permissions.name
| Kolom | Final | Koreksi terhadap |
|---|---|---|
| slug | `VARCHAR(191) NOT NULL`, **UNIQUE**, identifier teknis (mis. `rfqs.view`), huruf kecil, tidak berubah setelah dibuat | 18:88 tetap; ditambahkan ke daftar unique 18:847-872 yang hanya menyebut `permissions.name` (18:850) |
| name | `VARCHAR(191) NOT NULL`, label manusia (mis. "Lihat RFQ"), **tidak unique** | 18:87, 18:850, 15:110, 19:103, 20:189, 21:159, 21:162 |

- `UNIQUE(name)` **dihapus**. Dua unique dengan fungsi sama dilarang (19:104, 20:191).
- Gate/Policy dan seeder memakai `slug`. `updateOrCreate` di-key pada `slug` (16:213). Test "permission names unique" (16:235) dibaca sebagai "permission slug unique".
- Nama permission di 07:25-97 adalah nilai **slug**.
- Tidak menambah `guard_name` (15:110). Kolom ini tidak ada di 18.
- `roles` tidak termasuk koreksi ini dan tetap mengikuti 18:64-72.

### 7.2. Kolom URL tanpa index penuh
Index pada `VARCHAR(2048)` utf8mb4 (8192 byte) melebihi batas key InnoDB 3072 byte dan **gagal** pada mode strict (default koneksi Laravel). Ini berlaku juga untuk index biasa, bukan hanya UNIQUE.

| Lokasi 18 | Index di 18 | Koreksi |
|---|---|---|
| 18:545 media.path | composite(disk,path) | Hapus |
| 18:637 rfq_attachments.disk_path | INDEX | Hapus. Lookup via `stored_name` UNIQUE (18:636). |
| 18:715 seo_metadata.canonical_url | INDEX | Hapus. Keunikan SEO via `(seoable_type, seoable_id)` (18:724). |
| 18:739 redirects.old_url | UNIQUE | Ganti dengan `old_url_hash` (7.4) |
| 18:740 redirects.new_url | INDEX | Hapus |
| 18:207 menu_items.url, 18:585/692 source_url | — | Tetap tanpa index dan tanpa hash |

`canonical_url_hash`, `new_url_hash`, dan hash `source_url` (21:65, 21:70, 21:80) **tidak ditambahkan** karena tidak ada kebutuhan lookup.

### 7.3. Normalisasi URL konservatif
Nilai **asli** disimpan apa adanya di `old_url`. Bentuk ternormalisasi tidak disimpan sebagai kolom terpisah, tetapi dihitung deterministik dari `old_url` setiap kali dibutuhkan. Ini mengoreksi kontradiksi 21:62 vs 21:92.

Langkah normalisasi (hanya untuk menghitung hash):
1. Trim whitespace di awal/akhir.
2. Scheme dan host diubah ke huruf kecil (bila URL absolut).
3. Port default (`:80` http, `:443` https) dihapus.
4. Fragment (`#…`) dihapus. Fragment tidak dikirim browser ke server.
5. Heksadesimal percent-encoding diubah ke huruf besar (`%2f` → `%2F`). Hanya karakter unreserved RFC 3986 (`A–Z a–z 0–9 - . _ ~`) yang di-decode.

Yang **tidak** dilakukan:
- Mengubah case path atau query.
- Menggabungkan `//`. Ini mengoreksi 21:88.
- Men-decode karakter reserved seperti `%2F`. Ini mengoreksi 21:91.
- Menambah/menghapus trailing slash.
- Mengurutkan parameter query.
- Menghapus query.

Collation `utf8mb4_unicode_ci` bersifat case-insensitive. Karena itu keunikan **tidak boleh** bergantung pada perbandingan string `old_url`, dan hash atas byte UTF-8 adalah cara mempertahankan path case-sensitive.

### 7.4. Hash dan penanganan collision
- `redirects.old_url_hash BINARY(32) NOT NULL` = SHA-256 atas byte UTF-8 hasil normalisasi 7.3. Ini **kolom baru, PERLU PERSETUJUAN**. Pembenarannya: `UNIQUE(old_url)` pada `VARCHAR(2048)` tidak dapat dibuat, dan memendekkan kolom akan tetap case-insensitive karena collation.
- `redirects.method`: `VARCHAR(16) NOT NULL DEFAULT 'GET'`. 18:741 menulis nullable. Dalam UNIQUE, nilai `NULL` dianggap berbeda satu sama lain sehingga duplikat lolos. Panjang 16 dari 18 dipertahankan; 21:66 menulis 10.
- Unique: `uq_redirects_old_url_hash_method (old_url_hash, method)`. Bentuk ini benar baik bila method dikelola maupun tidak. Jika hanya GET yang dipakai, semua baris bernilai `'GET'` dan unique ini setara dengan `UNIQUE(old_url_hash)`. Tidak perlu keputusan terpisah.
- Penanganan saat insert/update:
  1. Hitung hash.
  2. Cari baris dengan hash dan method yang sama.
  3. Tidak ada → insert. UNIQUE menjadi backstop untuk race.
  4. Ada, dan `normalize(old_url_tersimpan) == normalize(kandidat)` → duplikat, tolak dengan pesan validasi.
  5. Ada, tetapi bentuk normal berbeda → **collision SHA-256**. Tolak, catat incident, dan jangan menimpa.
- Saat request masuk: cari berdasarkan hash, lalu verifikasi kesamaan bentuk normal sebelum redirect.

---

## 8. RBAC (final, tidak dibuka ulang)

| Permission | Sales | Sales Manager |
|---|---|---|
| rfqs.view | YA, hanya `assigned_user_id = user login` | YA |
| rfqs.view_all | TIDAK | YA |
| rfqs.assign | TIDAK | YA |
| rfqs.update_status | YA, hanya RFQ assigned | YA, seluruh RFQ |
| rfqs.view_internal | YA, hanya RFQ assigned | YA |
| rfqs.download_attachment | TIDAK (default) | YA |
| rfqs.export | TIDAK (default) | YA |

Sumber: 07:99-117, 07:146-147, 17:21-31, 17:70-75, 17:104-108, 16:187-188.

**Dihapus sebagai OPEN DECISION:**
- 21:432 butir 12 ("Sales attachment/export final permission").
- Checklist 14:140 dan 14:144 sejauh menyangkut Sales attachment/export, yang sudah digantikan 17:21-31.

Kewenangan granular **Administrator** tetap terbuka (17:260, 14:110-112). Itu bukan bagian keputusan Sales.

---

## 9. Temuan konsistensi tambahan
| # | Lokasi | Temuan | Status |
|---|---|---|---|
| K1 | 21:326-327, 21:332 | `roles`, `permissions`, dan `menu_items` ditandai "CONFIRMED NO" soft delete tanpa sumber keputusan. 18:70, 18:93, 18:215 memiliki `deleted_at`, dan 20:125-126 menyebut OPEN/PROPOSED. | Diturunkan menjadi **REKOMENDASI NO, PERLU PERSETUJUAN** (P2) |
| K2 | 18:590, 11:29 | `rfqs.deleted_at` ada tetapi "tidak dipakai untuk purge normal". AD-07 menyebut soft delete untuk RFQ. 19:147, 20:143, dan 08:147 menolak soft delete sebagai mekanisme penghapusan RFQ. | Rekomendasi: hapus `rfqs.deleted_at` (PERLU PERSETUJUAN, P2) |
| K3 | 18:740, 18:742 | `status_code = 410` (Gone) tidak memiliki tujuan, tetapi `new_url` NOT NULL. | **Dikoreksi langsung:** `new_url` nullable. Validasi aplikasi: wajib diisi untuk 301/302 dan wajib `NULL` untuk 410. |
| K4 | 18:794 | `activity_logs.updated_at` ada pada tabel append-only. | **Dikoreksi langsung:** kolom dihapus; model `UPDATED_AT = null`. Sama dengan `rfq_activities` (18:671). |
| K5 | 21:53 | Contoh `idx_rfq_status_assigned` tidak mengikuti pola `idx_<table>_…` (`rfqs`). | Ikuti 1.5 |

---

## 10. Klasifikasi: koreksi teknis vs keputusan pengguna

Kriteria pemisahan:
- **Koreksi teknis (langsung diterapkan).** Termasuk di sini jika memenuhi salah satu:
  1. hanya ada satu jawaban yang benar menurut MariaDB 10.11/Laravel 13 (tanpa koreksi, migration gagal atau data rusak);
  2. menjalankan keputusan terkunci 05–17 atau instruksi eksplisit pengguna di prompt Phase 4.2.4;
  3. menyelesaikan kontradiksi antar dokumen tanpa memilih kebijakan bisnis.
- **Keputusan pengguna.** Termasuk di sini jika memilih di antara kebijakan yang sama-sama valid secara teknis, atau menambah kolom (aturan "tidak menambah kolom tanpa persetujuan").

### 10.1. CORRECTED — koreksi teknis, langsung diterapkan
| ID | Koreksi | Dasar | Referensi |
|---|---|---|---|
| C1 | `permission_role.permission_id` NOT NULL | Isi kolom bergeser di 21 | 21:259, 18:130 |
| C2 | Tanpa klausa ON UPDATE | PK AUTO_INCREMENT tidak pernah berubah | 21:253, 18:116 |
| C3 | Registry FK 44 baris (1.3) menjadi acuan tunggal | Daftar di 18 hanya 30 FK | 18:806-840 |
| C4 | `media` di urutan migration #2 | Tanpa ini migration gagal | 17:125-156 |
| C5 | Nama constraint `fk_/uq_/idx_<table>_<column>`, ≤ 64 karakter | Nama FK wajib unik per database | 21:47 |
| C6 | Tahun RFQ dihitung dalam Asia/Jakarta; penyimpanan UTC | Instruksi 4.2.4; mengisi "timezone yang disetujui" | 08:166 |
| C7 | `rfq_number` temporary = UUID v4 hex 32 karakter; opsi NULL dihapus | Instruksi 4.2.4; UUID kanonik 36 karakter tidak muat di VARCHAR(32) | 18:575, 21:185 |
| C8 | Mekanisme anchor + anonimisasi untuk retensi activity vs RESTRICT | Instruksi 4.2.4; RESTRICT tidak diubah | 3.2–3.4 |
| C9 | 5 nilai `purge_status`; arti `purged` tanpa baris | 18:641 tidak lengkap | 3.5 |
| C10 | `ip_hash BINARY(32)` HMAC-SHA-256; kunci RFQ dan contact terpisah | Instruksi 4.2.4 | 18:586, 18:693 |
| C11 | Tanpa `ip_hash_key_id`; rotasi dengan jendela verifikasi ganda; hash lama di-set NULL saat kunci dimusnahkan | Tidak menambah kolom | 4.3-4.4 |
| C12 | Hapus media: DB dulu, lalu file, ditambah sweep orphan; tanpa status "pending" | Tidak ada kolom untuk status itu | 21:152 |
| C13 | Timestamp dikelola Eloquent; tanpa DEFAULT atau ON UPDATE di DB | Instruksi 4.2.4 "satu pendekatan" | 18, 21:403-404, 05:150 |
| C14 | Semua kolom waktu `DATETIME` UTC | Batas TIMESTAMP 2038 di MariaDB 10.11 | 6.3, 13:63 |
| C15 | `permissions.slug` UNIQUE (identifier); `permissions.name` label, tidak unique | Instruksi 4.2.4 | 18:87-88, 18:850 |
| C16 | Semua index/UNIQUE pada `VARCHAR(2048)` dihapus | Melebihi batas key 3072 byte | 18:545, 637, 715, 739, 740 |
| C17 | Normalisasi URL konservatif; URL asli disimpan | Instruksi 4.2.4 | 7.3 |
| C18 | `redirects.method` NOT NULL DEFAULT 'GET'; UNIQUE(old_url_hash, method) | NULL lolos dari UNIQUE; bentuk ini benar dengan atau tanpa multi-method | 18:741 |
| C19 | `redirects.new_url` nullable (untuk 410) | 410 tidak memiliki tujuan | 18:740, 18:742 |
| C20 | `redirects.old_url` berupa path + query relatif terhadap situs | Redirect WordPress lama berada di host yang sama | 09:41 |
| C21 | `articles.category_id` → `article_category_id` | 05:63, 06:60, 13:85 vs 18:417 | F7 |
| C22 | `activity_logs.ip_address` → `ip_address_masked VARCHAR(45) NULL`, mask IPv4 /24, IPv6 /48; index dihapus | Nama eksplisit wajib | 19:200, 20:177 |
| C23 | `activity_logs.updated_at` dihapus | Tabel append-only, sama dengan rfq_activities | 18:794, 18:671 |
| C24 | Collation `utf8mb4_unicode_ci` di semua tabel dan kolom | AD-03 berstatus final | 11:11-13 |
| C25 | Status disimpan sebagai key huruf kecil `snake_case`; label tampil tetap sesuai 08 | Collation `_ci`, spasi pada "In Progress", konsistensi dengan `draft`/`new` di tabel lain | 18:582, 08:62-68 |
| C26 | CHECK `rfq_items.quantity > 0` dan CHECK `redirects.status_code IN (301,302,410)` | MariaDB 10.11 menegakkan CHECK; aplikasi tetap memvalidasi | 17:239, 18:613, 18:742 |
| C27 | Sales attachment/export bukan OPEN | Terkunci | 17:21-31, 21:432 |
| C28 | Label "CONFIRMED NO" soft delete yang tanpa sumber diturunkan | Tidak ada keputusan sumber | 21:326-332 |

### 10.2. CONFIRMED — keputusan terkunci, tidak ditanyakan lagi
| ID | Keputusan | Referensi |
|---|---|---|
| K-1 | 32 tabel; tanpa `page_revisions`, tabel counter RFQ, polymorphic media | 13:6-56, 17:79-86 |
| K-2 | PK/FK `BIGINT UNSIGNED` | 17:80 |
| K-3 | `rfq_items/rfq_attachments/rfq_activities.rfq_id` RESTRICT | 17:88-91 |
| K-4 | `rfq_items.product_id`, `rfqs.assigned_user_id`, `rfq_attachments.uploaded_by`, `rfq_activities.user_id` SET NULL | 17:92-95 |
| K-5 | `RFQ-YYYY-{id padded 6}`, AUTO_INCREMENT global, tanpa reset, MAX(id)+1, atau counter; gap valid | 17:97-102 |
| K-6 | 7 role; Sales hanya assigned (view/update_status/view_internal); Sales Manager 7 permission RFQ | 07:12-20, 07:99-117, 17:104-108 |
| K-7 | Slug soft-deleted tetap reserved; UNIQUE slug tidak dibuat partial | 17:117-121 |
| K-8 | SEO morph tanpa FK fisik; target pages/products/articles/galleries | 13:66-73, 11:59-61 |
| K-9 | Spesifikasi produk relasional sederhana | 11:19-21 |
| K-10 | Media relasi eksplisit 3 tabel | 11:23-25 |
| K-11 | Attachment RFQ private, terpisah dari media | 11:39-41 |
| K-12 | Purge hanya via service; file dan DB tidak atomik | 17:110-115 |
| K-13 | `rfq_activities` append-only; `activity_logs` terpisah | 11:67-69 |
| K-14 | Satu PIC utama per RFQ | 11:71-73 |

### 10.3. Keputusan yang memerlukan persetujuan Anda

#### A. Memengaruhi schema — wajib diputuskan sebelum migration
Setiap butir punya default yang direkomendasikan. Menyetujui default berarti spesifikasi 18 + koreksi 10.1 langsung bisa dipakai.

| ID | Keputusan | Default yang direkomendasikan | Akibat schema |
|---|---|---|---|
| P1 | Tambah kolom `redirects.old_url_hash BINARY(32) NOT NULL` | **Setujui.** Satu-satunya cara membuat redirect unik pada URL 2048 karakter sambil menjaga path case-sensitive (7.4). | +1 kolom, +1 UNIQUE, −UNIQUE(old_url) |
| P2 | Matriks soft delete (`deleted_at`) | Lihat tabel P2 di bawah | Kolom `deleted_at` ada atau dihapus per tabel |
| P3 | Email user yang di-soft-delete | Tetap reserved (UNIQUE tidak dibebaskan); restore cek konflik | Tidak ada perubahan kolom |
| P4 | Satu kategori per artikel | **Satu** (sesuai 13:85; 13:193 meminta konfirmasi perusahaan) | FK tunggal `article_category_id`, tanpa pivot |
| P5 | Kategori produk | Pertahankan many-to-many + `parent_id` nullable seperti 18 (14:108) | Tidak ada perubahan |
| P6 | SKU produk | Pertahankan `products.sku VARCHAR(191) NULL UNIQUE` (banyak NULL diizinkan) | Tidak ada perubahan |
| P7 | Field manufacturing | Pakai struktur 18:345-406 untuk MVP | Tidak ada perubahan |

**Tabel P2 — default soft delete**
| Tabel | Default | Alasan |
|---|---|---|
| users | **YA** | Menjaga atribusi audit. Hard delete akan men-SET NULL semua actor. Deaktivasi tetap via `is_active`. |
| roles, permissions | TIDAK | Data konfigurasi; perubahan diaudit di activity_logs |
| role_user, permission_role, product_category_product, manufacturing_item_media, article_tag | TIDAK | Pivot (18:891) |
| pages, products, product_categories, articles, article_categories, article_tags, galleries, manufacturing_sections, manufacturing_items | **YA** | Konten publik dengan slug dan histori (19:129-146) |
| menus, menu_items | TIDAK | Konfigurasi navigasi; item ikut menu |
| product_images, product_specifications, gallery_items | TIDAK | Child (18 tidak memiliki deleted_at) |
| media | TIDAK | 5.2 |
| rfqs | TIDAK (kolom dihapus) | Purge via service; 08:147 |
| rfq_items, rfq_attachments, rfq_activities | TIDAK | Terkunci; 18 tidak memiliki deleted_at |
| contact_messages | **YA** | Trash operasional sebelum purge (19:151) |
| seo_metadata | TIDAK | Mengikuti lifecycle target; dihapus service saat target dihapus permanen (13:73) |
| redirects | TIDAK | Nonaktif via `is_active` (18:743) |
| settings, activity_logs | TIDAK | 18:770, append-only |

#### B. Tidak memengaruhi schema — tidak menghalangi migration
Keputusan ini menghalangi **fitur** (purge service, validasi upload, seeder), bukan pembuatan tabel. Tidak ada kolom yang bergantung padanya.

| ID | Keputusan | Yang dihalangi | Referensi |
|---|---|---|---|
| O1 | Angka retensi RFQ, attachment, activity dan titik awal hitungannya | Purge service | 17:224-226 |
| O2 | Ukuran maksimum dan daftar MIME attachment | Validasi upload RFQ | 18:917-918 |
| O3 | Setelah file attachment dihapus: hapus record atau pertahankan metadata | Purge service | 3.5 |
| O4 | Opsi A (activity lebih lama dari RFQ) atau B (disamakan) | Purge service | 3.3 |
| O8 | PII di `rfq_activities.note`: larangan dan/atau redaksi | Aturan input + purge | 3.4 |
| O9 | Teks placeholder anonimisasi; `rfq_number` di log purge | Purge service | 3.4, 3.6 |
| O12 | Kewenangan granular Administrator atas users/roles | Seeder `permission_role` | 17:260 |
| O13 | Lokasi menu, daftar key settings dan enkripsi, workflow status contact, notifikasi email/WhatsApp, backup | Seeder, fitur | 18:185, 18:930, 17:228, 17:234 |

### 10.4. OPEN TECHNICAL — implementasi, tidak menghalangi migration
| ID | Topik | Referensi |
|---|---|---|
| T11 | Penegakan append-only `rfq_activities`/`activity_logs` (model tanpa update/delete, policy) | 17:245 |
| T12 | Pengiriman private attachment (route berotorisasi/temporary signed) | 11:39-41, 08:113-119 |
| T13 | Morph map alias stabil untuk SEO dan activity_logs | 17:247 |
| T14 | Query data scope Sales (`assigned_user_id = auth id`) | 17:246 |
| T15 | Job rekonsiliasi purge dan sweep orphan media | 3.6, 5.3 |

### 10.5. BLOCKER migration
| ID | Blocker | Status |
|---|---|---|
| B1 | Persetujuan P1–P7 | **Satu-satunya blocker yang tersisa** |
| B4, B5, B6 (revisi sebelumnya) | Urutan media, index 2048, collation/tipe waktu | Selesai lewat C4, C16, C24, C14 |
| B1/B3 (revisi sebelumnya): retensi, MIME | — | Direklasifikasi ke 10.3-B. Bukan schema, jadi tidak menghalangi migration; tetap menghalangi purge service dan upload RFQ. |

---

## 11. Audit konsistensi keputusan lama

### 11.1. RBAC
| Keputusan lama | Sumber | Di dokumen 22 | Hasil |
|---|---|---|---|
| 7 role final | 07:12-20, 17:105, 16:171-177 | Tidak disentuh | Konsisten |
| Sales: view/update_status/view_internal hanya assigned; tanpa view_all/assign/download/export | 07:99-114, 17:25-29 | §8 identik | Konsisten |
| Sales Manager: 7 permission RFQ | 07:146, 17:31, 16:187 | §8 identik | Konsisten |
| Permission + data scope dua lapis | 07:5-10 | Scope memakai `rfqs.assigned_user_id`; tidak ada kolom baru | Konsisten |
| Super Admin bypass hanya authorization | 07:14, 13:177 | Tidak disentuh | Konsisten |
| Nama permission `rfqs.view` dst. | 07:25-97 | Menjadi nilai `permissions.slug` (C15); nilainya tidak diganti | Konsisten. Seeder di-key pada slug (16:213). |
| Catatan lama | 10:99 hanya menyebut 3 permission Sales Manager | Subset, bukan kontradiksi; 07:146/17:31 berlaku | Tidak ada konflik |
| Catatan lama | 14:140, 14:144 (Sales attachment/export belum disetujui) | Digantikan 17:21-31 | Sudah superseded |

### 11.2. Baseline 32 tabel
| Pemeriksaan | Hasil |
|---|---|
| Tabel baru di dokumen 22 | **Tidak ada.** Anonimisasi, status purge, dan bukti `purged` memakai `rfqs`, `rfq_activities`, `activity_logs`. Opsi C (arsip) berupa file, bukan tabel. |
| Daftar tabel | Sama persis dengan 13:6-54. Hanya urutan migration `media` yang berpindah (C4). |
| Tabel terlarang (page_revisions, counter RFQ, polymorphic media) | Tetap tidak ada (17:82-84) |
| Delta kolom | +1 bila P1 disetujui (`redirects.old_url_hash`). Rename: `articles.article_category_id`, `activity_logs.ip_address_masked`. Dihapus: `activity_logs.updated_at`, `deleted_at` sesuai P2. Tipe: `ip_hash`, kolom waktu. |

### 11.3. FK RESTRICT
| Pemeriksaan | Hasil |
|---|---|
| 3 FK child RFQ | RESTRICT di registry #35, #37, #39. Tidak diubah. |
| Purge tanpa CASCADE | Urutan 3.6 menghapus child secara eksplisit; RESTRICT menjadi backstop |
| Konflik retensi activity | Diselesaikan dengan anchor (C8) tanpa mengubah FK |
| 4 FK SET NULL RFQ | Registry #34, #36, #38, #40 |
| Media RESTRICT ×3, article category RESTRICT | Registry #20, #25, #33, #26 |
| Penghapusan ON UPDATE (C2) | 17 tidak mengunci ON UPDATE; tidak ada konflik |
| Penghapusan `rfqs.deleted_at` | Tidak memengaruhi FK; soft delete memang tidak pernah memicu FK |

### 11.4. RFQ numbering
| Pemeriksaan | Hasil |
|---|---|
| Format, AUTO_INCREMENT global, tanpa reset/MAX/counter, gap valid | Identik dengan 17:97-102 |
| Tahun Asia/Jakarta | Mengisi "timezone server yang disetujui" (08:166). AD-16 (11:65) hanya berstatus rekomendasi. |
| UNIQUE `rfq_number` sebagai backstop | Dipertahankan |
| Satu transaksi RFQ + items + activity awal | Sesuai 08:167, 16:221-228 |
| Panjang kolom | `VARCHAR(32)` (18) menang atas `VARCHAR(50)` (08:9); final ≤ 29 karakter |
| Representasi status (C25) | Set status dan transisi tetap (13:150-159); hanya nilai tersimpan yang distandarkan |

### 11.5. Inkonsistensi internal dokumen 22 yang diperbaiki pada revisi ini
- Registry #26 masih memakai `category_id`. Sekarang `article_category_id`.
- §6.1 memakai `TIMESTAMP` sementara rekomendasi `DATETIME`. Sekarang `DATETIME` (C14).
- O7 dan O10 sebelumnya ditandai keputusan bisnis, padahal ada jawaban teknis yang aman. Sekarang C11 dan C18.
- B1 dan B3 sebelumnya disebut blocker migration, padahal tidak ada kolom yang bergantung padanya. Sekarang 10.3-B.
- O11 sebelumnya memuat page revisions sebagai keputusan terbuka, padahal sudah terkunci (17:83). Dihapus.
- T1–T10 sebelumnya terbuka. Sekarang C14 dan C20–C24.

---

## 12. Register keputusan final untuk spesifikasi migration

Bagian ini adalah input untuk Codex. Spesifikasi migration = **dokumen 18 + registry 1.3 + delta di 12.2**, dengan P1–P7 memakai default kecuali pengguna memutuskan lain.

### 12.1. Konvensi global
| ID | Aturan |
|---|---|
| G1 | InnoDB, `utf8mb4`, `utf8mb4_unicode_ci` untuk semua tabel dan kolom teks |
| G2 | PK `id BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`), kecuali 5 pivot murni: composite PK tanpa `id` dan tanpa UNIQUE duplikat (20:93-100) |
| G3 | FK `BIGINT UNSIGNED`; ON DELETE sesuai registry 1.3; tanpa ON UPDATE; nama `fk_<table>_<column>` |
| G4 | Nama `uq_<table>_<cols>`, `idx_<table>_<cols>`, ≤ 64 karakter, unik per database |
| G5 | Index/UNIQUE hanya pada kolom ≤ `VARCHAR(255)`, `BINARY(32)`, numerik, dan waktu. Tidak pernah pada `VARCHAR(2048)`, `TEXT`, atau `JSON`. |
| G6 | Waktu: `DATETIME NULL`, UTC, diisi Eloquent/service; tanpa DEFAULT atau ON UPDATE di DB |
| G7 | `deleted_at DATETIME NULL` hanya pada tabel YA di P2; UNIQUE slug/email tetap penuh (bukan partial) |
| G8 | Status `VARCHAR(32)`, bukan ENUM; key huruf kecil `snake_case` |
| G9 | Boolean `TINYINT(1)` (`boolean()`) |
| G10 | `json()` hanya untuk `rfq_items.specifications_snapshot` dan `activity_logs.properties`; `settings.value` tetap `TEXT` (18:763) |
| G11 | CHECK: `chk_rfq_items_quantity_positive (quantity > 0)` dan `chk_redirects_status_code (status_code IN (301,302,410))`, dibuat lewat statement SQL di migration |
| G12 | Urutan migration sesuai 1.4; rollback kebalikannya |
| G13 | Tidak ada secret, password, atau kunci HMAC di migration/seeder (16:191-202) |

### 12.2. Delta per tabel terhadap dokumen 18
Kolom waktu di semua tabel mengikuti G6, dan tidak diulang di bawah.

| # | Tabel | Delta |
|---|---|---|
| 1 | users | `deleted_at` dipertahankan (P2) |
| 2 | roles | `deleted_at` dihapus (P2); UNIQUE name dan slug tetap (18:64-65) |
| 3 | permissions | UNIQUE pada `slug` saja; `name` tanpa unique; `deleted_at` dihapus (P2) |
| 4 | role_user | Composite PK `(role_id, user_id)`; tanpa UNIQUE tambahan |
| 5 | permission_role | Composite PK `(permission_id, role_id)`; `permission_id` NOT NULL; tanpa UNIQUE tambahan |
| 6 | pages | Tidak ada delta |
| 7 | menus | `deleted_at` dihapus (P2) |
| 8 | menu_items | `deleted_at` dihapus (P2) |
| 9 | product_categories | Tidak ada delta |
| 10 | products | Tidak ada delta (P6) |
| 11 | product_category_product | Composite PK; tanpa UNIQUE tambahan |
| 12 | product_images | `id` + `uq_product_images_product_id_media_id` |
| 13 | product_specifications | Tidak ada delta |
| 14 | manufacturing_sections | Tidak ada delta |
| 15 | manufacturing_items | Tidak ada delta |
| 16 | manufacturing_item_media | Composite PK `(manufacturing_item_id, media_id)`; tanpa UNIQUE tambahan |
| 17 | articles | `category_id` → `article_category_id` |
| 18 | article_categories | Tidak ada delta |
| 19 | article_tags | Tidak ada delta |
| 20 | article_tag | Composite PK; tanpa UNIQUE tambahan |
| 21 | galleries | Tidak ada delta |
| 22 | gallery_items | `id` + `uq_gallery_items_gallery_id_media_id` |
| 23 | media | Hapus index `(disk, path)`; `stored_name` UNIQUE; `deleted_at` dihapus (P2) |
| 24 | rfqs | `rfq_number VARCHAR(32) NOT NULL` UNIQUE (penomoran §2); `status` default `'new'`; `ip_hash BINARY(32) NULL` + index; `requested_at` tanpa default DB; `deleted_at` dihapus |
| 25 | rfq_items | CHECK quantity > 0 |
| 26 | rfq_attachments | Hapus index `disk_path`; `purge_status` default `'retained'`, nilai sesuai 12.3 |
| 27 | rfq_activities | Hanya `created_at` (sudah sesuai 18) |
| 28 | contact_messages | `ip_hash BINARY(32) NULL` + index; `deleted_at` dipertahankan (P2) |
| 29 | seo_metadata | Hapus index `canonical_url`; `deleted_at` dihapus (P2) |
| 30 | redirects | + `old_url_hash BINARY(32) NOT NULL` (P1); `method VARCHAR(16) NOT NULL DEFAULT 'GET'`; `uq_redirects_old_url_hash_method`; hapus UNIQUE `old_url`; `new_url` nullable tanpa index; CHECK status_code; `deleted_at` dihapus (P2) |
| 31 | settings | Tidak ada delta |
| 32 | activity_logs | `ip_address` → `ip_address_masked VARCHAR(45) NULL` tanpa index; `updated_at` dihapus |

### 12.3. Nilai domain yang dibutuhkan spesifikasi dan seeder
| Domain | Nilai |
|---|---|
| `rfqs.status` | `new`, `reviewed`, `in_progress`, `quoted`, `closed`, `rejected`, `cancelled` (label: 08:62-68; transisi: 08:72-89) |
| `rfq_attachments.purge_status` | `retained`, `pending_purge`, `purge_failed`, `file_deleted_record_pending`, `purged` |
| `rfq_activities.activity_type` | 08:58 + `anonymized`, `attachment_purged` |
| Role slug | `super_admin`, `administrator`, `content_editor`, `marketing`, `sales_manager`, `sales`, `viewer` (16:171-177) |
| Permission slug | 07:25-97 |
| Status konten | `draft`, `published`, `archived` (18:157); menu/kategori artikel `active` (18:186, 18:446); contact `new` (18:689) |

### 12.4. Yang tidak boleh dilakukan Codex
- Menambah tabel, atau kolom selain `redirects.old_url_hash` (P1).
- Mengubah ketiga RESTRICT RFQ atau menambah CASCADE pada rantai RFQ.
- Menambah ON UPDATE CASCADE.
- Membuat index pada `VARCHAR(2048)`, `TEXT`, atau `JSON`.
- Memakai `MAX(id)+1`, tabel counter, atau model event untuk `rfq_number`.
- Memakai `TIMESTAMP`, `useCurrent()`, atau `useCurrentOnUpdate()` untuk kolom waktu.
- Membuat UNIQUE partial atau non-unique untuk slug/email.
- Menulis secret ke migration atau seeder.
- Menjalankan `migrate`, mengubah `.env`, atau menyentuh MYSQL_FINAPP/SQL Server.

### 12.5. Test wajib yang harus tercantum dalam spesifikasi
- Migrate penuh dan rollback penuh sesuai urutan 1.4, tanpa error FK.
- Semua nama constraint unik dan ≤ 64 karakter.
- Submission RFQ concurrent menghasilkan nomor unik; tidak ada baris dengan `rfq_number NOT LIKE 'RFQ-%'` setelah commit maupun setelah kegagalan.
- Batas tahun: `2026-12-31 17:30 UTC` → `RFQ-2027-…`.
- Quantity ≤ 0 dan status_code di luar 301/302/410 ditolak oleh DB.
- `DELETE rfqs` gagal selama masih ada item, attachment, atau activity.
- Dua redirect dengan path yang hanya beda huruf besar/kecil dapat disimpan; duplikat persis ditolak.
- Test dari 15:232-245 dan 16:232-247.

---

## 13. Readiness status

**SIAP UNTUK SPESIFIKASI MIGRATION setelah P1–P7 disetujui. BELUM SIAP untuk purge service dan upload RFQ sampai O1–O4 dan O8–O9 diputuskan.**

### Persetujuan yang dibutuhkan dari Anda
Untuk membuka spesifikasi migration, cukup salah satu:
- **"Setujui semua default P1–P7"**, atau
- sebutkan butir P mana yang berbeda dari default.

| ID | Pertanyaan | Default |
|---|---|---|
| P1 | Tambah `redirects.old_url_hash BINARY(32) NOT NULL`? | Ya |
| P2 | Matriks soft delete sesuai tabel P2? | Ya |
| P3 | Email user soft-deleted tetap reserved? | Ya |
| P4 | Satu kategori per artikel? | Ya |
| P5 | Kategori produk many-to-many + parent_id opsional? | Ya |
| P6 | Pertahankan `products.sku` nullable unique? | Ya |
| P7 | Field manufacturing sesuai 18 untuk MVP? | Ya |

Keputusan O1–O4, O8, O9, O12, dan O13 dapat menyusul. Keputusan tersebut tidak mengubah schema.
