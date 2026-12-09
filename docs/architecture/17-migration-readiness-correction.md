# 17. Migration Readiness Correction

## 1. Tujuan
Dokumen ini mengoreksi laporan Phase 4.1.4 dan menyatukan hasil audit dengan keputusan arsitektur terbaru. Dokumen ini tidak menghasilkan migration, model, service, atau perubahan database.

## 2. Koreksi temuan Phase 4.1.4

### Koreksi 2.1 — RFQ numbering
Kesimpulan Phase 4.1.4 yang menyebut urutan tahunan/harian terbuka diklasifikasikan sebagai kesalahan klasifikasi.

Keputusan final:
- Format `RFQ-YYYY-{id padded 6 digit}`.
- AUTO_INCREMENT global MariaDB.
- Tidak reset tahunan.
- Tidak menggunakan MAX(id)+1.
- Tidak membutuhkan tabel counter.
- Gap ID akibat transaksi gagal diperbolehkan.

Dokumen pendukung: 08-rfq-workflow.md, 11-architecture-decisions.md, 13-database-baseline.md, 15-database-implementation-plan.md, dan 16-model-and-seeder-plan.md.

### Koreksi 2.2 — Permission Sales
Kesimpulan yang menyatakan Sales status, internal notes, attachment, atau export masih open diklasifikasikan sebagai kesalahan laporan audit.

Keputusan final:
- Sales: rfqs.view, rfqs.update_status, rfqs.view_internal pada RFQ assigned.
- Sales tidak diberikan rfqs.view_all.
- Sales tidak diberikan rfqs.assign.
- Sales tidak diberikan rfqs.download_attachment.
- Sales tidak diberikan rfqs.export.

Sales Manager diberikan seluruh rfqs.view, rfqs.view_all, rfqs.assign, rfqs.update_status, rfqs.view_internal, rfqs.download_attachment, dan rfqs.export.

## 3. Konflik dokumen aktif

### Konflik 3.1 — rfq_items.rfq_id
Status: konflik dokumentasi aktif.

Aktif pada keputusan final:
- ON DELETE RESTRICT.
- Purge service menghapus rfq_items secara eksplisit setelah retention dan approval.

Referensi lama yang bertentangan:
- docs/architecture/08-rfq-workflow.md baris awal tabel rfq_items menyatakan `delete cascade karena tidak bermakna tanpa RFQ`.

Rekomendasi koreksi: hapus frasa cascade pada bagian field table dan pertahankan RESTRICT sebagai satu-satunya kebijakan.

### Konflik 3.2 — rfq_attachments.rfq_id
Tidak ditemukan referensi CASCADE aktif setelah koreksi. Semua referensi yang relevan menyatakan RESTRICT.

Lokasi aktif:
- docs/architecture/06-erd.md
- docs/architecture/08-rfq-workflow.md
- docs/architecture/10-security-and-non-functional.md
- docs/architecture/13-database-baseline.md
- docs/architecture/15-database-implementation-plan.md

### Konflik 3.3 — rfq_activities.rfq_id
Tidak ditemukan referensi CASCADE aktif.

Keputusan aktif:
- ON DELETE RESTRICT.
- Activity tidak boleh cascade otomatis.
- Activity dipertahankan sesuai retention dan purge policy.

### Konflik 3.4 — Sequence numbering
Tidak ada keputusan aktif yang tersisa untuk urutan harian atau reset tahunan.

Referensi urutan harian pada dokumen 12 dan 14 hanya boleh dianggap superseded.

### Konflik 3.5 — Sales attachment/export
Tidak ada OPEN QUESTION aktif pada permission Sales untuk download attachment atau export.

Keputusan aktif:
- Sales tidak diberikan rfqs.download_attachment.
- Sales tidak diberikan rfqs.export.

## 4. Keputusan final terkunci

### Database
- Semua primary/foreign key relasional menggunakan BIGINT UNSIGNED.
- 32 tabel tetap menjadi baseline.
- Tidak ada tabel sequence counter.
- Tidak ada page_revisions pada MVP.
- Tidak ada polymorphic media.
- SEO menggunakan polymorphic relation tanpa FK physical.
- Spesifikasi produk menggunakan tabel sederhana.

### RFQ foreign key
- rfq_items.rfq_id: RESTRICT.
- rfq_attachments.rfq_id: RESTRICT.
- rfq_activities.rfq_id: RESTRICT.
- rfq_items.product_id: SET NULL.
- rfqs.assigned_user_id: SET NULL.
- rfq_attachments.uploaded_by: SET NULL.
- rfq_activities.user_id: SET NULL.

