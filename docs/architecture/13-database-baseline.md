# 13. Database Baseline MVP

## Status
Baseline database final untuk approval architecture sebelum implementasi Laravel/MariaDB. Dokumen ini bukan migration dan tidak mengubah database.

## Daftar 32 tabel

### Authentication dan authorization
1. users
2. roles
3. permissions
4. role_user
5. permission_role

### CMS
6. pages
7. menus
8. menu_items

### Produk
9. product_categories
10. products
11. product_category_product
12. product_images
13. product_specifications

### Manufacturing
14. manufacturing_sections
15. manufacturing_items
16. manufacturing_item_media

### Berita
17. articles
18. article_categories
19. article_tags
20. article_tag

### Gallery dan media
21. galleries
22. gallery_items
23. media

### RFQ
24. rfqs
25. rfq_items
26. rfq_attachments
27. rfq_activities

### Operasi dan metadata
28. contact_messages
29. seo_metadata
30. redirects
31. settings
32. activity_logs

Tidak ada tabel `page_revisions`, polymorphic media, atau RFQ sequence pada MVP.

## Keputusan final

### Primary key dan tipe
- Semua primary key dan foreign key relasional menggunakan `BIGINT UNSIGNED`.
- Slug unik diberi unique index sesuai scope.
- Timestamp menggunakan tipe MariaDB 10.11 yang konsisten.
- UTF-8 menggunakan utf8mb4 dan collation yang konsisten.

### SEO polymorphic
- `seo_metadata.seoable_type VARCHAR(191)`.
- `seo_metadata.seoable_id BIGINT UNSIGNED`.
- Unique composite `(seoable_type, seoable_id)`.
- Laravel morph map wajib agar tipe kelas stabil.
- Target MVP dibatasi: pages, products, articles, galleries.
- Tidak ada foreign key polymorphic MariaDB.
- Penghapusan permanen konten harus membersihkan metadata terkait melalui application/service layer.

### Spesifikasi produk
- `product_specifications` sederhana dengan product_id, label, value, unit nullable, dan sort_order.
- Tidak ada atribut reusable atau filter lintas produk pada MVP.

### Media
- Media eksplisit melalui `product_images`, `gallery_items`, dan `manufacturing_item_media`.
- Tidak menggunakan polymorphic mediaable.
- Penghapusan media menolak penghapusan atau mengelola orphan melalui maintenance terkontrol.

### Article category
- MVP menggunakan satu kategori artikel melalui foreign key `articles.article_category_id`.
- Tag menggunakan `article_tag` many-to-many.

### Page revisions
- Tidak disertakan pada MVP.
- Jika approval menetapkan workflow editorial atau review history, tambahkan tabel baru dan update baseline jumlah.

## Relasi dan penghapusan

### Umum
- Pivot dan child tidak independen menggunakan cascade.
- Foreign key historis menggunakan restrict atau set null sesuai arti data.
- `rfq_items` menyimpan snapshot agar histori tetap benar jika katalog berubah.

### RFQ
- `rfqs.assigned_user_id -> users.id ON DELETE SET NULL`.
- `rfq_items.rfq_id -> rfqs.id ON DELETE RESTRICT`; purge service menghapus items secara eksplisit setelah retention disetujui.
- `rfq_items.product_id -> products.id ON DELETE SET NULL`.
- `rfq_attachments.uploaded_by -> users.id ON DELETE SET NULL`.
- `rfq_activities.user_id -> users.id ON DELETE SET NULL`.
- Penghapusan RFQ atau attachment tidak boleh otomatis tanpa kebijakan retensi dan audit.

## Foreign key RFQ attachment dan activity
- `rfq_attachments.rfq_id -> rfqs.id ON DELETE RESTRICT`.
- RFQ tidak dapat dihapus permanen selama attachment record masih ada.
- `rfq_activities.rfq_id -> rfqs.id ON DELETE RESTRICT` selama activity masih wajib disimpan.
- Penghapusan attachment dan activity hanya melalui purge service setelah retention dan proses file selesai.

## RFQ snapshot
- `product_id`: nullable.
- `product_name`: wajib sebagai snapshot.
- `product_sku`: nullable sebagai snapshot.
- `quantity`: DECIMAL(18,3), harus lebih besar dari nol.
- `unit`: nullable.
- `specifications_snapshot`: JSON nullable.
- Snapshot tetap utuh saat produk katalog berubah atau dihapus.

