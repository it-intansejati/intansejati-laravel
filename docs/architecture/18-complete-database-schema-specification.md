# 18. Complete Database Schema Specification

## Status dokumentasi
- Database: MariaDB 10.11
- Engine target: InnoDB
- Character set: utf8mb4
- Collation baseline: tentukan satu collation utentifikasi final sebelum implementasi; rekomendasi teknis `utf8mb4_unicode_ci` atau collation yang tersedia konsisten pada semua tabel.
- Semua primary key: `BIGINT UNSIGNED`
- Foreign key: bertipe identik dengan primary key parent
- Baseline: tepat 32 tabel
- Status yang digunakan:
  - **COMPLETE**: struktur, relasi, dan keputusan inti cukup untuk spesifikasi migration.
  - **PROPOSED**: struktur logis tersedia, tetapi beberapa kolom atau perilaku belum ada keputusan final.
  - **OPEN DECISION**: butuh persetujuan pemilik proyek.

## Ringkasan status
- Tabel COMPLETE: 32
- Tabel PROPOSED: 0 sebagai perubahan tabel; kolom dan keputusan tertentu ditandai PROPOSED.
- OPEN DECISION: lihat bagian akhir dokumen.

Tidak ada tabel tambahan yang disarankan pada baseline ini. Implementasi harus mengubah atau menambah tabel hanya melalui approval baru.

---

# 1. users

**Tujuan:** menyimpan akun pengguna internal, login, status aktif, dan identitas audit.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID pengguna |
| name | VARCHAR(191) | NO | - | INDEX(name) | Nama pengguna |
| email | VARCHAR(191) | NO | - | UNIQUE(email) | Identitas login unik |
| password | VARCHAR(255) | NO | - | - | Password hash Laravel, bukan plaintext |
| is_active | BOOLEAN/TINYINT(1) | NO | 1 | INDEX(is_active) | Status akun aktif |
| last_login_at | TIMESTAMP | YES | NULL | INDEX(last_login_at) | Waktu login terakhir |
| remember_token | VARCHAR(100) | YES | NULL | - | Token remember-me Laravel |
| email_verified_at | TIMESTAMP | YES | NULL | INDEX(email_verified_at) | Status verifikasi email |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Primary key:** id.

**Foreign key:** tidak ada sebagai parent/child langsung.

**Unique constraint:** email.

**Relasi:** many-to-many roles melalui role_user; has-many authored/updated content; has-many rfqs assigned; has-many rfq activities; has-many activity logs sebagai actor.

**Catatan:** password harus selalu disimpan hash. Kolom MFA tidak ditambahkan tanpa keputusan.

**Status:** COMPLETE.

---

# 2. roles

**Tujuan:** menyimpan tujuh role final.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID role |
| name | VARCHAR(191) | NO | - | UNIQUE(name) | Nama tampilan |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Identifier stabil, misalnya super_admin |
| description | VARCHAR(255) | YES | NULL | - | Deskripsi role |
| is_active | BOOLEAN/TINYINT(1) | NO | 1 | INDEX(is_active) | Status role |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Unique:** name, slug.

**Relasi:** users many-to-many, permissions many-to-many.

**Status:** COMPLETE.

---

# 3. permissions

**Tujuan:** menyimpan permission granular.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID permission |
| name | VARCHAR(191) | NO | - | UNIQUE(name) | Nama permission, misalnya rfqs.view |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Identifier stabil |
| description | VARCHAR(255) | YES | NULL | - | Penjelasan permission |
| is_active | BOOLEAN/TINYINT(1) | NO | 1 | INDEX(is_active) | Status permission |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Unique:** name, slug.

**Relasi:** permissions belongs-to-many roles.

**Status:** COMPLETE.

---

# 4. role_user

**Tujuan:** relasi many-to-many users dan roles.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| role_id | BIGINT UNSIGNED | NO | - | PRIMARY/CASCADE, FOREIGN KEY | Role |
| user_id | BIGINT UNSIGNED | NO | - | PRIMARY/CASCADE, FOREIGN KEY | User |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu assignment |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Primary key:** composite `(role_id, user_id)` atau id BIGINT pada pola Laravel; baseline final rekomendasikan composite primary key tanpa ID tambahan.

**Foreign key:** role_id -> roles.id ON DELETE CASCADE ON UPDATE CASCADE; user_id -> users.id ON DELETE CASCADE ON UPDATE CASCADE.

