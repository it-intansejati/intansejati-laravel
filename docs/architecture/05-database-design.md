# 5. Database Design

## Prinsip
- Modular monolith dengan tabel domain yang terpisah.
- Semua primary key menggunakan `BIGINT UNSIGNED`.
- Soft delete hanya untuk entitas yang memiliki histori bisnis atau hubungan; hindari soft delete universal.
- Semua tabel konten memiliki status publikasi dan timestamp bila relevan.
- Slug unik dalam scope jenis konten dan menggunakan unique index.
- Foreign key digunakan pada relasi historis utama dan memiliki perilaku delete/update yang eksplisit.
- MariaDB 10.11 dan collations utf8mb4 didukung sebagai baseline.
- JSON digunakan terbatas pada data aktivitas atau snapshot yang memang perlu disimpan sebagai histori, bukan sebagai struktur spesifikasi utama.

## Kebijakan slug soft delete
- Slug pada record yang di-soft-delete tetap dianggap terpakai dan tidak boleh dibebaskan untuk slug baru.
- Restore wajib memeriksa konflik dengan slug aktif atau reserved.
- Jika konflik, restore ditolak dengan pesan jelas atau diproses melalui penggantian slug yang sah.
- Jangan mengubah unique slug menjadi permit duplikat aktif tanpa analisis dan persetujuan arsitektur.

## Kebijakan purge RFQ
- Tidak ada penghapusan permanen RFQ melalui CRUD biasa.
- Purge hanya melalui service khusus setelah retention disetujui.
- Purge harus menangani rfq_items, rfq_attachments, rfq_activities, dan private storage secara eksplisit.
- rfq_activities dipertahankan sesuai kebijakan retensi dan tidak boleh cascade tanpa pertimbangan audit.

## Kelompok tabel rekomendasi

### Authentication dan authorization
- `users`
- `roles`
- `permissions`
- `role_user`
- `permission_role`

Satu user dapat memiliki banyak role. Permission efektif merupakan gabungan permission dari seluruh role. Bypass hanya diberikan kepada Super Admin melalui policy yang terdokumentasi dan diuji.

### CMS
- `pages`
- `menus`
- `menu_items`

`page_revisions` tidak termasuk tabel MVP awal. Itu dapat ditambahkan setelah kebutuhan draft, review, dan pemulihan versi dikonfirmasi. Manfaatnya adalah histori isi dan pembanding versi, tetapi biaya penyimpanan, approval, dan pemeliharaan meningkat. Untuk MVP, gunakan satu row page, draft/published status, `updated_by`, `updated_at`, dan `activity_logs`; perubahan final dapat direview melalui staging.

### Produk
- `product_categories`
- `products`
- `product_category_product`
- `product_images`
- `product_specifications`

Relasi kategori direkomendasikan many-to-many karena satu produk dapat muncul dalam lebih dari satu kategori. Jika kebutuhan praktis membuktikan kategori tunggal, kategori dapat dibuat sebagai foreign key pada `products` dan pivot dihapus.

### Manufacturing
- `manufacturing_sections`
- `manufacturing_items`
- `manufacturing_item_media`

### Artikel
- `articles`
- `article_categories`
- `article_tags`
- `article_tag`

Rekomendasi MVP: satu kategori artikel per artikel melalui `articles.article_category_id`. Ini mempermudah navigasi dan cukup untuk situs corporate. Tag bersifat many-to-many melalui `article_tag`.

### Gallery dan media
- `galleries`
- `gallery_items`
- `media`

Tidak ada tabel polymorphic `mediaable` pada MVP. Hubungan media dibuat eksplisit melalui `product_images`, `gallery_items`, dan `manufacturing_item_media`.

### RFQ
- `rfqs`
- `rfq_items`
- `rfq_attachments`
- `rfq_activities`

### Contact dan operasi
- `contact_messages`
- `seo_metadata`
- `redirects`
- `settings`
- `activity_logs`

## Estimasi tabel MVP
Dengan `page_revisions` ditunda, rancangan MVP direkomendasikan berisi **32 tabel**. Jumlah dapat berkurang jika manufacturing dipadukan dengan pages atau bertambah untuk revision dan model domain tambahan.

## Daftar baseline 32 tabel MVP

1. `users`
2. `roles`
3. `permissions`
4. `role_user`
5. `permission_role`
6. `pages`
7. `menus`
8. `menu_items`
9. `product_categories`
10. `products`
11. `product_category_product`
12. `product_images`
13. `product_specifications`
14. `manufacturing_sections`
15. `manufacturing_items`
16. `manufacturing_item_media`
17. `articles`
18. `article_categories`
19. `article_tags`
20. `article_tag`
21. `galleries`
22. `gallery_items`
23. `media`
24. `rfqs`
25. `rfq_items`
26. `rfq_attachments`
27. `rfq_activities`
28. `contact_messages`
29. `seo_metadata`
30. `redirects`
31. `settings`
32. `activity_logs`

Daftar ini adalah baseline MVP final untuk desain; tidak ada tabel tambahan kecuali kebutuhan terkonfirmasi mengubah approval gate.