## Kebijakan purge dan retention RFQ
- RFQ tidak dapat dihapus permanen melalui CRUD biasa.
- Penghapusan permanen hanya melalui service purge khusus setelah retention disetujui.
- Purge harus menangani rfq_items, rfq_attachments, rfq_activities, dan private attachment storage secara eksplisit.
- rfq_activities dipertahankan sesuai retensi yang disetujui.
- Jangan mengubah rfq_items.rfq_id atau rfq_activities.rfq_id menjadi cascade otomatis tanpa approval arsitektur.

## Kebijakan soft delete dan slug
- Slug pada record soft deleted tetap dianggap terpakai.
- Restore wajib memeriksa konflik slug dengan record aktif atau reserved.
- Restore ditolak dengan pesan jelas atau dapat dilanjutkan melalui proses penggantian slug yang sah.
- UNIQUE slug tetap dipertahankan tanpa duplikasi aktif/deleted, sampai keputusan MariaDB/arsitektur lain disetujui.

## RFQ numbering final
- Format: RFQ-YYYY-{id padded 6 digit}.
- AUTO_INCREMENT global terus bertambah lintas tahun.
- Tidak ada reset tahunan atau tabel sequence.
- Contoh lintas tahun: ID 154/2026 RFQ-2026-000154; ID 156/2027 RFQ-2027-000156.
- Celah akibat transaction failure diperbolehkan dan tidak ditutup.

## Activity log
- `activity_logs`: audit CMS/admin umum, seperti publish, settings, role, dan perubahan domain.
- `rfq_activities`: lifecycle dan operasi RFQ, seperti created, status change, assignment, attachment, export, dan internal note penting.
- Hindari duplikasi event RFQ pada kedua tabel kecuali ringkasan audit khusus diperlukan.
- `rfq_activities` bersifat append-only untuk admin biasa dan tidak dapat diedit/dihapus.
- Retensi RFQ activities dan attachments harus ditentukan secara eksplisit.

## RFQ lifecycle
Status final: New, Reviewed, In Progress, Quoted, Closed, Rejected, Cancelled.

Rejected dan Cancelled adalah jalur alternatif.

Transisi direkomendasikan:
- New -> Reviewed, Rejected, atau Cancelled.
- Reviewed -> In Progress, Rejected, atau Cancelled.
- In Progress -> Quoted, Rejected, atau Cancelled.
- Quoted -> Closed, Rejected, atau Cancelled.
- Closed, Rejected, dan Cancelled menjadi terminal untuk lifecycle normal.

Setiap perubahan status, assignment, atau aktivitas penting membuat `rfq_activities`.

## Assignment PIC
- Satu RFQ memiliki satu PIC utama.
- `assigned_user_id` nullable.
- RFQ tanpa PIC hanya dapat dilihat Administrator atau role dengan `rfqs.view_all`.
- Sales biasa hanya melihat RFQ assigned, sedangkan Sales Manager memiliki rfqs.view_all dan rfqs.assign.
- Administrator dapat melihat seluruh RFQ termasuk RFQ tanpa PIC menurut kewenangan administrator.
- Penggantian PIC harus mencatat actor lama/baru pada activity.
- Menonaktifkan user tidak menghapus histori atau melepas assignment otomatis.
- RFQ tetap tidak terlihat Sales biasa sampai PIC baru ditetapkan atau permission view_all diberikan.

## RBAC
- Permission dan data scope merupakan dua lapisan authorization.
- Permission Wajib: rfqs.view, rfqs.view_all, rfqs.assign, rfqs.update_status, rfqs.view_internal, rfqs.download_attachment, rfqs.export.
- Administrator tidak otomatis mendapat seluruh permission.
- Super Admin bypass hanya authorization; authentication, CSRF, validation, rate limiting, file validation, dan business rules tetap berlaku.
- Download attachment memerlukan permission dan data scope.

## ERD reference
ERD konseptual tersedia pada `06-erd.md`.

## Batas MVP
- Tidak ada revisi halaman.
- Tidak ada polymorphic media.
- Tidak ada spesifikasi atribut reusable.
- Tidak ada tabel counter RFQ.
- Tidak ada tabel tambahan tanpa approval.

## Keputusan yang masih memerlukan persetujuan perusahaan
- Kebijakan soft delete dan purge permanen.
- Kategori produk banyak-kategori versus tunggal.
- Kategori artikel tunggal sebagai baseline final.
- Approval workflow dan kebutuhan page revisions.
- Jenis dan ukuran attachment yang disetujui.