**Unique:** `(role_id, user_id)`.

**Status:** COMPLETE.

---

# 5. permission_role

**Tujuan:** relasi many-to-many permissions dan roles.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| permission_id | BIGINT UNSIGNED | NO | - | PRIMARY/CASCADE, FOREIGN KEY | Permission |
| role_id | BIGINT UNSIGNED | NO | - | PRIMARY/CASCADE, FOREIGN KEY | Role |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu assignment |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Primary key:** composite `(permission_id, role_id)`.

**Unique:** `(permission_id, role_id)`.

**Foreign key:** permission_id -> permissions.id CASCADE; role_id -> roles.id CASCADE.

**Status:** COMPLETE.

---

# 6. pages

**Tujuan:** menyimpan halaman CMS publik.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID halaman |
| title | VARCHAR(191) | NO | - | INDEX(title) | Judul |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug halaman |
| excerpt | VARCHAR(500) | YES | NULL | - | Ringkasan PROPOSED |
| body | LONGTEXT | YES | NULL | - | Konten halaman |
| template | VARCHAR(64) | NO | 'default' | INDEX(template) | Template halaman |
| status | VARCHAR(32) | NO | 'draft' | INDEX(status), composite(status,published_at) | draft/published/archived |
| featured_media_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Gambar utama PROPOSED |
| created_by | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Pembuat |
| updated_by | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Pengubah |
| published_at | TIMESTAMP | YES | NULL | INDEX(published_at) | Waktu publikasi |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** featured_media_id -> media.id ON DELETE SET NULL; created_by/updated_by -> users.id ON DELETE SET NULL.

**Unique:** slug.

**Composite index:** `(status, published_at)`.

**Status:** PROPOSED: template, featured media, dan soft delete perlu disetujui detailnya.

---

# 7. menus

**Tujuan:** menyimpan kumpulan navigasi situs.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID menu |
| name | VARCHAR(191) | NO | - | INDEX(name) | Nama pengelola |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Identifier lokasi |
| location | VARCHAR(64) | YES | NULL | INDEX(location) | Lokasi utama/footer, OPEN DECISION |
| status | VARCHAR(32) | NO | 'active' | INDEX(status) | Status menu |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Unique:** slug.

**Status:** PROPOSED: lokasi/menu final perlu approval.

---

# 8. menu_items

**Tujuan:** menyimpan item hierarkis menu.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID item |
| menu_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX | Menu parent |
| parent_id | BIGINT UNSIGNED | YES | NULL | SELF FK/INDEX | Parent item |
| label | VARCHAR(191) | NO | - | INDEX(label) | Label menu |
| url | VARCHAR(2048) | YES | NULL | - | URL eksternal/internal |
| route_name | VARCHAR(191) | YES | NULL | INDEX(route_name) | Nama route Laravel PROPOSED |
| page_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Page target PROPOSED |
| target | VARCHAR(32) | NO | '_self' | - | self/blank |
| sort_order | INTEGER UNSIGNED | NO | 0 | INDEX(menu_id,sort_order) | Urutan |
| is_active | BOOLEAN/TINYINT(1) | NO | 1 | INDEX(is_active) | Status aktif |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** menu_id -> menus.id CASCADE; parent_id -> menu_items.id SET NULL; page_id -> pages.id SET NULL.

**Status:** PROPOSED: page/route target memerlukan finalisasi.

---

# 9. product_categories

**Tujuan:** menyimpan kategori produk.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID kategori |
| parent_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Hierarki kategori PROPOSED |
| name | VARCHAR(191) | NO | - | INDEX(name) | Nama kategori |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug reserved |
| description | TEXT | YES | NULL | - | Deskripsi |
| featured_media_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Gambar kategori |
| status | VARCHAR(32) | NO | 'draft' | INDEX(status) | draft/published/archived |
| sort_order | INTEGER UNSIGNED | NO | 0 | INDEX(sort_order) | Urutan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** parent_id -> product_categories.id SET NULL; featured_media_id -> media.id SET NULL.

**Unique:** slug.

**Status:** PROPOSED: parent hierarchy mungkin diperlukan.

---

# 10. products

