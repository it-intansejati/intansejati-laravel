# 23. Final Database Specification

## Status
- **Status: FINAL — DISETUJUI owner 2026-11-25 (P1–P9) dan DIIMPLEMENTASIKAN di Phase B.** Penanda [PENDING P#] di bawah kini berarti "disetujui sesuai default".
- Dokumen ini adalah **satu-satunya acuan implementasi migration**. Isinya: dokumen 18 + koreksi 22 (C1–C28) + default P1–P9 + keputusan teknis D1–D12 (bagian 2).
- Butir yang masih menunggu persetujuan owner ditandai **[PENDING P#]**. Nilainya adalah default yang direkomendasikan. Jika owner memilih lain, hanya butir tersebut yang berubah.
- Lingkungan terverifikasi 2026-11-25: MariaDB 10.11.15, database `intansejati_dev` (port 3307, default collation `utf8mb4_unicode_ci`, 0 tabel), `innodb_strict_mode=1`, sql_mode strict, Laravel 13.44.1, PHP 8.3.28.

### Hierarki sumber
1. Keputusan terkunci: 17:77-121, 07:99-117, 13:6-56.
2. Dokumen ini (23).
3. Dokumen 22 (koreksi), lalu 18 (struktur awal).
4. Dokumen 05–21 lainnya. Pernyataan yang bertentangan dengan 23 dianggap superseded. Daftarnya ada di `docs/DECISION_REGISTER.md` bagian "Superseded". Dokumen lama tidak ditulis ulang agar riwayat keputusan tetap terlihat.

---

## 1. Ruang lingkup tabel

### 1.1. 32 tabel domain (baseline terkunci)
users, roles, permissions, role_user, permission_role, pages, menus, menu_items, product_categories, products, product_category_product, product_images, product_specifications, manufacturing_sections, manufacturing_items, manufacturing_item_media, articles, article_categories, article_tags, article_tag, galleries, gallery_items, media, rfqs, rfq_items, rfq_attachments, rfq_activities, contact_messages, seo_metadata, redirects, settings, activity_logs.

### 1.2. Tabel infrastruktur framework **[PENDING P8]**
Migration bawaan Laravel yang sudah ada di workspace membuat tabel yang bukan data domain: `migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. `.env` lokal memakai `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.

- **Default:** tabel-tabel ini berada **di luar** hitungan baseline 32 tabel domain dan dipertahankan sesuai bawaan Laravel.
- Alasan:
  - session database memungkinkan "logout semua sesi" (10:10);
  - queue database diperlukan untuk notifikasi RFQ di shared hosting tanpa Redis;
  - `password_reset_tokens` diperlukan untuk reset password admin.
- Alternatif bila owner menolak: session/cache berbasis file dan queue `sync`. Yang tersisa hanya `migrations` dan `password_reset_tokens`.

---

## 2. Keputusan teknis tambahan (D1–D12)
Keputusan rutin dalam kewenangan teknis, diambil berdasarkan keputusan yang sudah ada.

| ID | Keputusan | Alasan |
|---|---|---|
| D1 | Koneksi tetap driver `mysql` (sesuai PLANING §5 "driver mysql Laravel untuk MariaDB"); `engine` diset `InnoDB` di `config/database.php` | Engine eksplisit; tidak mengubah `.env` |
| D2 | Koneksi diset timezone `+00:00` di `config/database.php` | Server `time_zone=SYSTEM`; `NOW()` harus UTC |
| D3 | Index hanya untuk: PK, UNIQUE, FK, kolom filter/sort listing admin & publik. Index 18 pada `created_at` semua tabel, `size_bytes`, `quantity`, `original_name`, `label`, `name` umum, `deleted_at`, `email_verified_at`, `last_login_at`, `phone`, `contact_name`, `country`, `meta_title`, `robots`, `value_type`, `target_date`, `product_name`, `product_sku` **tidak dibuat** | Index tanpa query pemakai hanya menambah biaya tulis; dapat ditambah kemudian tanpa risiko data |
| D4 | `rfq_activities.created_at` dan `activity_logs.created_at` NOT NULL (tetap diisi Eloquent, tanpa default DB) | Baris audit tanpa waktu tidak valid; insert tanpa waktu gagal keras |
| D5 | CHECK `redirects`: `(status_code IN (301,302) AND new_url IS NOT NULL) OR (status_code = 410 AND new_url IS NULL)` | Menggabungkan C19 + C26 di level DB |
| D6 | CHECK dibuat dengan `DB::statement` setelah `Schema::create` | Blueprint tidak menyediakan CHECK |
| D7 | `BINARY(32)` via `$table->binary('col', 32, fixed: true)`; diverifikasi dengan `SHOW CREATE TABLE` di Phase B | Tipe fixed-length |
| D8 | Migration domain: satu file per tabel, urutan 1.4/bagian 6. Migration bawaan `users` disesuaikan dengan spesifikasi ini (tabel yang sama, belum pernah dijalankan) | Rollback granular |
| D9 | Disk storage: `public` untuk `media`; disk privat baru `rfq_private` (root di `storage/app/private/rfq`) untuk attachment | 11:39-41 |
| D10 | Nama pivot kolom `category_id` (product_category_product) dan `tag_id` (article_tag), serta `section_id` (manufacturing_items), dipertahankan; relasi Eloquent memakai key eksplisit | Tidak ada konflik antar dokumen |
| D11 | Test feature default memakai SQLite in-memory (bawaan `phpunit.xml`); test integritas schema MariaDB (FK, CHECK, BINARY, index) dijalankan terhadap `intansejati_dev` **[PENDING P9]** | Lihat bagian 9 |
| D12 | `media` tanpa kolom `disk` privat: semua baris `media.disk='public'`. Attachment RFQ tidak pernah masuk `media` | 06:83 |

---

## 3. Konvensi global
| ID | Aturan |
|---|---|
| G1 | InnoDB, `utf8mb4`, `utf8mb4_unicode_ci` |
| G2 | PK `id BIGINT UNSIGNED AUTO_INCREMENT`; 5 pivot murni memakai composite PK tanpa `id` |
| G3 | FK `BIGINT UNSIGNED`, ON DELETE sesuai bagian 5, **tanpa ON UPDATE**, nama `fk_<table>_<column>` |
| G4 | `uq_<table>_<cols>`, `idx_<table>_<cols>`, `chk_<table>_<rule>`, ≤ 64 karakter |
| G5 | Tidak ada index pada `VARCHAR(2048)`, `TEXT`, `LONGTEXT`, `JSON` |
| G6 | Semua waktu `DATETIME`, UTC, diisi Eloquent/service; tanpa DEFAULT/ON UPDATE DB. `created_at`/`updated_at` nullable kecuali D4 |
| G7 | `deleted_at DATETIME NULL` hanya pada tabel bertanda SD; UNIQUE slug/email penuh (slug/email record terhapus tetap reserved) |
| G8 | Status `VARCHAR(32)` key huruf kecil `snake_case`; bukan ENUM |
| G9 | Boolean `TINYINT(1)` |
| G10 | `JSON` hanya `rfq_items.specifications_snapshot`, `activity_logs.properties` |
| G11 | Tidak ada secret di migration/seeder |

Singkatan kolom tabel di bagian 4:
- `NN` = NOT NULL.
- `—` = tanpa default.
- `ts` = `created_at DATETIME NULL`, `updated_at DATETIME NULL`.
- `SD` = `deleted_at DATETIME NULL`.

---

## 4. Spesifikasi 32 tabel

### 4.1. users — SD **[PENDING P2]**
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| name | VARCHAR(191) | NN | — | |
| email | VARCHAR(191) | NN | — | `uq_users_email` |
| email_verified_at | DATETIME | NULL | NULL | |
| password | VARCHAR(255) | NN | — | Hash Laravel |
| is_active | TINYINT(1) | NN | 1 | `idx_users_is_active` |
| last_login_at | DATETIME | NULL | NULL | |
| remember_token | VARCHAR(100) | NULL | NULL | |
| ts, SD | | | | |

Email user terhapus tetap reserved; restore memeriksa konflik email **[PENDING P3]**.

### 4.2. roles
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| name | VARCHAR(191) | NN | — | `uq_roles_name` |
| slug | VARCHAR(191) | NN | — | `uq_roles_slug` |
| description | VARCHAR(255) | NULL | NULL | |
| is_active | TINYINT(1) | NN | 1 | |
| ts | | | | |

### 4.3. permissions
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| slug | VARCHAR(191) | NN | — | `uq_permissions_slug`; identifier teknis (mis. `rfqs.view`) |
| name | VARCHAR(191) | NN | — | Label manusia, tidak unique |
| description | VARCHAR(255) | NULL | NULL | |
| is_active | TINYINT(1) | NN | 1 | |
| ts | | | | |

### 4.4. role_user
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| role_id | BIGINT UNSIGNED | NN | — | PK(role_id, user_id); FK |
| user_id | BIGINT UNSIGNED | NN | — | FK (index otomatis InnoDB) |
| ts | | | | |

### 4.5. permission_role
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| permission_id | BIGINT UNSIGNED | NN | — | PK(permission_id, role_id); FK |
| role_id | BIGINT UNSIGNED | NN | — | FK |
| ts | | | | |

### 4.6. pages — SD
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| title | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_pages_slug` |
| excerpt | VARCHAR(500) | NULL | NULL | |
| body | LONGTEXT | NULL | NULL | HTML tersanitasi |
| template | VARCHAR(64) | NN | 'default' | |
| status | VARCHAR(32) | NN | 'draft' | `idx_pages_status_published_at (status, published_at)` |
| featured_media_id | BIGINT UNSIGNED | NULL | NULL | FK |
| created_by | BIGINT UNSIGNED | NULL | NULL | FK |
| updated_by | BIGINT UNSIGNED | NULL | NULL | FK |
| published_at | DATETIME | NULL | NULL | |
| ts, SD | | | | |

Status: `draft`, `published`, `archived`.

### 4.7. menus
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| name | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_menus_slug` |
| location | VARCHAR(64) | NULL | NULL | `idx_menus_location`; nilai: `header`, `footer` (default O13) |
| status | VARCHAR(32) | NN | 'active' | Nilai: `active`, `inactive` |
| ts | | | | |

### 4.8. menu_items
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| menu_id | BIGINT UNSIGNED | NN | — | FK; `idx_menu_items_menu_id_sort_order` |
| parent_id | BIGINT UNSIGNED | NULL | NULL | FK self |
| label | VARCHAR(191) | NN | — | |
| url | VARCHAR(2048) | NULL | NULL | Tanpa index |
| route_name | VARCHAR(191) | NULL | NULL | |
| page_id | BIGINT UNSIGNED | NULL | NULL | FK |
| target | VARCHAR(32) | NN | '_self' | `_self`, `_blank` |
| sort_order | INT UNSIGNED | NN | 0 | |
| is_active | TINYINT(1) | NN | 1 | |
| ts | | | | |

Aturan aplikasi: tepat satu dari `url`, `route_name`, `page_id` terisi.

### 4.9. product_categories — SD
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| parent_id | BIGINT UNSIGNED | NULL | NULL | FK self **[PENDING P5]** |
| name | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_product_categories_slug` |
| description | TEXT | NULL | NULL | |
| featured_media_id | BIGINT UNSIGNED | NULL | NULL | FK |
| status | VARCHAR(32) | NN | 'draft' | `idx_product_categories_status_sort_order` |
| sort_order | INT UNSIGNED | NN | 0 | |
| ts, SD | | | | |

### 4.10. products — SD
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| name | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_products_slug` |
| sku | VARCHAR(191) | NULL | NULL | `uq_products_sku` **[PENDING P6]** |
| excerpt | VARCHAR(500) | NULL | NULL | |
| description | LONGTEXT | NULL | NULL | |
| featured_media_id | BIGINT UNSIGNED | NULL | NULL | FK |
| status | VARCHAR(32) | NN | 'draft' | `idx_products_status_published_at` |
| is_featured | TINYINT(1) | NN | 0 | `idx_products_is_featured` |
| created_by | BIGINT UNSIGNED | NULL | NULL | FK |
| updated_by | BIGINT UNSIGNED | NULL | NULL | FK |
| published_at | DATETIME | NULL | NULL | |
| ts, SD | | | | |

### 4.11. product_category_product
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| product_id | BIGINT UNSIGNED | NN | — | PK(product_id, category_id); FK |
| category_id | BIGINT UNSIGNED | NN | — | FK |
| ts | | | | |

### 4.12. product_images
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| product_id | BIGINT UNSIGNED | NN | — | FK; `uq_product_images_product_id_media_id`; `idx_product_images_product_id_sort_order` |
| media_id | BIGINT UNSIGNED | NN | — | FK |
| caption | VARCHAR(500) | NULL | NULL | |
| alt_text | VARCHAR(255) | NULL | NULL | |
| sort_order | INT UNSIGNED | NN | 0 | |
| is_featured | TINYINT(1) | NN | 0 | |
| ts | | | | |

### 4.13. product_specifications
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| product_id | BIGINT UNSIGNED | NN | — | FK; `idx_product_specifications_product_id_sort_order` |
| label | VARCHAR(191) | NN | — | |
| value | TEXT | NN | — | |
| unit | VARCHAR(50) | NULL | NULL | |
| sort_order | SMALLINT UNSIGNED | NN | 0 | |
| ts | | | | |

### 4.14. manufacturing_sections — SD **[PENDING P7]**
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| title | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_manufacturing_sections_slug` |
| description | TEXT | NULL | NULL | |
| featured_media_id | BIGINT UNSIGNED | NULL | NULL | FK |
| status | VARCHAR(32) | NN | 'draft' | `idx_manufacturing_sections_status_sort_order` |
| sort_order | INT UNSIGNED | NN | 0 | |
| ts, SD | | | | |

### 4.15. manufacturing_items — SD **[PENDING P7]**
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| section_id | BIGINT UNSIGNED | NN | — | FK; `idx_manufacturing_items_section_id_sort_order` |
| title | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_manufacturing_items_slug` |
| description | TEXT | NULL | NULL | |
| status | VARCHAR(32) | NN | 'draft' | `idx_manufacturing_items_status` |
| sort_order | INT UNSIGNED | NN | 0 | |
| ts, SD | | | | |

### 4.16. manufacturing_item_media
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| manufacturing_item_id | BIGINT UNSIGNED | NN | — | PK(manufacturing_item_id, media_id); FK; `idx_manufacturing_item_media_manufacturing_item_id_sort_order` (61 karakter) |
| media_id | BIGINT UNSIGNED | NN | — | FK |
| caption | VARCHAR(500) | NULL | NULL | |
| sort_order | INT UNSIGNED | NN | 0 | |
| ts | | | | |

### 4.17. articles — SD
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| article_category_id | BIGINT UNSIGNED | NN | — | FK **[PENDING P4]** |
| author_id | BIGINT UNSIGNED | NULL | NULL | FK |
| title | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_articles_slug` |
| excerpt | VARCHAR(500) | NULL | NULL | |
| body | LONGTEXT | NN | — | HTML tersanitasi |
| featured_media_id | BIGINT UNSIGNED | NULL | NULL | FK |
| status | VARCHAR(32) | NN | 'draft' | `idx_articles_status_published_at` |
| published_at | DATETIME | NULL | NULL | |
| ts, SD | | | | |

### 4.18. article_categories — SD
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| name | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_article_categories_slug` |
| description | TEXT | NULL | NULL | |
| status | VARCHAR(32) | NN | 'active' | `idx_article_categories_status_sort_order` |
| sort_order | INT UNSIGNED | NN | 0 | |
| ts, SD | | | | |

### 4.19. article_tags — SD
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| name | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_article_tags_slug` |
| ts, SD | | | | |

### 4.20. article_tag
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| article_id | BIGINT UNSIGNED | NN | — | PK(article_id, tag_id); FK |
| tag_id | BIGINT UNSIGNED | NN | — | FK |
| ts | | | | |

### 4.21. galleries — SD
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| title | VARCHAR(191) | NN | — | |
| slug | VARCHAR(191) | NN | — | `uq_galleries_slug` |
| description | TEXT | NULL | NULL | |
| cover_media_id | BIGINT UNSIGNED | NULL | NULL | FK |
| status | VARCHAR(32) | NN | 'draft' | `idx_galleries_status_published_at` |
| sort_order | INT UNSIGNED | NN | 0 | |
| published_at | DATETIME | NULL | NULL | |
| ts, SD | | | | |

### 4.22. gallery_items
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| gallery_id | BIGINT UNSIGNED | NN | — | FK; `uq_gallery_items_gallery_id_media_id`; `idx_gallery_items_gallery_id_sort_order` |
| media_id | BIGINT UNSIGNED | NN | — | FK |
| caption | VARCHAR(500) | NULL | NULL | |
| alt_text | VARCHAR(255) | NULL | NULL | |
| sort_order | INT UNSIGNED | NN | 0 | |
| ts | | | | |

### 4.23. media (tanpa soft delete)
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| disk | VARCHAR(32) | NN | 'public' | |
| path | VARCHAR(2048) | NN | — | Tanpa index |
| original_name | VARCHAR(255) | NN | — | |
| stored_name | VARCHAR(255) | NN | — | `uq_media_stored_name`; acak kriptografis, huruf kecil |
| mime_type | VARCHAR(191) | NN | — | `idx_media_mime_type` (filter library) |
| size_bytes | BIGINT UNSIGNED | NN | 0 | |
| checksum | VARCHAR(128) | NULL | NULL | `idx_media_checksum` (deteksi duplikat) |
| alt_text | VARCHAR(255) | NULL | NULL | |
| caption | VARCHAR(500) | NULL | NULL | |
| width | INT UNSIGNED | NULL | NULL | |
| height | INT UNSIGNED | NULL | NULL | |
| uploaded_by | BIGINT UNSIGNED | NULL | NULL | FK |
| ts | | | | |

### 4.24. rfqs (tanpa soft delete)
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| rfq_number | VARCHAR(32) | NN | — | `uq_rfqs_rfq_number` (bagian 7) |
| company_name | VARCHAR(191) | NN | — | `idx_rfqs_company_name` (pencarian admin) |
| contact_name | VARCHAR(191) | NN | — | |
| email | VARCHAR(191) | NN | — | `idx_rfqs_email` (pencarian, rate-limit lookup) |
| phone | VARCHAR(50) | NN | — | |
| country | VARCHAR(191) | NULL | NULL | |
| message | TEXT | NULL | NULL | |
| status | VARCHAR(32) | NN | 'new' | `idx_rfqs_status_assigned_user_id`; `idx_rfqs_status_requested_at` |
| assigned_user_id | BIGINT UNSIGNED | NULL | NULL | FK; `idx_rfqs_assigned_user_id_requested_at` (daftar Sales) |
| internal_notes | TEXT | NULL | NULL | |
| source_url | VARCHAR(2048) | NULL | NULL | Tanpa index |
| ip_hash | BINARY(32) | NULL | NULL | `idx_rfqs_ip_hash`; HMAC-SHA-256 |
| requested_at | DATETIME | NN | — | Diisi service (instant yang sama dengan tahun nomor) |
| ts | | | | |

Status: `new`, `reviewed`, `in_progress`, `quoted`, `closed`, `rejected`, `cancelled` (label dan transisi: 08:60-89).

### 4.25. rfq_items
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| rfq_id | BIGINT UNSIGNED | NN | — | FK RESTRICT |
| product_id | BIGINT UNSIGNED | NULL | NULL | FK |
| product_name | VARCHAR(191) | NN | — | Snapshot |
| product_sku | VARCHAR(191) | NULL | NULL | Snapshot |
| quantity | DECIMAL(18,3) | NN | — | `chk_rfq_items_quantity_positive (quantity > 0)` |
| unit | VARCHAR(50) | NULL | NULL | |
| specifications_snapshot | JSON | NULL | NULL | |
| target_date | DATE | NULL | NULL | |
| ts | | | | |

### 4.26. rfq_attachments
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| rfq_id | BIGINT UNSIGNED | NN | — | FK RESTRICT |
| uploaded_by | BIGINT UNSIGNED | NULL | NULL | FK; NULL untuk submit publik |
| original_name | VARCHAR(255) | NN | — | |
| stored_name | VARCHAR(255) | NN | — | `uq_rfq_attachments_stored_name` |
| disk_path | VARCHAR(2048) | NN | — | Tanpa index; disk `rfq_private` |
| mime_type | VARCHAR(191) | NN | — | |
| size_bytes | BIGINT UNSIGNED | NN | 0 | |
| checksum | VARCHAR(128) | NULL | NULL | |
| purge_status | VARCHAR(32) | NN | 'retained' | `idx_rfq_attachments_purge_status` |
| purge_attempted_at | DATETIME | NULL | NULL | |
| ts | | | | |

purge_status: `retained`, `pending_purge`, `purge_failed`, `file_deleted_record_pending`, `purged`. Download hanya bila `retained`.

### 4.27. rfq_activities (append-only)
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| rfq_id | BIGINT UNSIGNED | NN | — | FK RESTRICT; `idx_rfq_activities_rfq_id_created_at` |
| user_id | BIGINT UNSIGNED | NULL | NULL | FK; NULL = sistem/anonim |
| activity_type | VARCHAR(64) | NN | — | `idx_rfq_activities_activity_type` |
| old_value | VARCHAR(255) | NULL | NULL | |
| new_value | VARCHAR(255) | NULL | NULL | |
| note | TEXT | NULL | NULL | Tanpa PII pelanggan (O8) |
| created_at | DATETIME | **NN** | — | D4; tanpa `updated_at` |

activity_type: `created`, `status_changed`, `assigned`, `internal_note_added`, `attachment_uploaded`, `attachment_removed`, `attachment_downloaded`, `exported`, `contacted_customer`, `anonymized`, `attachment_purged`. Sumber: 08:58, 08:110, ditambah 22 §3.

### 4.28. contact_messages — SD
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| name | VARCHAR(191) | NN | — | |
| email | VARCHAR(191) | NN | — | `idx_contact_messages_email` |
| phone | VARCHAR(50) | NULL | NULL | |
| subject | VARCHAR(191) | NULL | NULL | |
| message | TEXT | NN | — | |
| status | VARCHAR(32) | NN | 'new' | `idx_contact_messages_status_created_at` |
| handled_by | BIGINT UNSIGNED | NULL | NULL | FK |
| handled_at | DATETIME | NULL | NULL | |
| source_url | VARCHAR(2048) | NULL | NULL | Tanpa index |
| ip_hash | BINARY(32) | NULL | NULL | `idx_contact_messages_ip_hash`; kunci HMAC terpisah dari RFQ |
| ts, SD | | | | |

Status: `new`, `read`, `handled`, `spam` (default O13).

### 4.29. seo_metadata (tanpa soft delete)
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| seoable_type | VARCHAR(191) | NN | — | `uq_seo_metadata_seoable_type_seoable_id`; alias morph map: `page`, `product`, `article`, `gallery` |
| seoable_id | BIGINT UNSIGNED | NN | — | Tanpa FK fisik |
| meta_title | VARCHAR(191) | NULL | NULL | |
| meta_description | VARCHAR(500) | NULL | NULL | |
| canonical_url | VARCHAR(2048) | NULL | NULL | Tanpa index |
| og_title | VARCHAR(191) | NULL | NULL | |
| og_description | VARCHAR(500) | NULL | NULL | |
| og_image_id | BIGINT UNSIGNED | NULL | NULL | FK |
| robots | VARCHAR(64) | NULL | NULL | |
| ts | | | | |

### 4.30. redirects (tanpa soft delete)
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| old_url | VARCHAR(2048) | NN | — | URL asli (path + query relatif), tanpa index |
| old_url_hash | BINARY(32) | NN | — | **[PENDING P1]** SHA-256 hasil normalisasi 22 §7.3; `uq_redirects_old_url_hash_method (old_url_hash, method)` |
| new_url | VARCHAR(2048) | NULL | NULL | Tanpa index |
| method | VARCHAR(16) | NN | 'GET' | |
| status_code | SMALLINT UNSIGNED | NN | 301 | `chk_redirects_status_target` (D5) |
| is_active | TINYINT(1) | NN | 1 | `idx_redirects_is_active` |
| hit_count | BIGINT UNSIGNED | NN | 0 | |
| ts | | | | |

### 4.31. settings
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| key_name | VARCHAR(191) | NN | — | `uq_settings_key_name` |
| value | TEXT | NULL | NULL | Bukan secret (18:757) |
| value_type | VARCHAR(32) | NN | 'string' | `string`, `int`, `bool`, `json` |
| group_name | VARCHAR(64) | NULL | NULL | `idx_settings_group_name` |
| description | VARCHAR(255) | NULL | NULL | |
| is_public | TINYINT(1) | NN | 0 | |
| updated_by | BIGINT UNSIGNED | NULL | NULL | FK |
| ts | | | | |

### 4.32. activity_logs (append-only)
| Kolom | Tipe | Null | Default | Key |
|---|---|---|---|---|
| id | BIGINT UNSIGNED AI | NN | — | PK |
| causer_id | BIGINT UNSIGNED | NULL | NULL | FK |
| subject_type | VARCHAR(191) | NULL | NULL | `idx_activity_logs_subject_type_subject_id` |
| subject_id | BIGINT UNSIGNED | NULL | NULL | Tanpa FK fisik |
| action | VARCHAR(64) | NN | — | `idx_activity_logs_action` |
| description | VARCHAR(500) | NULL | NULL | |
| properties | JSON | NULL | NULL | Tanpa PII berlebih |
| ip_address_masked | VARCHAR(45) | NULL | NULL | IPv4 /24, IPv6 /48 |
| user_agent | VARCHAR(500) | NULL | NULL | |
| created_at | DATETIME | **NN** | — | `idx_activity_logs_created_at`; tanpa `updated_at` |

---

## 5. Foreign key (44) dan aturan penghapusan
Tidak ada FK yang memakai ON UPDATE (default InnoDB RESTRICT). Nama constraint `fk_<table>_<column>`.

| # | Tabel.kolom | → | Null | ON DELETE |
|---|---|---|---|---|
| 1 | media.uploaded_by | users.id | YES | SET NULL |
| 2 | role_user.role_id | roles.id | NO | CASCADE |
| 3 | role_user.user_id | users.id | NO | CASCADE |
| 4 | permission_role.permission_id | permissions.id | NO | CASCADE |
| 5 | permission_role.role_id | roles.id | NO | CASCADE |
| 6 | pages.featured_media_id | media.id | YES | SET NULL |
| 7 | pages.created_by | users.id | YES | SET NULL |
| 8 | pages.updated_by | users.id | YES | SET NULL |
| 9 | menu_items.menu_id | menus.id | NO | CASCADE |
| 10 | menu_items.parent_id | menu_items.id | YES | SET NULL |
| 11 | menu_items.page_id | pages.id | YES | SET NULL |
| 12 | product_categories.parent_id | product_categories.id | YES | SET NULL |
| 13 | product_categories.featured_media_id | media.id | YES | SET NULL |
| 14 | products.featured_media_id | media.id | YES | SET NULL |
| 15 | products.created_by | users.id | YES | SET NULL |
| 16 | products.updated_by | users.id | YES | SET NULL |
| 17 | product_category_product.product_id | products.id | NO | CASCADE |
| 18 | product_category_product.category_id | product_categories.id | NO | CASCADE |
| 19 | product_images.product_id | products.id | NO | CASCADE |
| 20 | product_images.media_id | media.id | NO | RESTRICT |
| 21 | product_specifications.product_id | products.id | NO | CASCADE |
| 22 | manufacturing_sections.featured_media_id | media.id | YES | SET NULL |
| 23 | manufacturing_items.section_id | manufacturing_sections.id | NO | CASCADE |
| 24 | manufacturing_item_media.manufacturing_item_id | manufacturing_items.id | NO | CASCADE |
| 25 | manufacturing_item_media.media_id | media.id | NO | RESTRICT |
| 26 | articles.article_category_id | article_categories.id | NO | RESTRICT |
| 27 | articles.author_id | users.id | YES | SET NULL |
| 28 | articles.featured_media_id | media.id | YES | SET NULL |
| 29 | article_tag.article_id | articles.id | NO | CASCADE |
| 30 | article_tag.tag_id | article_tags.id | NO | CASCADE |
| 31 | galleries.cover_media_id | media.id | YES | SET NULL |
| 32 | gallery_items.gallery_id | galleries.id | NO | CASCADE |
| 33 | gallery_items.media_id | media.id | NO | RESTRICT |
| 34 | rfqs.assigned_user_id | users.id | YES | SET NULL |
| 35 | rfq_items.rfq_id | rfqs.id | NO | **RESTRICT** (terkunci) |
| 36 | rfq_items.product_id | products.id | YES | SET NULL |
| 37 | rfq_attachments.rfq_id | rfqs.id | NO | **RESTRICT** (terkunci) |
| 38 | rfq_attachments.uploaded_by | users.id | YES | SET NULL |
| 39 | rfq_activities.rfq_id | rfqs.id | NO | **RESTRICT** (terkunci) |
| 40 | rfq_activities.user_id | users.id | YES | SET NULL |
| 41 | contact_messages.handled_by | users.id | YES | SET NULL |
| 42 | seo_metadata.og_image_id | media.id | YES | SET NULL |
| 43 | settings.updated_by | users.id | YES | SET NULL |
| 44 | activity_logs.causer_id | users.id | YES | SET NULL |

Tanpa FK fisik: `seo_metadata.(seoable_type, seoable_id)` dan `activity_logs.(subject_type, subject_id)`.

Aturan aplikasi yang melengkapi FK:
- Soft delete tidak memicu FK. Menghapus permanen konten wajib menghapus `seo_metadata`-nya lewat service (13:73).
- Hapus media diblok bila dirujuk oleh salah satu dari 10 kolom media (22 §5.3).
- RFQ tidak memiliki aksi delete di CRUD. Hanya purge service (bagian 8).

---

## 6. Ringkasan soft delete **[PENDING P2]**
| Soft delete (SD) | Tanpa soft delete |
|---|---|
| users, pages, product_categories, products, manufacturing_sections, manufacturing_items, articles, article_categories, article_tags, galleries, contact_messages | roles, permissions, 5 pivot, menus, menu_items, product_images, product_specifications, gallery_items, media, rfqs, rfq_items, rfq_attachments, rfq_activities, seo_metadata, redirects, settings, activity_logs |

Restore: memeriksa konflik slug (atau email untuk users) terhadap baris aktif dan baris terhapus lain. Bila konflik, restore ditolak dengan pesan jelas, atau dilanjutkan lewat rename slug eksplisit (17:117-121).

---

## 7. Urutan migration

Framework (sudah ada; nasib tabel non-domain = P8):
- `0001_01_01_000000` users (disesuaikan dengan 4.1) + password_reset_tokens + sessions
- `0001_01_01_000001` cache, cache_locks
- `0001_01_01_000002` jobs, job_batches, failed_jobs

Domain, satu file per tabel, berurutan: 2 media → 3 roles → 4 permissions → 5 role_user → 6 permission_role → 7 pages → 8 menus → 9 menu_items → 10 product_categories → 11 products → 12 product_category_product → 13 product_images → 14 product_specifications → 15 manufacturing_sections → 16 manufacturing_items → 17 manufacturing_item_media → 18 article_categories → 19 article_tags → 20 articles → 21 article_tag → 22 galleries → 23 gallery_items → 24 rfqs → 25 rfq_items → 26 rfq_attachments → 27 rfq_activities → 28 contact_messages → 29 seo_metadata → 30 redirects → 31 settings → 32 activity_logs.

Rollback adalah kebalikan persis urutan di atas. Setiap `down()` hanya men-drop tabelnya sendiri.

---

## 8. Strategi nomor RFQ
Detail lengkap ada di 22 §2. Ringkasnya:
1. `DB::transaction` di `RfqSubmissionService`. Bukan model event.
2. `now` UTC dibaca satu kali → `requested_at`. Tahun = `now` dalam `Asia/Jakarta` (konfigurasi aplikasi `app.business_timezone`).
3. Insert `rfqs` dengan `rfq_number` = UUID v4 tanpa tanda hubung (32 karakter heks).
4. Ambil ID → `RFQ-{tahun}-{str_pad(id, 6, '0', STR_PAD_LEFT)}` → `UPDATE … WHERE id=? AND rfq_number=<uuid>` (affected rows harus 1).
5. Insert `rfq_items` (≥ 1) dan `rfq_activities` `created`.
6. Cek invariant `^RFQ-[0-9]{4}-[0-9]{6,}$` → commit.
7. Upload file attachment ke disk `rfq_private` dan notifikasi dijalankan setelah commit.

Larangan: `MAX(id)+1`, tabel counter, reset tahunan. Gap ID valid. Duplicate pada UUID → retry satu kali. Duplicate pada nomor final → incident, tanpa retry.

---

## 9. Strategi retensi dan purge
- Mekanisme (schema-independent): 22 §3 berlaku. Anchor `rfqs`, anonimisasi header, 5 status attachment, urutan purge per attachment lalu per RFQ, RESTRICT sebagai backstop.
- **Default aman sampai O1 diputuskan: tidak ada purge otomatis.** Nilai retensi dibaca dari konfigurasi. Selama nilainya kosong, purge command menolak berjalan dan tidak ada data yang dihapus.
- Default kebijakan yang direkomendasikan (pending owner, tidak memengaruhi schema): O3 = hapus record attachment setelah file terhapus; O4 = opsi A (activity boleh lebih lama dari RFQ); O8 = larang PII di `note` + redaksi oleh purge; O9 = placeholder `[dihapus]`, dan `rfq_number` boleh tetap di log purge.

---

## 10. Strategi pengujian schema **[PENDING P9]**
- `phpunit.xml` bawaan memakai SQLite in-memory. Ini cocok untuk feature/authorization test tanpa menyentuh database mana pun.
- SQLite tidak memvalidasi perilaku MariaDB: CHECK dari `DB::statement`, `BINARY(32)`, nama constraint, batas index. Karena itu test integritas schema harus berjalan di MariaDB.
- **Default:** migration pertama dijalankan sekali pada `intansejati_dev` yang saat ini **kosong (0 tabel)**. Test integritas memakai `DatabaseTransactions` sehingga setiap test di-rollback dan tidak menghapus data.
- `migrate:fresh`, `migrate:rollback` penuh, dan `RefreshDatabase` terhadap `intansejati_dev` **tidak dijalankan** tanpa persetujuan eksplisit, karena menghapus data.
- Alternatif yang lebih bersih: database terpisah `intansejati_test` di service yang sama. Ini memerlukan pembuatan database baru, jadi butuh persetujuan.

---

## 11. Checklist verifikasi Phase B (setelah gate disetujui)
1. `php artisan migrate --pretend` ditinjau sebelum eksekusi.
2. `php artisan migrate` pada `intansejati_dev` (koneksi diverifikasi `SELECT DATABASE()`).
3. `information_schema`: 32 tabel domain, 44 FK dengan aturan sesuai bagian 5, nama constraint ≤ 64 karakter, tidak ada index pada kolom 2048.
4. `SHOW CREATE TABLE` untuk `rfqs`, `redirects`, `rfq_items`, `activity_logs` (BINARY, CHECK, DATETIME).
5. Test integritas: RESTRICT RFQ, SET NULL user/product, CASCADE pivot, UNIQUE slug/email/stored_name/redirect hash, CHECK quantity/redirect.
6. Rollback satu langkah per tabel teruji hanya dengan persetujuan P9.
