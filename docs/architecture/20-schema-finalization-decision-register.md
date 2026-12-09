# 20. Schema Finalization Decision Register

## 1. Executive summary

Dokumen 18 adalah spesifikasi struktur awal yang mencakup seluruh 32 tabel. Dokumen 19 secara tepat mengidentifikasi masalah index URL, strategi media, duplicate pivot, soft delete, IP, dan status tabel. Namun dokumen 18 masih mengklaim 32 tabel sebagai `COMPLETE` meskipun banyak kolom bertanda `PROPOSED` atau `OPEN DECISION`.

Klasifikasi final:
- **CONFIRMED:** keputusan final RFQ, RBAC, baseline tabel, tipe primary key, dan aturan restrict pada RFQ child.
- **CORRECTION REQUIRED:** perbaikan kontrak dokumen 18/19 sebelum migration, terutama index URL, unique media, pivot key, dan status tabel.
- **NEEDS TECHNICAL DESIGN:** media path/hash, soft-delete matrix, IP storage, purge state, collation, dan index naming.
- **OPEN DECISION:** periode retensi, ukuran/MIME attachment, SKU, hierarchy, page revisions, dan beberapa detail konten.
- **NOT APPLICABLE:** reset RFQ tahunan, counter table, dan IP plaintext sebagai default.

Status rekomendasi: **NEEDS TECHNICAL DESIGN**, bukan READY FOR MIGRATION.

## 2. Bukti sumber

Bukti utama:
- Dokumen 18 baris 7-16: target MariaDB, BIGINT, 32 tabel, status COMPLETE/PROPOSED.
- Dokumen 18 baris 103-118: pivot role_user dan definisi composite PK/unique.
- Dokumen 18 baris 124-140: pivot permission_role dan unique.
- Dokumen 18 baris 545-560: kontradiksi media path/stored_name.
- Dokumen 18 baris 568-670: RFQ, RFQ item, attachment, dan activity.
- Dokumen 18 baris 807-897: registry FK, unique, dan composite index.
- Dokumen 18 baris 914-938: OPEN DECISION dan ringkasan readiness.
- Dokumen 19 baris 8-74: critical index/media/pivot.
- Dokumen 19 baris 110-203: soft delete/IP policy.
- Dokumen 19 baris 256-304: RFQ lifecycle/activity split.

## 3. Critical findings

### 3.1. URL index menggunakan VARCHAR 2048
**Status:** NEEDS TECHNICAL DESIGN.

Lokasi:
- Dokumen 18: redirects.old_url/new_url, seo_metadata.canonical_url, menu_items.url, rfq.source_url/contact source_url.
- Dokumen 18 line 739-740, 715, 207, 585/692.
- Dokumen 19 line 8-29.

Temuan:
- UTF8MB4 panjang 2048 dapat melampaui key length InnoDB untuk unique/full index.
- Dokumen 18 menyebut UNIQUE old_url tanpa hash dan canonical_url sebagai index, tidak cukup untuk memastikan MariaDB-safe index.

Risiko:
- Migration gagal saat membuat unique index.
- Normalisasi URL berbeda menghasilkan data duplikat.
- Search berdasarkan URL panjang menjadi tidak konsisten.

Rekomendasi:
- Simpan URL asli.
- Tambahkan fixed-length hash SHA-256 bila perlu lookup unique.
- Gunakan unique `(old_url_hash, method)` atau unique hash untuk redirect.
- Canonical_url dapat menjadi index normal atau tidak diindex penuh, sesuai kebutuhan.
- Tidak membuat prefix index sebagai satu-satunya jaminan uniqueness.

### 3.2. Media path dan stored_name tidak konsisten
**Status:** CORRECTION REQUIRED.

Lokasi:
- Dokumen 18 line 545-560.
- Dokumen 19 line 31-52.

Temuan:
- `path` ditulis sebagai UNIQUE(stored_name), lalu `stored_name` juga UNIQUE.
- Composite `(disk, path)` disebut sebagai alternatif unique.

Rekomendasi final:
- Primary key id tetap BIGINT UNSIGNED.
- `stored_name VARCHAR(255) UNIQUE`.
- `disk VARCHAR(32) NOT NULL`.
- `path VARCHAR(2048) NOT NULL` tanpa unique/full index.
- Tambahkan `path_hash CHAR(64) NULL` bila lookup disk/path perlu unique.
- Unique `(disk,path_hash)` hanya bila hash collision handling ditentukan.
- Jangan UNIQUE disk/path 2048 secara full.

### 3.3. Composite pivot dan duplicate unique
**Status:** CORRECTION REQUIRED.

Lokasi:
- role_user: dokumen 18 line 103-118.
- permission_role: line 124-140.
- product_category_product: line 279-294.
- product_images: line 300-318.
- manufacturing_item_media: line 391-404.
- article_tag: line 473-484.
- gallery_items: line 514-529.