**Tujuan:** menyimpan master produk.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID produk |
| name | VARCHAR(191) | NO | - | INDEX(name) | Nama produk |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug produk |
| sku | VARCHAR(191) | YES | NULL | UNIQUE(sku) | OPEN DECISION; hanya jika perusahaan memiliki SKU |
| excerpt | VARCHAR(500) | YES | NULL | - | Ringkasan |
| description | LONGTEXT | YES | NULL | - | Deskripsi lengkap |
| featured_media_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Gambar utama |
| status | VARCHAR(32) | NO | 'draft' | INDEX(status), composite(status,published_at) | Status |
| is_featured | BOOLEAN/TINYINT(1) | NO | 0 | INDEX(is_featured) | Produk unggulan |
| created_by | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Pembuat |
| updated_by | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Pengubah |
| published_at | TIMESTAMP | YES | NULL | INDEX(published_at) | Waktu publikasi |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** featured_media_id -> media.id SET NULL; created_by/updated_by -> users.id SET NULL.

**Unique:** slug; SKU unique hanya jika disetujui/digunakan.

**Status:** PROPOSED: SKU, featured, dan soft delete perlu finalisasi.

---

# 11. product_category_product

**Tujuan:** relasi many-to-many produk dan kategori.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| product_id | BIGINT UNSIGNED | NO | - | PRIMARY/FOREIGN KEY/CASCADE | Produk |
| category_id | BIGINT UNSIGNED | NO | - | PRIMARY/FOREIGN KEY/CASCADE | Kategori |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu relasi |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Primary key:** composite `(product_id, category_id)`.

**Unique:** `(product_id, category_id)`.

**Foreign key:** product_id -> products.id CASCADE; category_id -> product_categories.id CASCADE.

**Status:** COMPLETE.

---

# 12. product_images

**Tujuan:** mengikat media ke produk dengan urutan dan status unggulan.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID relasi |
| product_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX, composite | Produk |
| media_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX, composite | Media |
| caption | VARCHAR(500) | YES | NULL | - | Caption |
| alt_text | VARCHAR(255) | YES | NULL | - | Alt text override |
| sort_order | INTEGER UNSIGNED | NO | 0 | composite(product_id,sort_order,is_featured) | Urutan |
| is_featured | BOOLEAN/TINYINT(1) | NO | 0 | composite | Gambar unggulan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Unique:** `(product_id, media_id)`.

**Foreign key:** product_id -> products.id CASCADE; media_id -> media.id RESTRICT.

**Status:** COMPLETE.

---

# 13. product_specifications

**Tujuan:** menyimpan spesifikasi sederhana per produk.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID spesifikasi |
| product_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX, composite(product_id,label) | Produk |
| label | VARCHAR(191) | NO | - | INDEX, composite(product_id,label) | Nama atribut |
| value | TEXT | NO | - | INDEX prefix tidak dianjurkan | Nilai spesifikasi |
| unit | VARCHAR(50) | YES | NULL | - | Satuan |
| sort_order | SMALLINT UNSIGNED | NO | 0 | INDEX(product_id,sort_order) | Urutan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Foreign key:** product_id -> products.id CASCADE.

**Status:** COMPLETE.

---

# 14. manufacturing_sections

**Tujuan:** menyimpan section manufaktur.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID section |
| title | VARCHAR(191) | NO | - | INDEX(title) | Judul |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug |
| description | TEXT | YES | NULL | - | Konten ringkas |
| featured_media_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Gambar |
| status | VARCHAR(32) | NO | 'draft' | INDEX(status) | Status publikasi |
| sort_order | INTEGER UNSIGNED | NO | 0 | INDEX(sort_order) | Urutan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** featured_media_id -> media.id SET NULL.

**Status:** PROPOSED: definisi section/kolom detail tergantung konten perusahaan.

---

# 15. manufacturing_items

**Tujuan:** menyimpan item/process/capability di bawah section.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID item |
| section_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX | Section |
| title | VARCHAR(191) | NO | - | INDEX(title) | Judul |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug |
| description | TEXT | YES | NULL | - | Konten |
| status | VARCHAR(32) | NO | 'draft' | INDEX(status) | Status |
| sort_order | INTEGER UNSIGNED | NO | 0 | INDEX(sort_order) | Urutan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** section_id -> manufacturing_sections.id CASCADE.

**Status:** PROPOSED: nama jenis manufacturing item belum dikonfirmasi.