### RFQ numbering
- RFQ-YYYY-{id padded 6 digit}.
- Global AUTO_INCREMENT lintas tahun.
- Tidak reset tahunan.
- Tidak MAX(id)+1.
- No counter table.

### RBAC
- Tujuh role final.
- Sales hanya assigned scope untuk view/status/internal.
- Sales tidak memiliki view_all, assign, attachment download, atau export.
- Sales Manager memiliki seluruh permission RFQ final.

### Retensi dan purge
- RFQ tidak dipurge melalui CRUD biasa.
- Purge controlled service.
- File storage dan database tidak atomik.
- File gagal dipertahankan untuk retry/reconciliation.
- Retention numerik belum ditetapkan.

### Slug
- Soft-deleted slug tetap reserved.
- Restore memeriksa konflik.
- Restore ditolak atau diubah melalui proses slug sah.
- Unique slug tidak boleh diubah menjadi partial/nonunique.

## 5. Migration creation order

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

Dependensi khusus:
- role_user dan permission_role setelah users, roles, permissions.
- menu_items dapat memiliki self-reference parent_id dalam migration yang sama.
- product_category_product setelah products dan product_categories.
- product_images/media setelah products dan media.
- manufacturing_item_media setelah manufacturing_items dan media.
- article_tag setelah articles dan article_tags.
- gallery_items setelah galleries dan media.
- rfq_items/attachments/activities setelah rfqs dan users/products bila diperlukan.
- seo_metadata tidak memiliki FK fisik target.
- activity_logs tidak memiliki FK palsu ke subject.

## 6. Migration rollback order

1. activity_logs
2. settings
3. redirects
4. seo_metadata
5. contact_messages
6. rfq_activities
7. rfq_attachments
8. rfq_items
9. rfqs
10. gallery_items
11. galleries
12. article_tag
13. articles
14. article_tags
15. article_categories
16. manufacturing_item_media
17. manufacturing_items
18. manufacturing_sections
19. product_specifications
20. product_images
21. media
22. product_category_product
23. products
24. product_categories
25. menu_items
26. menus
27. pages
28. permission_role
29. role_user
30. permissions
31. roles
32. users

## 7. INCOMPLETE SCHEMA

Belum lengkap secara migration-ready:
- Kolom lengkap users, roles, permissions.
- Kolom lengkap pages, menus, menu_items.
- Kolom lengkap product categories/products/specifications/images.
- Kolom lengkap manufacturing sections/items/media.
- Kolom lengkap article categories/tags/articles.
- Kolom lengkap galleries/gallery_items/media.
- Kolom lengkap rfqs/rfq_items/rfq_attachments/rfq_activities.
- Kolom lengkap contact_messages.
- Kolom lengkap seo_metadata dan redirects.
- Kolom lengkap settings dan activity_logs.
- Default value semua status dan timestamps.
- Soft delete pada tabel mana yang benar-benar digunakan.
- Nama index dan constraint MariaDB yang final.

## 8. OPEN BUSINESS DECISIONS

- Masa retensi RFQ.
- Masa retensi rfq_attachments.
- Masa retensi rfq_activities.
- Ukuran/mime attachment.
- Mekanisme notif email/WhatsApp RFQ.
- Banyak kategori produk atau satu kategori utama.
- Banyak kategori artikel atau satu kategori.
- Page revisions dalam MVP.
- SLA/periode quotation dan status tambahan.
- Kebijakan slug restore/replacement yang disetujui.
- Retention purge schedule dan backup policy.

## 9. TECHNICAL DESIGN REQUIRED

- Migration names, column lengths, defaults, and constraints.
- CHECK quantity > 0.
- Index naming under MariaDB 10.11 length limits.
- Slug unique strategy yang mempertahankan soft-deleted reserved.
- RFQ numbering transaction/concurrency test.
- Private attachment storage/retry/reconciliation.
- Purge service pseudoflow.
- Activity append-only implementation.
- Data scope query policy untuk Sales.
- Morph map stable SEO implementation.

## 10. Kesimpulan

**Status: READY FOR SCHEMA SPECIFICATION**

Kondisi ini berarti arsitektur cukup konsisten untuk mulai menyusun schema specification dan daftar kolom migration secara terperinci.

Belum READY FOR MIGRATION IMPLEMENTATION karena:
- detail kolom belum lengkap;
- retention numerik belum ditentukan;
- beberapa soft delete decisions belum final;
- attachment lifecycle belum disetujui;
- permission granular Administrator belum final;
- slug restore technical implementation belum final.
