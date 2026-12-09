# 7. Role dan Permission Matrix

## Dua lapisan authorization

Authorization admin memiliki dua lapisan:

1. **Permission** menentukan capability, misalnya `rfqs.view_all` atau `rfqs.assign`.
2. **Data scope** menentukan RFQ atau record yang boleh diakses berdasarkan assignment atau permission khusus.

Permission dan scope wajib diterapkan pada query database serta server-side policy. Tidak cukup menyembunyikan tombol pada UI.

## Role final

1. **Super Admin** — akses penuh seluruh modul melalui bypass permission terpusat. Bypass tidak melewati authentication, validation, CSRF, rate limiting, file validation, atau business rules.
2. **Administrator** — mengelola users/roles sesuai kewenangan, konten, produk, kategori, artikel, galeri, pengaturan, dan seluruh RFQ. Dapat melihat RFQ tanpa PIC.
3. **Content Editor** — mengelola pages, articles, dan galleries. Tidak memiliki akses RFQ default dan tidak mengubah pengaturan atau hak pengguna.
4. **Marketing** — mengelola products, product categories, articles, galleries, dan SEO. Tidak memiliki akses RFQ default.
5. **Sales Manager** — memantau seluruh RFQ, menetapkan/memindahkan PIC, dan memantau status/aktivitas.
6. **Sales** — mengelola RFQ yang ditugaskan kepadanya saja dan tidak melihat RFQ milik Sales lain atau RFQ tanpa PIC.
7. **Viewer** — hanya membaca data yang diberikan secara eksplisit dan tidak dapat create/update/delete/export/assign atau mengubah status secara default.

Pengguna dapat memiliki lebih dari satu role. Role bukan satu-satunya sumber authorization; permission dan policy tetap dipertahankan.

## Permission RFQ granular
- `rfqs.view`
- `rfqs.view_all`
- `rfqs.assign`
- `rfqs.update_status`
- `rfqs.view_internal`
- `rfqs.download_attachment`
- `rfqs.export`

## Permission CMS lain — nama individual
- `dashboard.view`
- `users.view`
- `users.create`
- `users.update`
- `users.delete`
- `users.manage_roles`
- `roles.view`
- `roles.create`
- `roles.update`
- `roles.delete`
- `roles.manage_permissions`
- `pages.view`
- `pages.create`
- `pages.update`
- `pages.publish`
- `pages.delete`
- `menus.view`
- `menus.create`
- `menus.update`
- `menus.publish`
- `menus.delete`
- `products.view`
- `products.create`
- `products.update`
- `products.publish`
- `products.feature`
- `products.delete`
- `categories.view`
- `categories.create`
- `categories.update`
- `categories.delete`
- `manufacturing.view`
- `manufacturing.create`
- `manufacturing.update`
- `manufacturing.publish`
- `manufacturing.delete`
- `articles.view`
- `articles.create`
- `articles.update`
- `articles.publish`
- `articles.delete`
- `galleries.view`
- `galleries.create`
- `galleries.update`
- `galleries.publish`
- `galleries.delete`
- `media.view`
- `media.upload`
- `media.update`
- `media.delete`
- `seo.view`
- `seo.update`
- `redirects.view`
- `redirects.create`
- `redirects.update`
- `redirects.delete`
- `settings.view`
- `settings.manage`
- `contact_messages.view`
- `contact_messages.update`
- `contact_messages.delete`
- `contact_messages.export`
- `activity_logs.view`
- `activity_logs.export`

## Permission Sales yang ditetapkan
- `rfqs.view`: YA, hanya RFQ yang assigned_user_id sesuai user login.
- `rfqs.view_all`: TIDAK.
- `rfqs.assign`: TIDAK.
- `rfqs.update_status`: YA, hanya pada RFQ yang ditugaskan kepadanya.
- `rfqs.view_internal`: YA, hanya catatan internal pada RFQ yang ditugaskan kepadanya.
- `rfqs.download_attachment`: TIDAK secara default.
- `rfqs.export`: TIDAK.

## Data scope RFQ
- Sales Manager memiliki `rfqs.view`, `rfqs.view_all`, dan `rfqs.assign`.
- Sales Manager dapat melihat seluruh RFQ termasuk tanpa PIC.
- Sales wajib memiliki `rfqs.view` dan hanya dapat melihat `assigned_user_id = current_user.id`.
- Sales tidak dapat melihat RFQ milik Sales lain atau RFQ tanpa PIC.
- Sales memiliki `rfqs.update_status` dan `rfqs.view_internal` hanya untuk RFQ assigned.
- Sales tidak memiliki `rfqs.download_attachment` atau `rfqs.export` secara default.
- Administrator dapat melihat seluruh RFQ sesuai kewenangan.
- Super Admin bypass authorization tetapi tetap mematuhi seluruh validation dan audit.
- Viewer tidak mendapat RFQ permission secara default.

