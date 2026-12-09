# 11. Architecture Decisions

## AD-01: Modular monolith
Status: final.
Laravel 13 satu aplikasi untuk public dan admin; modul dipisahkan berdasarkan domain tanpa microservices.

## AD-02: Blade + Livewire admin
Status: final.
Tidak menggunakan Filament atau CMS pihak ketiga. Livewire untuk interaksi data dan Blade untuk rendering server.

## AD-03: MariaDB sebagai database
Status: final lokal dan target hosting 10.11.
Gunakan migration, foreign key, index, dan `utf8mb4_unicode_ci` atau collation yang didukung dan konsisten.

## AD-04: RFQ multi-product
Status: rekomendasi.
Gunakan header RFQ dan child item agar satu permintaan dapat memuat beberapa produk.

## AD-05: Spesifikasi produk relasional
Status: final untuk MVP.
Gunakan tabel `product_specifications` dengan `product_id`, `label`, `value`, `unit`, dan `sort_order`. Jangan membuat tabel atribut reusable sampai ada kebutuhan filter lintas produk.

## AD-06: Media library relasi eksplisit
Status: final untuk MVP.
Gunakan relasi eksplisit melalui `product_images`, `gallery_items`, dan `manufacturing_item_media`. Tidak menggunakan polymorphic `mediaable` pada MVP.

## AD-07: Soft delete terbatas
Status: rekomendasi.
Gunakan untuk RFQ, produk, artikel, dan halaman jika histori diperlukan. Hindari soft delete pada pivot dan tabel attachment sensitif.

## AD-08: Page revisions
Status: ditunda untuk MVP.
Tidak membuat `page_revisions` pada MVP awal. Gunakan satu row page dengan draft/published status, `updated_by`, `updated_at`, dan `activity_logs`. Tambahkan revision jika workflow approval/pemulihan versi dikonfirmasi.

## AD-09: Roles dan permissions
Status: final untuk MVP.
Authorization terdiri dari permission plus data scope. Sales hanya melihat RFQ assigned. Sales Manager memiliki rfqs.view_all dan dapat mengelola assignment. Administrator dapat melihat seluruh RFQ sesuai kewenangan. Viewer hanya memiliki permission eksplisit. Super Admin bypass permission melalui aturan terdokumentasi dan diuji.

## AD-10: Private RFQ attachment
Status: final.
Gunakan private disk dan route berotorisasi. Jangan memakai public storage tanpa signed URL.

## AD-11: Production WordPress tidak disentuh
Status: final.
Migrasi hanya melalui data publik/ekspor yang disetujui; tidak ada perubahan admin atau database lama.

## AD-12: Brand guideline belum tersedia
Status: terbuka.
Desain visual harus menunggu logo, warna resmi, dan preferensi tipografi.

## AD-13: SEO polymorphic
Status: final untuk MVP.
Gunakan `seo_metadata.seoable_type` dan `seo_metadata.seoable_id` dengan unique composite `(seoable_type, seoable_id)`. Integritas target divalidasi pada application/service layer.

## AD-14: RFQ snapshot dan audit
Status: final untuk MVP.
`rfq_items` menyimpan snapshot produk. `rfq_activities` menyimpan perubahan status, assignment, attachment, dan aktivitas penting dengan aktor nullable. `internal_notes` dapat menjadi ringkasan operasional tetapi tidak menggantikan audit trail.

## AD-15: SEO morph map dan target terbatas
Status: final untuk MVP.
Gunakan Laravel morph map untuk target SEO. Target dibatasi `pages`, `products`, `articles`, dan `galleries`. Metadata mengikuti lifecycle konten dan dibersihkan melalui application/service saat penghapusan permanen.

## AD-16: RFQ numbering tanpa tabel counter tambahan
Status: rekomendasi untuk menjaga baseline 32 tabel.
Gunakan satu AUTO_INCREMENT global di MariaDB, tanpa reset tahunan. Format final `RFQ-YYYY-{id padded 6 digit}`. Tahun mengikuti tanggal server; ID tetap bertambah lintas tahun. Contoh: ID 154 → RFQ-2026-000154, ID 156 → RFQ-2027-000156. Gap transaksi diperbolehkan dan tidak ditutup menggunakan MAX(id)+1.

## AD-17: Activity separation
Status: final untuk MVP.
`activity_logs` untuk audit umum CMS/admin. `rfq_activities` untuk lifecycle dan operation RFQ. RFQ activity append-only untuk admin biasa dan memiliki retention terpisah.

## AD-18: Assignment PIC
Status: final untuk MVP.
Satu PIC utama. RFQ tanpa PIC dibatasi Administrator/view_all. User yang dinonaktifkan tidak menghapus histori assignment. Penggantian PIC selalu tercatat.