Temuan:
- Pivot murni dapat memakai composite PK dan tidak perlu unique identik.
- Pivot dengan surrogate id harus memakai unique `(foreign_a_id, foreign_b_id)` tanpa composite PK identik.
- gallery_items memiliki id dan unique pair, sehingga dapat mempertahankan surrogate ID karena merupakan item berurutan.

Rekomendasi:
- role_user: composite `(role_id,user_id)`.
- permission_role: composite `(permission_id,role_id)`.
- product_category_product: composite `(product_id,category_id)`.
- manufacturing_item_media: composite `(manufacturing_item_id,media_id)`.
- article_tag: composite `(article_id,tag_id)`.
- product_images: id BIGINT + unique `(product_id,media_id)`.
- gallery_items: id BIGINT + unique `(gallery_id,media_id)`.

## 4. Major findings

### 4.1. Status tabel terlalu optimistis
**Status:** NEEDS TECHNICAL DESIGN.

Lokasi: dokumen 18 line 7-23 dan setiap status table.

Temuan:
- Ringkasan menyatakan 32 tabel COMPLETE meskipun beberapa tabel memiliki field dan soft delete yang PROPOSED/OPEN DECISION.

Rekomendasi:
- Struktur tabel dapat diklasifikasikan sebagai STRUCTURE DEFINED.
- DETAIL migration status tetap SCHEMA PROPOSED sampai kolom/retention/soft-delete didefinisikan.
- SCHEMA FINAL hanya setelah open decisions ditutup.

### 4.2. Soft delete tidak konsisten
**Status:** NEEDS APPROVAL.

Matriks rekomendasi:

| Tabel | Soft delete | Alasan |
|---|---|---|
| users | OPEN/PROPOSED | email unique dan histori user |
| roles | OPEN/PROPOSED | historis assignment |
| permissions | OPEN/PROPOSED | perubahan permission harus diaudit |
| role_user | NO | pivot tidak independen |
| permission_role | NO | pivot tidak independen |
| pages | PROPOSED | publication/archive dan slug reserved |
| menus | PROPOSED | slug/menu reserved |
| menu_items | NO/PROPOSED | cascade via menu/self hierarchy |
| product_categories | PROPOSED | slug reserved |
| products | PROPOSED | SKU/slug/product snapshot |
| product_category_product | NO | pivot |
| product_images | NO | referensi media independen |
| product_specifications | NO | data child produk |
| manufacturing_sections/items | PROPOSED | content lifecycle |
| manufacturing_item_media | NO | pivot |
| articles/categories/tags | PROPOSED | slug reserved dan histori |
| article_tag | NO | pivot |
| galleries/gallery_items | galleries PROPOSED, items NO | album vs child item |
| media | PROPOSED | dependencies via RESTRICT |
| rfqs | NO normal CRUD | controlled purge only |
| rfq_items | NO | purge service explicit |
| rfq_attachments | NO | purge service explicit |
| rfq_activities | NO | append-only/retention |
| contact_messages | PROPOSED | retention/content handling |
| seo_metadata | PROPOSED | mengikuti lifecycle target |
| redirects | PROPOSED | slug/url/retention |
| settings | NO | audit updates |
| activity_logs | NO | append-only/retention |

### 4.3. Users email unique dan soft delete
**Status:** OPEN DECISION.

Lokasi: users.email, users.deleted_at.

Temuan:
- Unique email aktif bila soft-deleted tetap ada.
- Restore dapat fail jika email dipakai pengguna lain.

Rekomendasi:
- Jangan membebaskan email secara otomatis.
- Gunakan restored account check terhadap email unique.
- Jika soft delete dipilih, terapkan policy reservasi identity atau partial unique dengan keputusan MariaDB yang tepat.

### 4.4. IP address policy
**Status:** OPEN DECISION.

Lokasi:
- rfqs.ip_hash.
- contact_messages.ip_hash.
- activity_logs.ip_address.

Rekomendasi:
- RFQ/contact harus menyimpan hash HMAC atau salted hash bila hanya untuk abuse prevention.
- activity_logs harus memakai nama kolom eksplisit `ip_address_hash` atau `ip_address_masked`.
- Tidak menyimpan plaintext IP sebagai default.
- Jangan menyebut hashed atau masked sebagai satu label data.

## 5. Minor findings

### 5.1. Permission name dan slug di permissions
Lokasi: permissions.name dan permissions.slug.

Status: NEEDS APPROVAL.

Rekomendasi:
- Gunakan name sebagai identifier permission utama.
- Tambahkan slug hanya bila ada kebutuhan display/routing berbeda.
- Hindari dua unique key yang sama fungsinya.

### 5.2. Activity log old/new value
Lokasi: rfq_activities.old_value/new_value dan activity_logs.properties.

Status: NEEDS TECHNICAL DESIGN.

