# 19. Schema Specification Correction Audit

## 1. Executive summary
Dokumen 18 memiliki struktur lengkap untuk 32 tabel, tetapi belum dapat dianggap schema final tanpa koreksi index URL, strategi media, soft-delete matrix, dan ketelitian status tabel. Temuan paling kritis adalah penggunaan panjang URL sebagai field yang berpotensi diindeks dan ambiguity unique media/path. RFQ sudah memiliki keputusan lifecycle yang kuat, tetapi beberapa kolom attachment dan status purge perlu ditegaskan secara lebih atomic pada level desain.

## 2. Masalah kritis

### 2.1. Index URL panjang
Lokasi: dokumen 18 pada redirects.old_url/new_url, seo_metadata.canonical_url, menu_items.url, media.path, rfq_attachments.disk_path.

Temuan:
- VARCHAR(2048) dengan utf8mb4 berpotensi terlalu berat untuk FULL unique index dan dapat melampaui batas InnoDB key length.
- Dokumen 18 menyebut UNIQUE old_url dan composite disk/path tanpa strategi normalized/hash.

Risiko:
- Migrasi gagal saat membuat unique/full index.
- Tidak konsisten untuk query URL dan path.
- Potensi null/normalization berbeda.

Rekomendasi:
- Simpan URL/path asli dalam VARCHAR/TEXT sesuai kebutuhan.
- Untuk keunikan redirect dan canonical, buat hash kolom fixed-length, misalnya `old_url_hash CHAR(64)` SHA-256.
- Unique `(old_url_hash, method)` atau unique old_url_hash sesuai rule final.
- Verifikasi aplikasi bahwa hash yang disimpan berasal dari URL yang dinormalisasi dan cocok dengan URL asli.
- Jika hash collision yang benar-benar rendah, tetap masukkan `old_url` sebagai not-null dan lakukan validasi hasil dari hash, serta rekam collision sebagai incident, bukan mengandalkan hash sebagai satu-satunya identitas tanpa policy.
- Jangan membuat unique/full index atas VARCHAR 2048.
- Untuk lookup `media.path` dan `rfq_attachment.disk_path`, gunakan hash stored_name atau composite hash path, bukan unique full URL/path.

Status: NEEDS TECHNICAL DESIGN.

### 2.2. Strategi media path dan stored_name
Lokasi: dokumen 18 section 23 media.

Temuan:
- path ditulis UNIQUE(stored_name) dan stored_name ditulis UNIQUE sendiri.
- Composite `(disk, path)` juga disebut sebagai opsi unique.

Risiko:
- Definisi unique ganda atau contradictory.
- Path VARCHAR 2048 berpotensi tidak aman sebagai unique key.

Rekomendasi:
- Gunakan PRIMARY KEY id.
- Simpan `stored_name` sebagai VARCHAR(255) UNIQUE.
- Simpan `disk` sebagai VARCHAR(32).
- Simpan `path` sebagai VARCHAR(2048) tanpa unique/full index.
- Tambahkan `path_hash CHAR(64) NULL` untuk lookup internal atau composite uniqueness `(disk, path_hash)`.
- Jangan UNIQUE disk/path penuh pada MariaDB 10.11.
- `stored_name` merupakan identifier unik yang paling sederhana.
- RFQ attachment dapat memanfaatkan stored_name yang unik dan private disk, terpisah dari public media.

Status: NEEDS TECHNICAL DESIGN.

### 2.3. Duplikasi concept composite primary/unique
Lokasi: role_user, permission_role, product_category_product, product_images, manufacturing_item_media, article_tag, gallery_items.

Temuan:
- Beberapa tabel mendefinisikan composite primary key dan tetap menulis unique identical pada pasangan.
- Beberapa pivot memakai id tambahan + unique pair meski belum dijelaskan; dokumen menyarankan alternate.

Risiko:
- Migrasi dapat membuat index duplikat.
- Konflik desain composite PK versus surrogate ID.

Rekomendasi:
- Untuk pivot murni: gunakan composite PK `(foreign_a_id, foreign_b_id)`.
- Tidak tambah unique identical.
- Jangan tambahkan id BIGINT bila tidak ada kebutuhan record independent.
- Jika setiap pivot perlu timestamps atau metadata, composite PK tetap dapat dipertahankan.
- Jika dokumen memilih surrogate id untuk compatibility Eloquent, maka tetap tidak boleh ada unique identical; unique pair tetap dibutuhkan sebagai unique constraint, bukan composite PK.

Status: RESOLVED CONCEPTUALLY.

## 3. Masalah major

### 3.1. Composite primary key ambiguity pada pivot
Lokasi: dokumen 18 tabel 4, 5, 11, 16, 20, 22.

Temuan:
- Beberapa tabel memakai composite FK/PK tanpa keputusan eksplisit apakah memiliki id tambahan.

