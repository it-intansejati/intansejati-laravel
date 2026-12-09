# 15. Database Implementation Plan

## 1. Tujuan
Dokumen ini menjadi panduan implementasi 32 tabel MVP pada Laravel 13 dan MariaDB 10.11. Dokumen tidak menggantikan approval data/retensi dan bukan instruksi untuk dijalankan sekarang.

## 2. Dependency audit

### Kelompok 1 — tidak bergantung domain lain
- users
- roles
- permissions
- product_categories
- article_categories
- article_tags
- media
- settings
- redirect? redirects tidak memiliki foreign key wajib pada model lain pada baseline; buat setelah pages/products/articles/galleries hanya jika referensi target diterapkan.

### Kelompok 2 — bergantung Kelompok 1
- role_user -> users, roles
- permission_role -> permissions, roles
- pages -> users optional
- menus
- menu_items -> menus dan parent menu_items nullable
- products -> users optional
- manufacturing_sections -> users optional
- articles -> users, article_categories
- galleries -> users, media optional
- contact_messages
- seo_metadata -> polymorphic target only, tidak memiliki foreign key fisik
- redirects
- activity_logs -> users nullable dan subject polymorphic tanpa foreign key fake

### Kelompok 3 — bergantung Kelompok 2
- product_category_product -> products, product_categories
- product_images -> products, media
- product_specifications -> products
- manufacturing_items -> manufacturing_sections
- manufacturing_item_media -> manufacturing_items, media
- article_tag -> articles, article_tags
- gallery_items -> galleries, media
- rfqs -> users optional assignment
- rfq_items -> rfqs, products nullable
- rfq_attachments -> rfqs, users nullable
- rfq_activities -> rfqs, users nullable

## 3. Urutan migration rekomendasi

1. users
2. roles
3. permissions
4. role_user
5. permission_role
6. pages
7. menus
8. menu_items
9. product_categories
10. products
11. product_category_product
12. media
13. product_images
14. product_specifications
15. manufacturing_sections
16. manufacturing_items
17. manufacturing_item_media
18. article_categories
19. article_tags
20. articles
21. article_tag
22. galleries
23. gallery_items
24. rfqs
25. rfq_items
26. rfq_attachments
27. rfq_activities
28. contact_messages
29. seo_metadata
30. redirects
31. settings
32. activity_logs

Urutan media setelah products dapat juga dipindahkan sebelum media relations. Urutan ini menghindari foreign key sebelum parent tersedia.

## 4. Circular dependency

Tidak ada circular dependency fisik yang wajib pada baseline.

- menu_items memiliki self-reference parent_id; nullable dan dapat dibuat dalam tabel yang sama.
- SEO tidak memiliki foreign key polymorphic ke banyak tabel.
- Activity log tidak memiliki foreign key fake ke subject domain.
- rfq_items menyimpan snapshot dan tidak mempertahankan dependency nama/SKU pada products.

## 5. Tipe migration MariaDB 10.11

### Umum
- `$table->id()` = BIGINT UNSIGNED pada migration Laravel.
- Foreign key `$table->foreignId(...)->nullable()->constrained(...);` gunakan unsigned BIGINT secara konsisten.
- `$table->string(..., 191)` untuk kolom yang dipakai unique/slug/index.
- `$table->text` untuk body, message, dan spec besar; hindari unique langsung pada text.
- `$table->longText` untuk rich text yang memang membutuhkan ukuran besar.
- `$table->decimal('quantity', 18, 3)->...` untuk RFQ item quantity.
- `$table->json` untuk specifications_snapshot dan payload yang memang JSON.
- `$table->timestamp` dan `$table->timestamps()` sesuai kebutuhan.
- Status menggunakan VARCHAR(32), bukan ENUM, agar transisi state dapat diubah tanpa migrasi enum.
- Soft delete ditambahkan hanya pada tabel yang menyetujui histori.

### Kunci RBAC
- users.email unique.
- roles.slug unique.
- permissions.name unique atau composite `(name, guard_name)` bila guard disediakan.
- role_user unique `(role_id, user_id)`.
- permission_role unique `(permission_id, role_id)`.
- Index role/permission foreign key dibuat otomatis atau ditambahkan eksplisit bila perlu.