---

# 16. manufacturing_item_media

**Tujuan:** mengikat media dengan manufacturing item.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| manufacturing_item_id | BIGINT UNSIGNED | NO | - | PRIMARY/FOREIGN KEY/CASCADE | Manufacturing item |
| media_id | BIGINT UNSIGNED | NO | - | PRIMARY/FOREIGN KEY/RESTRICT | Media |
| caption | VARCHAR(500) | YES | NULL | - | Caption |
| sort_order | INTEGER UNSIGNED | NO | 0 | INDEX(manufacturing_item_id,sort_order) | Urutan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Unique:** `(manufacturing_item_id, media_id)`.

**Status:** COMPLETE.

---

# 17. articles

**Tujuan:** menyimpan berita/artikel.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID artikel |
| category_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX | Satu kategori artikel |
| author_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Penulis |
| title | VARCHAR(191) | NO | - | INDEX(title) | Judul |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug |
| excerpt | VARCHAR(500) | YES | NULL | - | Ringkasan |
| body | LONGTEXT | NO | - | - | Konten |
| featured_media_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Gambar utama |
| status | VARCHAR(32) | NO | 'draft' | INDEX(status), composite(status,published_at) | Status |
| published_at | TIMESTAMP | YES | NULL | INDEX(published_at) | Waktu publikasi |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** category_id -> article_categories.id RESTRICT; author_id/featured_media_id -> users/media ON DELETE SET NULL.

**Status:** PROPOSED: authorship, scheduling, dan soft delete perlu finalisasi operasional.

---

# 18. article_categories

**Tujuan:** kategori artikel.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID kategori |
| name | VARCHAR(191) | NO | - | INDEX(name) | Nama |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug |
| description | TEXT | YES | NULL | - | Deskripsi |
| status | VARCHAR(32) | NO | 'active' | INDEX(status) | Status |
| sort_order | INTEGER UNSIGNED | NO | 0 | INDEX(sort_order) | Urutan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Status:** PROPOSED.

---

# 19. article_tags

**Tujuan:** menyimpan tag artikel.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID tag |
| name | VARCHAR(191) | NO | - | INDEX(name) | Nama |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Status:** COMPLETE structure, soft delete operationally PROPOSED.

---

# 20. article_tag

**Tujuan:** pivot many-to-many artikel dan tag.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| article_id | BIGINT UNSIGNED | NO | - | PRIMARY/FOREIGN KEY/CASCADE | Artikel |
| tag_id | BIGINT UNSIGNED | NO | - | PRIMARY/FOREIGN KEY/CASCADE | Tag |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Unique:** `(article_id, tag_id)`.

**Status:** COMPLETE.

---

# 21. galleries

**Tujuan:** menyimpan album gallery.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID gallery |
| title | VARCHAR(191) | NO | - | INDEX(title) | Judul |
| slug | VARCHAR(191) | NO | - | UNIQUE(slug) | Slug |
| description | TEXT | YES | NULL | - | Deskripsi |
| cover_media_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Cover |
| status | VARCHAR(32) | NO | 'draft' | INDEX(status), composite(status,published_at) | Status |
| sort_order | INTEGER UNSIGNED | NO | 0 | INDEX(sort_order) | Urutan |
| published_at | TIMESTAMP | YES | NULL | INDEX(published_at) | Waktu publikasi |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** cover_media_id -> media.id SET NULL.

**Status:** PROPOSED: detail gallery operational belum final.

---

# 22. gallery_items

**Tujuan:** relasi media dalam gallery.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID item |
| gallery_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX/composite | Gallery |
| media_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX/composite | Media |
| caption | VARCHAR(500) | YES | NULL | - | Caption |
| alt_text | VARCHAR(255) | YES | NULL | - | Alt text |
| sort_order | INTEGER UNSIGNED | NO | 0 | INDEX(gallery_id,sort_order) | Urutan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Unique:** `(gallery_id, media_id)`.

**Foreign key:** gallery_id -> galleries.id CASCADE; media_id -> media.id RESTRICT.

**Status:** COMPLETE.

---

# 23. media