Rekomendasi:
- old/new dapat tetap VARCHAR untuk scalar; JSON properties untuk payload structured.
- Tambahkan size limit/JSON validation.
- Jangan menyimpan PII berlebihan.

### 5.3. Status enum vs varchar
Lokasi: rfqs.status dan content status.

Status: CONFIRMED CONCEPTUALLY.

Rekomendasi:
- Gunakan VARCHAR(32) dan state-machine application; hindari ENUM MariaDB agar perubahan status tidak memerlukan alter.

### 5.4. Quantity
Lokasi: rfq_items.quantity DECIMAL(18,3).

Status: CONFIRMED.

Rekomendasi:
- Gunakan CHECK quantity > 0 bila deployment MariaDB mendukung strict enforcement.
- Application validation tetap wajib.

## 6. RFQ attachment lifecycle

### States

| State | File | DB row | Action |
|---|---|---|---|
| retained | exists | exists | normal access |
| pending_purge | exists or uncertain | exists | purge job pending |
| purge_failed | uncertain | exists | retry/reconciliation |
| file_deleted_record_pending | not exists | exists | delete DB row |
| purged | not exists | no row | retained audit according to policy |

Ketentuan:
- `rfq_attachments.rfq_id` RESTRICT.
- `rfq_activities.rfq_id` RESTRICT.
- `rfq_items.rfq_id` RESTRICT.
- Jika file gagal, database row tetap ada untuk retry/reconciliation.
- File dan DB tidak dianggap transaksi atomik.
- Purge row only after file is confirmed deleted or policy explicitly allows record-only cleanup.

## 7. Activity separation

### rfq_activities
- RFQ lifecycle only.
- Append-only.
- user_id SET NULL.
- rfq_id RESTRICT.
- Retention separate from RFQ/attachment.

### activity_logs
- CMS/admin general audit.
- subject polymorphic no physical FK.
- causer_id SET NULL.
- IP policy separate.
- Retention and JSON detail open.

Duplicate RFQ events in both tables should only occur for explicit general audit needs.

## 8. FK audit matrix

| FK | Tipe | ON DELETE | Status |
|---|---|---|---|
| rfq_items.rfq_id | BIGINT UNSIGNED | RESTRICT | CONFIRMED |
| rfq_items.product_id | BIGINT UNSIGNED | SET NULL | CONFIRMED |
| rfq_attachments.rfq_id | BIGINT UNSIGNED | RESTRICT | CONFIRMED |
| rfq_attachments.uploaded_by | BIGINT UNSIGNED | SET NULL | CONFIRMED |
| rfq_activities.rfq_id | BIGINT UNSIGNED | RESTRICT | CONFIRMED |
| rfq_activities.user_id | BIGINT UNSIGNED | SET NULL | CONFIRMED |
| rfqs.assigned_user_id | BIGINT UNSIGNED | SET NULL | CONFIRMED |
| manufacturing_item_media.item/media | BIGINT UNSIGNED | CASCADE/RESTRICT | CHECK definition consistent |
| articles.category/author/featured_media | BIGINT UNSIGNED | RESTRICT/SET NULL | NEEDS TECHNICAL REVIEW |
| pages created_by/updated_by | BIGINT UNSIGNED | SET NULL | NEEDS TECHNICAL REVIEW |
| media uploaded_by | BIGINT UNSIGNED | SET NULL | CONFIRMED |
| contact_messages handled_by | BIGINT UNSIGNED | SET NULL | CONFIRMED |
| settings updated_by | BIGINT UNSIGNED | SET NULL | CONFIRMED |
| activity_logs causer_id | BIGINT UNSIGNED | SET NULL | CONFIRMED |
| polymorphic seo/subject | BIGINT UNSIGNED | NO FK | CONFIRMED |

## 9. Open decisions

1. Final MariaDB collation.
2. Soft delete table list.
3. Email unique behavior for soft-deleted users.
4. Media path/stored_name/path_hash strategy.
5. URL hash strategy for redirects/canonical.
6. RFQ and attachment retention periods.
7. RFQ activity retention period.
8. Attachment max size and MIME list.
9. Private attachment delivery implementation.
10. IP hash/mask policy for RFQ/contact/activity.
11. SKU uniqueness.
12. Product category hierarchy.
13. Article category and tag strategy final detail.
14. Page revisions in MVP.
15. Exact settings key list and encryption policy.
16. Activity log properties JSON detail.

## 10. Readiness status

**NEEDS SCHEMA TECHNICAL DESIGN**.

Dokumen 18 memiliki struktur tabel 32 cukup sebagai baseline, tetapi belum final untuk migration.

Pekerjaan berikutnya:
1. Finalize collation.
2. Finalize soft-delete matrix.
3. Finalize URL/hash/index strategy.
4. Finalize media/stored_name/path strategy.
5. Finalize RFQ purge/retention states.
6. Finalize pivot PK vs surrogate ID convention.
7. Finalize IP policy.
8. Hanya setelah itu membuat schema migration specification final.