### CMS dan konten
- pages.slug unique.
- products.slug unique.
- product_categories.slug unique.
- articles.slug unique.
- article_categories.slug unique.
- article_tags.slug unique.
- galleries.slug unique.
- Gunakan composite index `(status, published_at)` untuk listing publik.
- Index `featured` dan foreign key sebagai kebutuhan query.

### SEO polymorphic
- seo_metadata memiliki `(seoable_type, seoable_id)` unique composite.
- seoable_type VARCHAR(191).
- seoable_id BIGINT UNSIGNED.
- Tambahkan index terpisah pada seoable_id jika diperlukan; tidak membuat foreign key polymorphic.
- Morph map wajib terdaftar stabil.

### Media
- media original_name, mime_type, disk, path, size_bytes, alt_text, caption.
- product_images unique `(product_id, media_id)` dan index `(product_id, sort_order, is_featured)`.
- gallery_items unique `(gallery_id, media_id)` dan index `(gallery_id, sort_order)`.
- manufacturing_item_media unique `(manufacturing_item_id, media_id)` dan index `(manufacturing_item_id, sort_order)`.

## 6. Strategi foreign key dan delete

- RBAC pivot: ON DELETE CASCADE.
- Menu items: parent_id ON DELETE CASCADE atau SET NULL. Rekomendasi SET NULL agar item child tidak hilang saat parent dihapus.
- Product category pivot: ON DELETE CASCADE.
- Product images/specifications: cascade untuk data child milik produk.
- Article tag pivot: cascade pada pivot.
- Gallery items/manufacturing media: cascade pivot; media parent memakai RESTRICT/logic aplikasi agar media tidak terhapus saat masih digunakan.
- rfqs.assigned_user_id: ON DELETE SET NULL.
- rfq_items.rfq_id: ON DELETE RESTRICT; purge service menghapus rfq_items secara eksplisit setelah retention disetujui.
- rfq_items.product_id: ON DELETE SET NULL.
- rfq_attachments.uploaded_by: ON DELETE SET NULL.
- rfq_attachments.rfq_id: RESTRICT. RFQ tidak dapat dipurge selama attachment record masih ada.
- rfq_activities.user_id: ON DELETE SET NULL.
- rfq_activities.rfq_id: RESTRICT. RFQ tidak dapat dipurge selama aktivitas terkait masih wajib disimpan.
- User creations: ON DELETE SET NULL untuk audit yang ingin mempertahankan histori.

## 6A. Permission pivot dan slug policy

- `permission_role` wajib memiliki UNIQUE `(permission_id, role_id)`.
- `role_user` wajib memiliki UNIQUE `(role_id, user_id)`.
- `article_tag` wajib memiliki UNIQUE `(article_id, tag_id)`.
- `product_category_product` wajib memiliki UNIQUE `(product_id, category_id)`.
- Semua slug tetap unique pada record aktif dan soft deleted. Slug record yang di-soft-delete tetap dianggap terpakai.
- Restore slug harus memeriksa konflik aktif/terreservasi. Restore ditolak dengan pesan jelas atau dilakukan melalui proses penggantian slug yang disetujui.
- Jangan mengubah unique slug menjadi non-unique atau partial-index tanpa keputusan arsitektur MariaDB dan persetujuan eksplisit.

## 6B. Kebijakan purge dan retention RFQ

- RFQ tidak boleh dihapus permanen melalui CRUD biasa.
- Penghapusan permanen hanya melalui purge service khusus setelah kebijakan retensi disetujui.
- Purge harus memproses rfq_items, rfq_attachments, rfq_activities, dan storage attachment secara eksplisit.
- rfq_activities dipertahankan sesuai kebijakan retensi dan tidak boleh cascade secara implisit.
- Sebelum retention final disetujui, RFQ item tidak boleh menerima cascade delete sembarangan dan attachment tidak boleh dihapus oleh CRUD biasa.