## Aktivitas log dan histori RFQ
- `activity_logs` mencatat perubahan CMS/admin lintas domain, termasuk publish, update konfigurasi, perubahan role, dan aktivitas penting lainnya.
- `rfq_activities` mencatat seluruh lifecycle dan operasi RFQ. Masing-masing tabel memiliki scope, format, permission, dan retention tersendiri.
- Hindari menulis satu event RFQ ke kedua tabel kecuali audit umum perusahaan benar-benar memerlukan duplicate event. Untuk MVP, RFQ lifecycle hanya berada di `rfq_activities`; perubahan data RFQ yang juga memengaruhi audit umum dapat disinkronkan sebagai ringkasan terpisah melalui service layer.

## SEO polymorphic final
- Gunakan Laravel morph map agar `seoable_type` menyimpan alias stabil dan bukan fully qualified class name yang rentan berubah.
- Target SEO dibatasi hanya `pages`, `products`, `articles`, dan `galleries` pada MVP.
- Composite unique `(seoable_type, seoable_id)` wajib.
- MariaDB tidak menyediakan foreign key polymorphic; model target divalidasi melalui application/service layer sebelum menyimpan atau menghapus metadata.
- SEO metadata mengikuti kebijakan soft delete konten: metadata dapat dipertahankan pada revision atau retensi konten, tetapi harus dihapus saat penghapusan permanen disetujui.
- Penghapusan permanen konten harus menghapus atau menonaktifkan metadata melalui service yang sama; orphan SEO tidak boleh dibiarkan.

## RFQ snapshot final
- `rfq_items.product_id`: nullable, FK ke products, `ON DELETE SET NULL`.
- `rfq_items.product_name`: wajib sebagai snapshot.
- `rfq_items.product_sku`: nullable sebagai snapshot.
- `rfq_items.quantity`: `DECIMAL(18,3)` dan harus lebih besar dari nol pada application validation serta check constraint bila dukungan MariaDB/operasional mengizinkan.
- `rfq_items.unit`: nullable.
- `rfq_items.specifications_snapshot`: JSON nullable.
- Snapshot tetap utuh apabila katalog berubah atau produk dihapus.

## Pola umum kolom
Setiap tabel utama:
- `id BIGINT UNSIGNED PRIMARY KEY`
- `created_at TIMESTAMP NULL`
- `updated_at TIMESTAMP NULL`
- status bila relevan
- `created_by` dan `updated_by` bila memerlukan audit
- `deleted_at TIMESTAMP NULL` hanya bila soft delete disetujui

## Slug dan unique index
- `pages.slug`: UNIQUE.
- `products.slug`: UNIQUE.
- `product_categories.slug`: UNIQUE.
- `articles.slug`: UNIQUE.
- `article_categories.slug`: UNIQUE.
- `article_tags.slug`: UNIQUE.
- `galleries.slug`: UNIQUE.
- `redirects.old_url`: UNIQUE atau composite dengan metode HTTP bila later diperlukan.

## Aturan delete dan foreign key
- `ON DELETE CASCADE` untuk child data yang tidak memiliki arti independen, seperti role pivots, menu items, gallery items, dan specification yang sepenuhnya milik parent.
- `ON DELETE RESTRICT` untuk relasi bisnis historis, seperti user pembuat atau PIC yang masih memiliki RFQ.
- `ON DELETE SET NULL` untuk assignment atau referensi optional; contohnya `rfqs.assigned_user_id` dan `rfqs.updated_by` bila pengguna dihapus.
- Attachment dan RFQ tidak boleh dihapus begitu saja oleh cascade bila histori hukum/bisnis atau attachment masih dibutuhkan.
- Product snapshot pada RFQ item tetap menyimpan nama dan SKU meskipun produk asal dihapus.

## Relasi media eksplisit
- `product_images`: `product_id`, `media_id`, caption, alt text override, sort_order, is_featured.
- `gallery_items`: `gallery_id`, `media_id`, caption, sort_order.
- `manufacturing_item_media`: `manufacturing_item_id`, `media_id`, caption, sort_order.

Setiap foreign key media memakai `ON DELETE RESTRICT` atau mekanisme hapus yang menolak penghapusan media yang masih digunakan. Media orphan baru boleh dihapus melalui proses maintenance yang memperhitungkan seluruh pivot.

## Tabel utama RFQ
`rfqs` minimal mencakup:
- BIGINT UNSIGNED id
- rfq_number VARCHAR UNIQUE
- company_name, contact_name, email, phone, country
- quantity ringkasan bila tidak disimpan per item? Direkomendasikan detail item menjadi sumber quantity
- message TEXT
- status ENUM atau VARCHAR dengan validasi application
- assigned_user_id BIGINT UNSIGNED NULL FK
- internal_notes TEXT NULL sebagai ringkasan singkat, permission protected
- source_url, ip_hash, timestamps

RFQ item menyimpan snapshot: product_id nullable, product_name snapshot, product_sku snapshot nullable, quantity, unit, specifications_snapshot JSON, target_date, timestamps.

RFQ activities menyimpan: rfq_id, user_id nullable, activity_type, old_value nullable, new_value nullable, note nullable, created_at.

## Page revisions
Status rekomendasi: ditunda untuk MVP. Implementasikan revisi nanti jika perusahaan membutuhkan workflow approval/pemulihan versi. Jika disetujui, tambahkan `page_revisions` dengan page_id, user_id, title, slug, body, status, created_at dan index `(page_id, created_at)`.

## Contact/RFQ privacy
RFQ, attachment, dan contact message bukan konten publik. Mereka dibatasi permission dan sebaiknya tidak tersedia dalam public disk atau public URL.