## Matrix MVP
| Modul/Aksi | Super Admin | Administrator | Content Editor | Marketing | Sales Manager | Sales | Viewer |
|---|---|---|---|---|---|---|---|
| Dashboard | Semua | Semua | Eksplisit | Eksplisit | Semua RFQ | RFQ assigned | Eksplisit |
| Website settings | Semua | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Users dan roles | Semua | Sesuai kewenangan | Tidak | Tidak | Tidak | Tidak | Tidak |
| Pages/Menus | Semua | Semua | Semua | Tidak default | Tidak | Tidak | Lihat eksplisit |
| Products/Categories | Semua | Semua | Tidak | Semua | Tidak | Tidak | Lihat eksplisit |
| Manufacturing | Semua | Semua | Tidak | Lihat/update sesuai permission | Tidak | Tidak | Lihat eksplisit |
| Articles/Tags | Semua | Semua | Semua | Semua | Tidak | Tidak | Lihat eksplisit |
| Galleries/Media | Semua | Semua | Semua | Semua | Tidak | Tidak | Lihat eksplisit |
| SEO/Redirects | Semua | Semua | Tidak | Ya | Tidak | Tidak | Tidak |
| `rfqs.view` | Ya/bypass | Ya | Tidak | Tidak | Ya | Ya | Tidak |
| `rfqs.view_all` | Ya/bypass | Ya | Tidak | Tidak | Ya | Tidak | Tidak |
| `rfqs.assign` | Ya/bypass | Ya hanya sesuai kewenangan | Tidak | Tidak | Ya | Tidak | Tidak |
| `rfqs.update_status` | Ya/bypass | Ya | Tidak | Tidak | Ya untuk seluruh RFQ | Ya untuk assigned | Tidak |
| `rfqs.view_internal` | Ya/bypass | Ya | Tidak | Tidak | Ya | Sesuai permission+scope | Tidak |
| `rfqs.download_attachment` | Ya/bypass | Ya | Tidak | Tidak | Ya | Tidak | Tidak |
| `rfqs.export` | Ya/bypass | Ya | Tidak | Tidak | Ya | Tidak | Tidak |
| Activity Log/History | Semua | Semua | Terbatas bila diberikan | Terbatas bila diberikan | RFQ activity | RFQ assigned | Tidak |

## Mapping role default yang sudah disetujui

- Super Admin: semua permission dan bypass authorization terpusat.
- Administrator: permissions CMS, user/role sesuai kewenangan, seluruh RFQ view; permission RFQ detail mengikuti matrix eksplisit.
- Content Editor: pages.view, pages.create, pages.update, pages.publish, pages.delete sesuai kewenangan; articles.view, articles.create, articles.update, articles.publish, articles.delete; galleries.view, galleries.create, galleries.update, galleries.publish, galleries.delete; media.view, media.upload, media.update sesuai approval rinci.
- Marketing: products.view, products.create, products.update, products.publish, products.feature, products.delete; categories.view, categories.create, categories.update, categories.delete; articles.view, articles.create, articles.update, articles.publish, articles.delete; galleries.view, galleries.create, galleries.update, galleries.publish, galleries.delete; media.view, media.upload, media.update, media.delete; seo.view, seo.update.
- Sales Manager: rfqs.view, rfqs.view_all, rfqs.assign, rfqs.update_status, rfqs.view_internal, rfqs.download_attachment, rfqs.export.
- Sales: rfqs.view, rfqs.update_status, rfqs.view_internal untuk RFQ assigned; rfqs.view_all, rfqs.assign, rfqs.download_attachment, dan rfqs.export tidak diberikan.
- Viewer: hanya permission view yang diberikan secara eksplisit; tidak ada default write/export/assign/status.

## Catatan tambahan
- Sales Manager dapat memindahkan PIC dengan `rfqs.assign`; setiap penggantian tercatat pada `rfq_activities`.
- Menonaktifkan user tidak menghapus histori assignment atau activity log.
- Assignment lama tetap tersimpan sampai ada pengalihan resmi.
- RFQ tanpa PIC hanya dapat dilihat Sales Manager atau Administrator/view_all yang berwenang.
- `rfq_activities` dan attachment hanya dapat diakses sesuai permission serta data scope.
- Perubahan permission/role harus tercatat pada activity/audit log yang tersedia.
