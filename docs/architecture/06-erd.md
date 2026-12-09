# 6. Entity Relationship Diagram

## ERD konseptual MVP

```mermaid
erDiagram
    USERS ||--o{ ROLE_USER : has
    ROLES ||--o{ ROLE_USER : assigned
    ROLES ||--o{ PERMISSION_ROLE : grants
    PERMISSIONS ||--o{ PERMISSION_ROLE : included

    USERS ||--o{ ARTICLES : authors
    USERS o|--o{ RFQS : assigned
    USERS o|--o{ RFQ_ACTIVITIES : performs
    USERS o|--o{ ACTIVITY_LOGS : performs

    USERS o|--o{ PAGES : creates
    USERS o|--o{ PRODUCTS : manages
    USERS o|--o{ GALLERIES : manages

    MENUS ||--o{ MENU_ITEMS : contains
    MENU_ITEMS o|--o{ MENU_ITEMS : parent

    PRODUCT_CATEGORIES ||--o{ PRODUCT_CATEGORY_PRODUCT : groups
    PRODUCTS ||--o{ PRODUCT_CATEGORY_PRODUCT : belongs
    PRODUCTS ||--o{ PRODUCT_IMAGES : has
    MEDIA ||--o{ PRODUCT_IMAGES : referenced_by
    PRODUCTS ||--o{ PRODUCT_SPECIFICATIONS : defines

    MANUFACTURING_SECTIONS ||--o{ MANUFACTURING_ITEMS : contains
    MANUFACTURING_ITEMS ||--o{ MANUFACTURING_ITEM_MEDIA : has
    MEDIA ||--o{ MANUFACTURING_ITEM_MEDIA : referenced_by

    ARTICLE_CATEGORIES ||--o{ ARTICLES : categorizes
    ARTICLE_TAGS }o--o{ ARTICLE_TAG : labels
    ARTICLES }o--o{ ARTICLE_TAG : tagged

    GALLERIES ||--o{ GALLERY_ITEMS : contains
    MEDIA ||--o{ GALLERY_ITEMS : referenced_by

    RFQS ||--o{ RFQ_ITEMS : contains
    PRODUCTS o|--o{ RFQ_ITEMS : requested_as_snapshot
    RFQS ||--o{ RFQ_ATTACHMENTS : includes
    RFQS ||--o{ RFQ_ACTIVITIES : records

    PAGES ||--o| SEO_METADATA : conceptual_seoable
    PRODUCTS ||--o| SEO_METADATA : conceptual_seoable
    ARTICLES ||--o| SEO_METADATA : conceptual_seoable
    GALLERIES ||--o| SEO_METADATA : conceptual_seoable
```

Catatan: ERD ini konseptual dan belum merupakan migration.

## SEO polymorphic
`seo_metadata.seoable_type` dan `seo_metadata.seoable_id` membentuk relasi konseptual ke `pages`, `products`, `articles`, atau `galleries`. Polymorphic foreign key tidak direpresentasikan sebagai foreign key tunggal dalam Mermaid atau MariaDB.

Composite unique `(seoable_type, seoable_id)` wajib. Validasi tipe kelas dan eksistensi target dilakukan pada application/service layer.

## Keputusan kategori artikel
MVP menggunakan satu kategori artikel melalui `articles.article_category_id`, dengan foreign key ke `article_categories`. Alasan: navigasi corporate sederhana, query lebih mudah, dan bisnis belum mengonfirmasi kebutuhan many-to-many. Tag tetap many-to-many melalui tabel pivot `article_tag`.

## RFQ dan snapshot
- `rfqs.assigned_user_id` berelasi ke `users.id` dan nullable.
- `rfq_activities.user_id` nullable untuk sistem atau pengguna anonim dan berelasi ke user hanya bila aktor login.
- `rfq_items.product_id` nullable. Nama dan SKU produk disimpan snapshot agar histori tetap stabil meskipun produk berubah atau dihapus.
- `rfq_items.specifications_snapshot` JSON menyimpan nilai permintaan pada saat RFQ dibuat.
- Attachment private tidak direlasikan sebagai public media.

## Media eksplisit
Tidak ada tabel polymorphic `mediaable`. Media berelasi secara eksplisit melalui:
- `product_images`
- `gallery_items`
- `manufacturing_item_media`

Setiap relasi memiliki foreign key sendiri dan dapat ditolak penghapusannya bila media masih digunakan.

## Activity log
`activity_logs` adalah audit umum dan tidak memiliki foreign key palsu ke seluruh tabel domain. Ia dapat menyimpan `subject_type`, `subject_id`, dan `causer_id`; `subject_id` tidak memiliki foreign key polymorphic tunggal.

## Relasi penting tambahan
- Menu items dapat memiliki parent menu item melalui `parent_id` nullable.
- Page revisions ditunda untuk MVP; jika nanti ditambahkan, relation ke `pages` dan `users` menjadi eksplisit.
- RFQ attachment tidak boleh memiliki relasi ke public media.

## Baseline 32 tabel dan foreign key RFQ

Foreign key tambahan yang wajib tercermin pada desain implementasi:

- `rfq_attachments.uploaded_by -> users.id ON DELETE SET NULL`
- `rfq_activities.user_id -> users.id ON DELETE SET NULL`
- `rfq_items.product_id -> products.id ON DELETE SET NULL`
- `rfq_items.rfq_id -> rfqs.id ON DELETE RESTRICT`; purge service wajib menghapus items secara eksplisit setelah retention disetujui.
- `rfqs.assigned_user_id -> users.id ON DELETE SET NULL`

RFQ dan attachment tidak boleh dihapus otomatis tanpa kebijakan retention. `rfq_activities` tidak dapat diedit/dihapus oleh admin biasa dan hanya boleh purge melalui policy berwenang.