Risiko:
- Implementasi Laravel Eloquent dan pivot relation bisa berbeda antar tabel.

Rekomendasi:
- Tetapkan satu convention: composite PK untuk role_user, permission_role, product_category_product, manufacturing_item_media, article_tag; gallery_items tetap boleh memiliki id BIGINT bila diperlakukan sebagai item berurutan.
- Implementasi tidak boleh menentukan otomatis; harus mengikuti spesifikasi migration final.

Status: NEEDS TECHNICAL DESIGN.

### 3.2. Role/permission duplicate unique
Lokasi: tabel roles dan permissions.

Temuan:
- roles memiliki UNIQUE name dan slug.
- permissions memiliki UNIQUE name dan slug.

Analisis:
- Tidak ada kontradiksi bila keduanya memiliki kebutuhan yang jelas; slug adalah identifier seed, name adalah nama permission.
- Permission name dan slug untuk permission tampaknya redundant. Tugas seeder dapat memakai name sebagai slug, jadi kolom slug permission perlu keputusan.

Rekomendasi:
- Untuk permissions, gunakan name sebagai identifier utama unique dan hanya field slug jika ada kebutuhan display/routing.
- Jangan membuat unique ganda yang tidak memiliki use-case.

Status: NEEDS APPROVAL.

### 3.3. Soft-delete matrix belum lengkap
Lokasi: hampir seluruh tabel content.

Temuan:
- Banyak tabel berstatus `deleted_at` PROPOSED, tetapi belum ada keputusan final.

Risiko:
- Unique slug/email/SKU dapat berperilaku tidak terduga saat restore.
- Cascade/RESTRICT berbeda ketika soft delete dan hard delete.

Rekomendasi:
- Tidak semua tabel perlu soft delete.
- Tetapkan soft delete secara eksplisit:

| Domain | Rekomendasi |
|---|---|
| users | Proposed, membutuhkan keputusan karena email unique dan user historical records |
| roles | Proposed atau NO; risk low, permission/audit lebih penting |
| permissions | Proposed atau NO |
| role_user | NO |
| permission_role | NO |
| pages | YES/PROPOSED |
| menus | YES/PROPOSED |
| menu_items | NO atau cascade via menu |
| product_categories | YES/PROPOSED |
| products | YES/PROPOSED |
| product_category_product | NO |
| product_images | NO, relasi soft delete melalui media |
| product_specifications | NO; hard delete or archive via product |
| manufacturing_sections | YES/PROPOSED |
| manufacturing_items | YES/PROPOSED |
| manufacturing_item_media | NO |
| articles | YES/PROPOSED |
| article_categories | YES/PROPOSED |
| article_tags | YES/PROPOSED |
| article_tag | NO |
| galleries | YES/PROPOSED |
| gallery_items | NO |
| media | YES/PROPOSED |
| rfqs | NO untuk CRUD normal; controlled purge only |
| rfq_items | NO; purge via service |
| rfq_attachments | NO; purge via service |
| rfq_activities | NO, append-only/retention policy |
| contact_messages | YES/PROPOSED |
| seo_metadata | YES/PROPOSED atau delete on permanent target |
| redirects | YES/PROPOSED |
| settings | NO; gunakan version/audit |
| activity_logs | NO; append-only/retention |

Status: NEEDS APPROVAL untuk soft delete final.

### 3.4. Users email unique dan soft delete
Lokasi: users.email, users.deleted_at.

Temuan:
- Email unique tetap aktif saat soft-deleted jika tidak ada partial index.
- Restore dapat gagal jika email dipakai akun aktif lain.

Rekomendasi:
- Jika users memakai soft delete, gunakan slug/status untuk reservasi identity atau strategi unique account.
- Tidak boleh membebaskan email tanpa keputusan.
- Restore check account identity dan email conflict.
- Alternative: keep email unique and use users.deleted_at in application to reserve.

Status: NEEDS APPROVAL.

### 3.5. Slug reserved matrix
Lokasi: semua tabel dengan slug.

Temuan:
- Dokumen 18 menyebut slug unique dan soft deleted sebagai reserved secara umum.

Rekomendasi:
- Pertahankan one-column unique slug pada tabel yang memakai soft delete.
- Restore tidak boleh mengubah slug otomatis tanpa approval.
- Restore ditolak jika slug conflict.
- Slug dapat diregenerate melalui proses explicit rename; tidak ada partial unique otomatis.

Status: RESOLVED CONCEPTUALLY.

### 3.6. IP address policy
Lokasi: rfqs.ip_hash, contact_messages.ip_hash, activity_logs.ip_address.

Temuan:
- RFQ dan contact menggunakan `ip_hash`; activity_logs menggunakan `ip_address` dengan deskripsi hashed atau masked.

Risiko:
- Nama dan content tidak konsisten: plaintext/masked/hash tidak boleh dicampur.

