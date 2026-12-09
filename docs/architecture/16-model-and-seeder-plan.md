# 16. Model and Seeder Plan

## 1. Tujuan
Dokumen ini menentukan model Eloquent, relasi, cast, dan seeder yang dibutuhkan untuk implementasi 32 tabel MVP. Ini adalah rencana dokumentasi, bukan source code atau pembuatan package.

## 2. Model Eloquent MVP

| Domain | Model | Relasi utama |
|---|---|---|
| Auth | User | roles belongsToMany, permissions via roles, rfqs assigned, rfqActivities, activityLogs |
| Auth | Role | users belongsToMany, permissions belongsToMany |
| Auth | Permission | roles belongsToMany |
| CMS | Page | seoMetadata morphOne, author, revisions if later |
| CMS | Menu | items hasMany |
| CMS | MenuItem | menu belongsTo, parent/children |
| Product | ProductCategory | parent optional, children, products belongsToMany, seoMetadata morphOne |
| Product | Product | categories belongsToMany, images, specifications, rfqItems snapshot, seoMetadata morphOne |
| Product | ProductImage | product belongsTo, media belongsTo |
| Product | ProductSpecification | product belongsTo |
| Manufacturing | ManufacturingSection | items hasMany |
| Manufacturing | ManufacturingItem | section belongsTo, media belongsToMany via pivot |
| Article | Article | category belongsTo, tags belongsToMany, author, seoMetadata morphOne |
| Article | ArticleCategory | articles hasMany, seoMetadata optional |
| Article | ArticleTag | articles belongsToMany |
| Gallery | Gallery | items hasMany, media through items, seoMetadata morphOne |
| Gallery | GalleryItem | gallery belongsTo, media belongsTo |
| Media | Media | productImages, galleryItems, manufacturingItemMedia |
| RFQ | Rfq | items, attachments, activities, assignedUser belongsTo |
| RFQ | RfqItem | rfq belongsTo, product belongsTo nullable |
| RFQ | RfqAttachment | rfq belongsTo, uploader belongsTo nullable |
| RFQ | RfqActivity | rfq belongsTo, user belongsTo nullable |
| Contact | ContactMessage | no ownership relation MVP |
| SEO | SeoMetadata | polymorphic seoable morphTo |
| SEO | Redirect | no relation mandatory |
| System | Setting | key/value access via service |
| Audit | ActivityLog | causer belongsTo nullable, subject polymorphic through subject_type/subject_id but no fake FK |

## 3. Cast dan aturan model

- BIGINT IDs tidak perlu cast khusus; cast foreign key sebagai integer/string sesuai environment jika perlu.
- timestamps laravel native.
- status cast string dengan class enum optional; architecture MVP dapat menggunakan string plus state machine.
- quantity cast decimal:3 pada RfqItem.
- specifications_snapshot cast array/json.
- soft delete pada model yang disetujui melalui SoftDeletes.
- SEO morphMap alias stable.
- activity subjectType mapping boleh memakai morphMap tetapi subject_id tidak mendapat FK polymorphic.
- `rfq_number` unique. Nomor tidak boleh dibuat melalui model event yang tidak transaction-safe.

## 3A. Global RFQ number
- Format public adalah `RFQ-YYYY-{id padded 6 digit}`.
- AUTO_INCREMENT global tidak reset setiap tahun.
- Contoh lintas tahun: ID 154/2026 menjadi RFQ-2026-000154 dan ID 156/2027 menjadi RFQ-2027-000156.
- Kegagalan transaksi boleh meninggalkan celah ID.
- Tidak ada MAX(id)+1, tabel counter, atau reset tahunan.

## 3B. Kebijakan slug dan purge
- Slug soft-deleted tetap reserved dan unique.
- Restore mengecek slug aktif/reservasi dan ditolak atau diganti melalui proses yang disetujui bila konflik.
- RFQ tidak dihapus permanen melalui CRUD biasa.
- Purge RFQ hanya service berwenang setelah retention disetujui dan harus menangani items, attachments, activities, dan private storage secara eksplisit.

## 4. Relasi penting

### RBAC
- User::roles belongsToMany(Role::class)->withTimestamps().
- Role::permissions belongsToMany(Permission::class)->withTimestamps().
- Permission::roles belongsToMany.
- Gunakan Policy/Gate authorization; bukan hardcode nama role.
- Super Admin bypass dipusatkan melalui Gate::before pada policy bootstrapping atau one central authorization service.

### RFQ
- Rfq::assignedUser belongsTo(User::class, assigned_user_id).
- Rfq::items hasMany(RfqItem).
- Rfq::attachments hasMany(RfqAttachment).
- Rfq::activities hasMany(RfqActivity).
- RfqItem::product belongsTo(Product::class)->nullable dan snapshot tetap.
- RfqAttachment::uploadedBy belongsTo(User::class)->nullable.
- RfqActivity::user belongsTo(User::class)->nullable.

### SEO
- Page/Product/Article/Gallery implements morphOne relation to SeoMetadata.
- seoable_type dari morphMap alias.
- Composite unique `(seoable_type, seoable_id)` di model/service dibackup database.

### Media
- Product::images hasMany(ProductImage).
- Gallery::items hasMany(GalleryItem).
- ManufacturingItem::media belongsToMany(Media::class, manufacturing_item_media) atau relation melalui pivot model.

## 5. Permission granular