**Tujuan:** media library tunggal.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID media |
| disk | VARCHAR(32) | NO | 'public' | INDEX(disk) | Storage disk; private/public policy OPEN |
| path | VARCHAR(2048) | NO | - | UNIQUE(stored_name), composite(disk,path) | Lokasi penyimpanan |
| original_name | VARCHAR(255) | NO | - | INDEX(original_name) | Nama asli |
| stored_name | VARCHAR(255) | NO | - | UNIQUE(stored_name) | Nama file tersimpan |
| mime_type | VARCHAR(191) | NO | - | INDEX(mime_type) | MIME |
| size_bytes | BIGINT UNSIGNED | NO | 0 | INDEX(size_bytes) | Ukuran |
| checksum | VARCHAR(128) | YES | NULL | INDEX(checksum) | Hash integritas |
| alt_text | VARCHAR(255) | YES | NULL | - | Aksesibilitas |
| caption | VARCHAR(500) | YES | NULL | - | Caption |
| width | INTEGER UNSIGNED | YES | NULL | - | Lebar gambar |
| height | INTEGER UNSIGNED | YES | NULL | - | Tinggi gambar |
| uploaded_by | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Pengunggah |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Unique:** stored_name; composite `(disk, path)` jika path tidak unik global.

**Foreign key:** uploaded_by -> users.id ON DELETE SET NULL.

**Status:** PROPOSED: private/public policy dan variant image OPEN.

---

# 24. rfqs

**Tujuan:** menyimpan permintaan quotation.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID RFQ |
| rfq_number | VARCHAR(32) | NO | - | UNIQUE(rfq_number) | RFQ-YYYY-ID padded |
| company_name | VARCHAR(191) | NO | - | INDEX(company_name) | Perusahaan |
| contact_name | VARCHAR(191) | NO | - | INDEX(contact_name) | Kontak |
| email | VARCHAR(191) | NO | - | INDEX(email) | Email |
| phone | VARCHAR(50) | NO | - | INDEX(phone) | Telepon |
| country | VARCHAR(191) | YES | NULL | INDEX(country) | Negara |
| message | TEXT | YES | NULL | - | Pesan pelanggan |
| status | VARCHAR(32) | NO | 'New' | INDEX(status), composite(status,assigned_user_id) | Status final |
| assigned_user_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX, composite(status,assigned_user_id) | Sales PIC |
| internal_notes | TEXT | YES | NULL | - | Catatan internal terbatas |
| source_url | VARCHAR(2048) | YES | NULL | - | URL sumber |
| ip_hash | VARCHAR(64) | YES | NULL | INDEX(ip_hash) | Hash IP, bukan IP plaintext |
| requested_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(requested_at), INDEX(status,requested_at) | Waktu permintaan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Tidak dipakai untuk purge normal |

**Foreign key:** assigned_user_id -> users.id ON DELETE SET NULL.

**Unique:** rfq_number.

**Composite index:** `(status, assigned_user_id)`, `(status, requested_at)`.

**Status:** COMPLETE structure; retention numerik OPEN.

---

# 25. rfq_items

**Tujuan:** menyimpan item produk yang diminta beserta snapshot.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID item |
| rfq_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX, ON DELETE RESTRICT | RFQ parent |
| product_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX, ON DELETE SET NULL | Produk master |
| product_name | VARCHAR(191) | NO | - | INDEX(product_name) | Snapshot nama |
| product_sku | VARCHAR(191) | YES | NULL | INDEX(product_sku) | Snapshot SKU |
| quantity | DECIMAL(18,3) | NO | - | INDEX(quantity) | HARUS > 0 |
| unit | VARCHAR(50) | YES | NULL | - | Satuan |
| specifications_snapshot | JSON | YES | NULL | - | Snapshot specs |
| target_date | DATE | YES | NULL | INDEX(target_date) | Target waktu |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Foreign key:** rfq_id -> rfqs.id RESTRICT; product_id -> products.id SET NULL.

**Status:** COMPLETE.

---

# 26. rfq_attachments

