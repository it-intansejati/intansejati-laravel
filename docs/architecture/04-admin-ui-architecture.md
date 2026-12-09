# 4. Arsitektur Admin UI

## Layout
- Sidebar desktop, drawer responsif pada tablet/mobile.
- Topbar berisi pencarian global opsional, notifikasi RFQ, profil, dan logout.
- Breadcrumb pada setiap halaman.
- Page title dengan primary action.
- Content area menggunakan card, table, atau form section.

## Navigasi modul
- Dashboard
- Konten: Pages, menus, news/articles, gallery
- Produk: Products, categories, manufacturing
- Media Library
- RFQ
- Pesan Kontak
- Pengguna dan Role
- SEO dan Redirect
- Pengaturan Website
- Activity Log

## Design system rekomendasi
Konfirmasi brand guideline dan logo warna perlu dilakukan. Sampai ada keputusan resmi:
- Primary: biru corporate yang dapat dibaca dengan aksesibilitas.
- Secondary: abu-abu netral.
- Semantic: success hijau, warning kuning, danger merah, info biru.
- Typography: satu font UI yang mendukung Bahasa Indonesia, dipilih saat brand guideline dikonfirmasi.
- Spacing: skala 4px.
- Radius: 6–10px, konsisten dan tidak berlebihan.
- Table desktop dengan responsive card/list pada mobile.
- Form memakai label jelas, bantuan inline, error message, dan confirmation action.
- Status menggunakan badge plus teks, bukan warna saja.

## State UI wajib
- Loading
- Empty state
- Validation error
- Permission denied
- Save success/failure
- Unsaved changes
- Publish confirmation
- Destructive action confirmation
- Partial import atau publish failure

## Spesifikasi modul MVP
Setiap modul wajib memiliki index, create/edit, detail bila relevan, search/filter, pagination, dan audit trail penting.

| Modul | Halaman | Aksi utama | Permission |
|---|---|---|---|
| Dashboard | Ringkasan konten/RFQ | Lihat | dashboard.view |
| Pages | List/detail/create/edit | create/update/publish/delete | pages.* |
| Menus | Builder/list items | create/update/delete/publish | menus.* |
| Products | List/detail/create/edit | create/update/publish/feature/delete | products.* |
| Categories | List/create/edit | create/update/delete | product_categories.* |
| Manufacturing | Section/list/edit | create/update/publish/delete | manufacturing.* |
| News | Article list/create/edit | create/update/publish/delete | articles.* |
| Gallery | Gallery/list/create/edit | create/update/publish/delete | galleries.* |
| Media | Library/upload/detail | upload/view/update/delete | media.* |
| RFQ | Inbox/detail/status/notes/activities | view scoped atau view_all; assign; update_status; view_internal; download_attachment; export | `rfqs.view`, `rfqs.view_all`, `rfqs.assign`, `rfqs.update_status`, `rfqs.view_internal`, `rfqs.download_attachment`, `rfqs.export` |
| Contact | Inbox/detail | view/update/delete | contact_messages.* |
| Users | List/create/edit/detail | create/update/delete/manage roles | users.* |
| Roles | List/detail | create/update/delete/permissions | roles.* |
| SEO | List/edit metadata | update/publish | seo.* |
| Redirect | List/create/edit | create/update/delete | redirects.* |
| Settings | Grouped forms | update | settings.manage |
| Activity Log | List/detail/filter | view/export bila disetujui | activity_logs.view |

## Rekomendasi Livewire
- Livewire component untuk table, filter, pagination, form wizard, modal confirmation, dan status RFQ.
- Blade server-rendered untuk navigasi, SEO, dan landing page utama.
- Alpine.js hanya untuk interaksi DOM ringan seperti dropdown atau sidebar; tidak sebagai pengganti Livewire untuk data state.