## 6C. Urutan purge RFQ
1. Pastikan RFQ memenuhi syarat retention dan tidak ada proses aktif.
2. Periksa seluruh attachment dan private storage location.
3. Ubah atau nonaktifkan akses attachment sebelum purge.
4. Hapus file private storage satu per satu secara terkelola.
5. Catat file sukses atau gagal; file gagal tetap terkait attachment untuk retry/reconciliation.
6. Jangan menghapus rfq_attachment record sebelum file berhasil diproses atau retention policy secara sah mengizinkan record-only cleanup.
7. Hapus rfq_attachments secara eksplisit setelah file selesai ditangani.
8. Hapus rfq_items secara eksplisit.
9. Arsipkan atau anonimisasi rfq_activities sesuai retention; hapus activity hanya jika policy mengizinkan.
10. Setelah semua foreign key RESTRICT ditangani, hapus RFQ.
11. Catat hasil purge pada audit log.

Filesystem dan database bukan satu transaksi atomik. Jika file gagal, database tetap utuh untuk retry dan reconciliation.

## 7. Indeks utama

- users: email unique, is_active.
- role_user: unique `(role_id, user_id)`.
- permission_role: unique `(permission_id, role_id)`, FK index.
- pages/products/articles/galleries: unique slug, `(status, published_at)`, author/user FK.
- product_categories: unique slug, parent_id bila hierarchy digunakan.
- product_category_product: unique `(product_id, category_id)`.
- article_tag: unique `(article_id, tag_id)`.
- media: disk/path unique composite atau unique stored_name; mime_type, size_bytes.
- rfqs: unique rfq_number, status, assigned_user_id, requested_at.
- rfq_items: rfq_id, product_id, target_date.
- rfq_attachments: rfq_id, uploaded_by.
- rfq_activities: `(rfq_id, created_at)`, activity_type, user_id.
- activity_logs: `(subject_type, subject_id)`, causer_id, created_at.
- redirects: old_url unique atau `(method, old_url)` jika HTTP method dikelola.

## 8. RFQ number implementation

Format: `RFQ-YYYY-{id padded 6 digit}`.

Strategi global sequence:
1. RFQ menggunakan satu AUTO_INCREMENT global MariaDB. ID tidak reset setiap tahun.
2. Tahun pada nomor dihitung dari tanggal server saat RFQ dibuat.
3. Contoh: ID 154 pada tahun 2026 menjadi `RFQ-2026-000154`; ID 156 pada tahun 2027 menjadi `RFQ-2027-000156`.
4. Insert RFQ dan rfq_items dilakukan dalam satu database transaction.
5. MariaDB mengalokasikan ID secara atomik; nomor dihitung dari ID dan tahun, kemudian disimpan pada kolom rfq_number.
6. Kolom rfq_number memiliki UNIQUE constraint database.
7. Tidak menggunakan MAX(id)+1, pencarian gap, tabel counter tahunan, atau reset sequence tahunan.
8. Celah ID akibat transaksi gagal adalah valid.
9. Jika collision unik terjadi, transaction harus rollback dan tidak boleh menghasilkan RFQ parsial.
10. Concurrent submission tidak boleh dihitung sebagai pengecekan aplikasi; database unique constraint adalah backstop wajib.

Urutan global terus bertambah lintas tahun. Format tahun dapat berubah jika tahun server berubah, tetapi angka ID tetap berasal dari urutan global.

## 9. Checkout sebelum migration

- Database target dipastikan `intansejati_dev` melalui koneksi aplikasi.
- Tidak memakai MYSQL_FINAPP.
- Tidak menjalankan migration sekarang.
- Migration dilakukan hanya setelah approval sequence migration.
- Setelah migration pertama, verifikasi semua FK/unique dengan MariaDB dan rollback staging.

## 10. Test database

- Foreign key references valid pada MariaDB.
- MIGRATE/ROLLBACK migration tanpa orphan atau missing table.
- Unique slug each scope.
- unique composite SEO dan pivots.
- Soft delete tidak mengganggu slug/restore.
- RFQ concurrently submit menghasilkan nomor unik dan tanpa orphan item.
- Failed RFQ transaction tidak meninggalkan rfq/items/activity partial.
- Quantity <= 0 ditolak.
- Product delete membuat rfq_items.product_id null tetapi snapshot tetap utuh.
- RFQ delete retention: no premature cascade.
- User delete tidak menghapus rfq activity/assignment history.
- Media assigned tidak dapat dihapus permanen saat masih referenced.