**Tujuan:** metadata private attachment RFQ.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID attachment |
| rfq_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX, ON DELETE RESTRICT | RFQ |
| uploaded_by | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Pengunggah |
| original_name | VARCHAR(255) | NO | - | INDEX(original_name) | Nama asli |
| stored_name | VARCHAR(255) | NO | - | UNIQUE(stored_name) | Nama aman |
| disk_path | VARCHAR(2048) | NO | - | INDEX(disk_path) | Lokasi private |
| mime_type | VARCHAR(191) | NO | - | INDEX(mime_type) | MIME |
| size_bytes | BIGINT UNSIGNED | NO | 0 | INDEX(size_bytes) | Ukuran |
| checksum | VARCHAR(128) | YES | NULL | INDEX(checksum) | Hash |
| purge_status | VARCHAR(32) | NO | 'retained' | INDEX(purge_status) | retained/pending_purge/purge_failed/purged |
| purge_attempted_at | TIMESTAMP | YES | NULL | INDEX(purge_attempted_at) | Waktu terakhir |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Foreign key:** rfq_id -> rfqs.id RESTRICT; uploaded_by -> users.id SET NULL.

**Unique:** stored_name.

**Status:** COMPLETE structure; max size/MIME/retention OPEN DECISION.

---

# 27. rfq_activities

**Tujuan:** activity trail immutable RFQ.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID activity |
| rfq_id | BIGINT UNSIGNED | NO | - | FOREIGN KEY/INDEX, ON DELETE RESTRICT | RFQ |
| user_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Actor |
| activity_type | VARCHAR(64) | NO | - | INDEX(activity_type) | Jenis event |
| old_value | VARCHAR(255) | YES | NULL | - | Nilai lama |
| new_value | VARCHAR(255) | YES | NULL | - | Nilai baru |
| note | TEXT | YES | NULL | - | Catatan |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(rfq_id,created_at) | Waktu append |

**Foreign key:** rfq_id -> rfqs.id RESTRICT; user_id -> users.id SET NULL.

**Tabel append-only:** tidak memiliki updated_at/deleted_at.

**Status:** COMPLETE structure; retention period OPEN.

---

# 28. contact_messages

**Tujuan:** menyimpan pesan dari halaman contact.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID pesan |
| name | VARCHAR(191) | NO | - | INDEX(name) | Nama pengirim |
| email | VARCHAR(191) | NO | - | INDEX(email) | Email |
| phone | VARCHAR(50) | YES | NULL | INDEX(phone) | Telepon |
| subject | VARCHAR(191) | YES | NULL | INDEX(subject) | Subjek |
| message | TEXT | NO | - | - | Pesan |
| status | VARCHAR(32) | NO | 'new' | INDEX(status) | Status handling |
| handled_by | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | PIC |
| handled_at | TIMESTAMP | YES | NULL | INDEX(handled_at) | Waktu handling |
| source_url | VARCHAR(2048) | YES | NULL | - | URL sumber |
| ip_hash | VARCHAR(64) | YES | NULL | INDEX(ip_hash) | Hash IP |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Foreign key:** handled_by -> users.id SET NULL.

**Status:** PROPOSED: contact retention and status need approval.

---

# 29. seo_metadata

**Tujuan:** metadata SEO untuk beberapa tipe konten melalui morph relation.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID metadata |
| seoable_type | VARCHAR(191) | NO | - | UNIQUE(seoable_type,seoable_id) | Alias model morph |
| seoable_id | BIGINT UNSIGNED | NO | - | UNIQUE(seoable_type,seoable_id) | ID target |
| meta_title | VARCHAR(191) | YES | NULL | INDEX(meta_title) | Meta title |
| meta_description | VARCHAR(500) | YES | NULL | - | Meta description |
| canonical_url | VARCHAR(2048) | YES | NULL | INDEX(canonical_url) | Canonical |
| og_title | VARCHAR(191) | YES | NULL | - | Open Graph title |
| og_description | VARCHAR(500) | YES | NULL | - | Open Graph description |
| og_image_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | OG media |
| robots | VARCHAR(64) | YES | NULL | INDEX(robots) | index/noindex directives |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Unique:** `(seoable_type, seoable_id)`.

**Foreign key:** og_image_id -> media.id SET NULL; tidak ada FK untuk seoable target.

**Status:** COMPLETE structure, morph map and target validation required.

---

# 30. redirects

**Tujuan:** redirect URL lama ke target baru.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID redirect |
| old_url | VARCHAR(2048) | NO | - | UNIQUE(old_url) atau UNIQUE(method,old_url) | URL lama |
| new_url | VARCHAR(2048) | NO | - | INDEX(new_url) | URL baru |
| method | VARCHAR(16) | YES | 'GET' | composite(method,old_url) | HTTP method |
| status_code | SMALLINT UNSIGNED | NO | 301 | INDEX(status_code) | 301/302/410 |
| is_active | BOOLEAN/TINYINT(1) | NO | 1 | INDEX(is_active) | Status aktif |
| hit_count | BIGINT UNSIGNED | NO | 0 | - | Jumlah hit |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |
| deleted_at | TIMESTAMP | YES | NULL | INDEX(deleted_at) | Soft delete PROPOSED |