Rekomendasi:
- rfqs.ip_hash: harus hash HMAC atau salted hash dengan policy yang ditentukan.
- contact_messages.ip_hash: sama.
- activity_logs.ip_address: ganti spesifikasi menjadi `ip_address_hash` atau `ip_address_masked` sesuai kebutuhan. Jangan menyebut hanya hash atau masking tanpa kolom yang jelas.
- Tidak menyimpan plaintext IP tanpa approval/security policy.

Status: NEEDS APPROVAL.

## 4. Masalah minor

### 4.1. Status TABLE
Lokasi: ringkasan dokumen 18.

Temuan:
- Ringkasan menyatakan 32 tabel COMPLETE, padahal banyak kolom ditandai PROPOSED/OPEN DECISION.

Rekomendasi:
- Gunakan kategori STRUCTURE DEFINED, SCHEMA PROPOSED, SCHEMA FINAL, OPEN DECISION.
- Beberapa tabel dapat structure-defined tetapi belum migration-ready.

Status: NEEDS TECHNICAL DESIGN.

### 4.2. Role/permission unique
Lokasi: role_user dan permission_role.

Temuan:
- Composite primary dan duplicate unique not necessarily conflict, tetapi should avoid duplicate.

Rekomendasi:
- Composite PK recommended no separate unique identical.
- Jika memakai id BIGINT, use unique pair only.

Status: RESOLVED CONCEPTUALLY.

### 4.3. Media path and stored_name
Lokasi: media table.

Temuan:
- Document mentions UNIQUE stored_name and UNIQUE disk/path alternative.

Rekomendasi:
- Primary unique stored_name.
- Optional path_hash for lookup; no full unique path.

Status: NEEDS TECHNICAL DESIGN.

### 4.4. Activity JSON
Lokasi: activity_logs.properties, rfq_activities note/old/new values.

Temuan:
- properties JSON dan old/new VARCHAR 255 mungkin belum cukup untuk payload komplek.

Rekomendasi:
- RFQ activity old/new stays VARCHAR only if scalar values.
- Use JSON payload only for structured metadata and define size limits.
- activity_logs.properties JSON remains PROPOSED based on actual audit events.

Status: NEEDS TECHNICAL DESIGN.

## 5. RFQ attachment lifecycle correction

Status final:
- rfq_attachments.rfq_id RESTRICT.
- rfq_activities.rfq_id RESTRICT.
- rfq_items.rfq_id RESTRICT.
- rfq attachment is private.

State table:
| State | File exists | DB record | Allowed purge action |
|---|---|---|---|
| retained | Yes | Yes | None, while retained |
| pending_purge | Maybe | Yes | Prevent public access, create purge job |
| purge_failed | Maybe | Yes | Retry/reconciliation, keep record |
| file_deleted_record_pending | No | Yes | Delete record in controlled service |
| purged | No | No | Final archive/audit remains according to policy |

Reconciliation:
1. Mark pending_purge.
2. Attempt private file deletion.
3. On success, mark file_deleted_record_pending; do not atomically delete DB record.
4. Delete database record only after file deletion confirmation.
5. On failure, mark purge_failed and keep attachment record plus retry metadata.
6. Activity log remains according to separate retention policy.

No numeric retention period is recommended.

## 6. Activity log separation

### rfq_activities
- RFQ-specific lifecycle.
- Append-only application layer.
- No update/delete UI.
- Purge must use retention service.
- FK rfq_id RESTRICT.
- FK user_id SET NULL.

### activity_logs
- CMS/admin audit general.
- Separate retention.
- Subject polymorphic with no physical FK.
- causer_id SET NULL on user deletion.
- IP policy needs separate decision.

No duplicate RFQ status/assignment event should be written to both unless explicitly needed for general audit and documented.

## 7. Kelayakan schema

**Status: NEEDS SCHEMA TECHNICAL DESIGN sebelum migration.**

Dokumen 18 cukup sebagai spesifikasi awal, tetapi belum final untuk migration karena:
- URL and media index strategy incomplete.
- Soft delete matrix incomplete.
- Composite pivot primary/unique duplicate needs final convention.
- Attachment purge states and file reconciliation need technical design.
- IP storage policy needs approval.
- Collation needs one approved value.
- Numeric retention periods remain open.

## 8. Open decisions

1. Final collation.
2. Whether role/permissions use soft delete.
3. Whether users soft delete.
4. Which content tables use soft delete.
5. Exact soft delete restore/unique slug behavior.
6. Media path uniqueness vs stored_name uniqueness.
7. URL hash strategy for redirects/canonical.
8. RFQ attachment max size and MIME.
9. Retention period for RFQ, attachment, and rfq_activities.
10. IP hash policy vs masked IP in activity logs.
11. Page revisions in MVP.
12. SKU uniqueness in products.
13. Category hierarchy and many-to-many model final.
14. Article category one or many.
15. Settings key list and encryption policy.