### Permission RBAC umum
- dashboard.view
- users.view
- users.create
- users.update
- users.delete
- users.manage_roles
- roles.view
- roles.create
- roles.update
- roles.delete
- roles.manage_permissions
- pages.view
- pages.create
- pages.update
- pages.publish
- pages.delete
- menus.view
- menus.create
- menus.update
- menus.publish
- menus.delete
- products.view
- products.create
- products.update
- products.publish
- products.feature
- products.delete
- categories.view
- categories.create
- categories.update
- categories.delete
- manufacturing.view
- manufacturing.create
- manufacturing.update
- manufacturing.publish
- manufacturing.delete
- articles.view
- articles.create
- articles.update
- articles.publish
- articles.delete
- galleries.view
- galleries.create
- galleries.update
- galleries.publish
- galleries.delete
- media.view
- media.upload
- media.update
- media.delete
- seo.view
- seo.update
- redirects.view
- redirects.create
- redirects.update
- redirects.delete
- settings.view
- settings.manage
- contact_messages.view
- contact_messages.update
- contact_messages.delete
- contact_messages.export
- activity_logs.view
- activity_logs.export

### Permission RFQ
- rfqs.view
- rfqs.view_all
- rfqs.assign
- rfqs.update_status
- rfqs.view_internal
- rfqs.download_attachment
- rfqs.export

## 6. Seed roles final

Seeder pertama membuat tujuh role:
1. super_admin
2. administrator
3. content_editor
4. marketing
5. sales_manager
6. sales
7. viewer

Nama role disimpan sebagai slug stabil, tetapi authorization tetap memakai permission names bukan hardcoded role names.

## 7. Permission role default

- Super Admin: tidak membutuhkan daftar role permission eksplisit untuk bypass; tetap dapat menyimpan permission penuh jika audit UI membutuhkannya.
- Administrator: konten, media, settings, seluruh RFQ, user/role sesuai kewenangannya.
- Content Editor: pages, articles, galleries, media view/upload sesuai scope yang disetujui.
- Marketing: products, categories, articles, galleries, media, SEO; tanpa RFQ default.
- Sales Manager: rfqs.view, rfqs.view_all, rfqs.assign, rfqs.update_status, rfqs.view_internal, rfqs.download_attachment, rfqs.export.
- Sales: rfqs.view, rfqs.update_status, rfqs.view_internal untuk RFQ assigned; tidak memiliki rfqs.view_all, rfqs.assign, rfqs.download_attachment, atau rfqs.export.
- Viewer: permission view modul yang diberikan secara eksplisit; tanpa create/update/delete/export/assign/status.

## 8. Super Admin pertama tanpa password hardcoded

Strategi rekomendasi:
- Tidak menyimpan password Super Admin pada seeder, migration, dokumentasi, atau source code.
- Super Admin pertama dibuat melalui one-time setup yang membaca environment variable aman atau menerima credential dari CLI saat infrastruktur di-setup.
- Password tidak boleh dijadikan default; jika environment tidak berisi rahasia atau password sementara, setup harus gagal dan menampilkan instruksi tanpa menulis secret ke log.
- Data awal seperti name, email, role dapat seeded. Password dibuat oleh setup command atau secret manager.
- Untuk staging/lokal, password dapat dihasilkan acak oleh command dan ditulis ke secure local credential storage; tidak dicetak ke terminal/log.
- Production tidak boleh memakai password Seeder universal.
- Setelah akun dibuat, role dipasangkan ke super_admin dan login/MFA wajib digunakan sesuai kebijakan.

Jika akun Super Admin dibuat secara manual melalui operator, operator memasukkan password lewat prompt protected atau secret manager; code tidak menyimpan plaintext.

## 9. Seeding sequence

1. RoleSeeder membuat tujuh role.
2. PermissionSeeder membuat semua permission granular.
3. RolePermissionSeeder mengaitkan permission ke role.
4. InitialSuperAdminSeeder/command membuat akun hanya jika credential aman tersedia.
5. Role assignment disimpan melalui role_user dan permission effective dihitung dari role.

Idempotency:
- Role dan permission memakai updateOrCreate dengan slug/name unique.
- Role_permission sync tanpa menambahkan duplikat.
- Super Admin initial memakai updateOrCreate hanya untuk identity yang disetujui, jangan reset password tanpa flag eksplisit.

## 10. RFQ number dan model service

Tidak boleh membuat rfq_number dengan `MAX(id)+1`.

Rencana service:
1. Mulai transaction.
2. Insert Rfq menggunakan AUTO_INCREMENT; ID disediakan database.
3. Generate `rfq_number = RFQ-{YYYY}-{id padded}` dari timezone server yang disetujui.
4. Update rfq_number dalam transaction.
5. Komit setelah rfq_items dan initial rfq_activity berhasil dibuat.
6. Unique constraint adalah backstop; duplicate atau format collision membatalkan transaction.
7. Failed submission tidak meninggalkan item/activity partial.

Retry concurrent submission hanya dilakukan pada collision database yang benar-benar dapat dikenali dan tidak boleh membuat second business record.

## 11. Testing model dan seeder

- Seeder seven role exactly once.
- Permission names unique.
- Role_permission mapping sesuai matrix.
- Super Admin seed tidak memiliki hardcoded password.
- User multi-role memiliki permission gabungan.
- Sales no view_all tidak dapat melihat unassigned RFQ.
- Sales cannot view RFQ assigned to another Sales.
- Sales Manager view_all and assign can access scoped list.
- Attachment download membutuhkan permission and scope.
- Assignment change creates rfq_activity.
- RfqItem snapshot survives product update/delete.
- Quantity 0/negative rejected.
- Concurrent RFQ submissions produce unique numbers and no orphan items.
- Deleted users preserve RFQ/activity rows via SET NULL.

## 12. Urutan implementasi setelah approval

1. Seed class untuk roles/permissions.
2. User/Role/Permission models.
3. Authorization policies and service Gate::before.
4. Core CMS models.
5. Product/media/manufacturing models.
6. Article/gallery models.
7. RFQ models and state/assignment service.
8. Feature tests for scope and seed.