**Unique:** old_url or `(method, old_url)`, sesuai finalisasi HTTP redirect.

**Status:** PROPOSED: exact method support and unique strategy need approval.

---

# 31. settings

**Tujuan:** menyimpan konfigurasi CMS yang bukan environment secret.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID setting |
| key_name | VARCHAR(191) | NO | - | UNIQUE(key_name) | Key setting |
| value | TEXT | YES | NULL | - | Nilai setting |
| value_type | VARCHAR(32) | NO | 'string' | INDEX(value_type) | string/int/bool/json |
| group_name | VARCHAR(64) | YES | NULL | INDEX(group_name) | Kelompok |
| description | VARCHAR(255) | YES | NULL | - | Deskripsi |
| is_public | BOOLEAN/TINYINT(1) | NO | 0 | INDEX(is_public) | Apakah aman dipublikasikan |
| updated_by | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Pengubah |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Waktu diperbarui |

**Foreign key:** updated_by -> users.id SET NULL.

**Status:** COMPLETE structure, exact key list OPEN DECISION.

---

# 32. activity_logs

**Tujuan:** audit umum CMS/admin.

| Column | Type | Nullable | Default | Key/Index | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY | ID log |
| causer_id | BIGINT UNSIGNED | YES | NULL | FOREIGN KEY/INDEX | Pelaku |
| subject_type | VARCHAR(191) | YES | NULL | composite(subject_type,subject_id) | Alias subject morph |
| subject_id | BIGINT UNSIGNED | YES | NULL | composite(subject_type,subject_id) | ID subject |
| action | VARCHAR(64) | NO | - | INDEX(action) | Jenis aksi |
| description | VARCHAR(500) | YES | NULL | - | Deskripsi |
| properties | JSON | YES | NULL | - | Data perubahan/audit |
| ip_address | VARCHAR(45) | YES | NULL | INDEX(ip_address) | IPv4/IPv6 hashed atau masked |
| user_agent | VARCHAR(500) | YES | NULL | - | Browser/client |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX(created_at) | Waktu dibuat |
| updated_at | TIMESTAMP | YES | NULL | - | Tidak diperbarui dalam proses normal |

**Foreign key:** causer_id -> users.id ON DELETE SET NULL.

**No FK:** subject polymorphic.

**Status:** COMPLETE structure; retention and JSON properties detail OPEN.

---

# Integritas dan foreign key cross-table

## Foreign key final
- role_user.role_id -> roles.id CASCADE
- role_user.user_id -> users.id CASCADE
- permission_role.permission_id -> permissions.id CASCADE
- permission_role.role_id -> roles.id CASCADE
- menu_items.menu_id -> menus.id CASCADE
- menu_items.parent_id -> menu_items.id SET NULL
- products.categories via pivot only
- product_category_product.category_id -> product_categories.id CASCADE
- product_category_product.product_id -> products.id CASCADE
- product_images.product_id -> products.id CASCADE
- product_images.media_id -> media.id RESTRICT
- product_specifications.product_id -> products.id CASCADE
- manufacturing_items.section_id -> manufacturing_sections.id CASCADE
- manufacturing_item_media.manufacturing_item_id -> manufacturing_items.id CASCADE
- manufacturing_item_media.media_id -> media.id RESTRICT
- articles.category_id -> article_categories.id RESTRICT
- article_tag.article_id -> articles.id CASCADE
- article_tag.tag_id -> article_tags.id CASCADE
- gallery_items.gallery_id -> galleries.id CASCADE
- gallery_items.media_id -> media.id RESTRICT
- rfqs.assigned_user_id -> users.id SET NULL
- rfq_items.rfq_id -> rfqs.id RESTRICT
- rfq_items.product_id -> products.id SET NULL
- rfq_attachments.rfq_id -> rfqs.id RESTRICT
- rfq_attachments.uploaded_by -> users.id SET NULL
- rfq_activities.rfq_id -> rfqs.id RESTRICT
- rfq_activities.user_id -> users.id SET NULL
- seo_metadata.og_image_id -> media.id SET NULL
- seo_metadata target: NO FK
- contact_messages.handled_by -> users.id SET NULL
- redirects: no FK baseline
- settings.updated_by -> users.id SET NULL
- activity_logs.causer_id -> users.id SET NULL
- activity_logs.subject: NO FK

## Perilaku delete
- CASCADE hanya untuk pivot dan child data yang benar-benar tidak independen.
- RESTRICT untuk RFQ historical chain, media in use, articles category dan relasi histori.
- SET NULL untuk assignment dan audit optional actor/creator.

## Unique constraint
- users.email
- roles.slug
- permissions.name
- role_user composite
- permission_role composite
- pages.slug
- menus.slug
- product_categories.slug
- products.slug/optional sku
- product_category_product composite
- product_images composite
- manufacturing_sections.slug
- manufacturing_items.slug
- manufacturing_item_media composite
- article_categories.slug
- article_tags.slug
- article_tag composite
- articles.slug
- galleries.slug
- gallery_items composite
- media stored_name/composite disk-path
- rfqs.rfq_number
- seo_metadata composite polymorphic
- redirects old_url/method strategy
- settings.key_name

## Composite index
- `(status, published_at)` pada pages/products/articles/galleries.
- `(seoable_type, seoable_id)` pada seo_metadata.
- `(product_id, media_id)` pada product_images.
- `(manufacturing_item_id, media_id)` pada manufacturing_item_media.
- `(gallery_id, media_id)` pada gallery_items.
- `(role_id, user_id)` pada role_user.
- `(permission_id, role_id)` pada permission_role.
- `(product_id, category_id)` pada product_category_product.
- `(article_id, tag_id)` pada article_tag.
- `(status, assigned_user_id)` pada rfqs.
- `(status, requested_at)` pada rfqs.
- `(rfq_id, created_at)` pada rfq_activities.
- `(subject_type, subject_id)` pada activity_logs.

## Soft delete
- PROPOSED untuk pages, menus, product categories/products, manufacturing, articles/categories/tags, galleries, media, contact_messages, seo_metadata, redirects.
- Jangan menerapkan soft delete universal pada pivot atau rfq activities.
- Slug soft-deleted tetap reserved.

## RFQ audit
- rfq_items.rfq_id RESTRICT.
- rfq_attachments.rfq_id RESTRICT.
- rfq_activities.rfq_id RESTRICT.
- rfq activities tidak dihapus melalui CRUD biasa.
- Retention period untuk RFQ, attachment, dan activity adalah OPEN DECISION.

## MariaDB compatibility
- BIGINT UNSIGNED didukung.
- utf8mb4 VARCHAR(191) aman untuk unique index.
- TEXT tidak digunakan sebagai unique key.
- JSON supported, tetapi hanya untuk snapshots/payload.
- VARCHAR status disarankan daripada ENUM.
- DECIMAL(18,3) untuk quantity.
- Composite index dan FK harus memakai nama constraint pendek.

---

# OPEN DECISION summary

1. Masa retensi RFQ.
2. Masa retensi attachment.
3. Masa retensi rfq_activities.
4. Ukuran maksimum attachment.
5. MIME attachment yang diterima.
6. Storage disk public/private dan signed URL policy.
7. Granular kewenangan Administrator pada users/roles.
8. Page revision untuk MVP.
9. Detail soft delete tabel mana yang wajib.
10. Product SKU dan uniqueness.
11. Product category hierarchy.
12. Manufacturing exact schema detail.
13. Article scheduling dan soft delete final.
14. Gallery and media operational fields.
15. Contact message status and retention.
16. Redirect HTTP method and unique strategy.
17. Exact settings key list.
18. Activity log retention and data mask policy.

# Summary

- Status tabel: COMPLETE 32
- Tabel PROPOSED sebagai perubahan tambahan: 0 tabel baru
- OPEN DECISION field: terdaftar di atas
- Konflik aktif: 1 residual pada early description `rfq_items.rfq_id` sudah dikoreksi pada final sections
- Konflik resolved: RFQ item/attachment/activity semuanya RESTRICT
- Rekomendasi: READY FOR SCHEMA REVIEW, not ready for migration until OPEN DECISION resolved.
