# 14. Final Technical Audit

## 1. Executive summary
Baseline MVP terdiri dari 32 tabel dan dianggap teknis konsisten untuk diterjemahkan menjadi migration setelah keputusan approval yang ditandai terbuka diselesaikan. Tidak ditemukan penambahan tabel tersembunyi pada dokumen utama. Struktur RFQ, RBAC, SEO, media, dan activity log telah memiliki relasi yang cukup jelas untuk tahap implementasi.

Audit ini bersifat dokumentasi. Tidak ada migration, model, source code, database, package, credential, Git, WordPress, Plesk, atau hosting yang diubah.

## 2. Hasil audit per area

### Konsistensi 32 tabel
PASS.

Daftar 32 tabel pada `13-database-baseline.md` konsisten dengan dokumen 05, 06, dan 08. Nama utama telah seragam:
- role pivot menggunakan `role_user` dan `permission_role`.
- tag pivot menggunakan `article_tag`.
- media eksplisit menggunakan `product_images`, `gallery_items`, dan `manufacturing_item_media`.
- RFQ menggunakan `rfqs`, `rfq_items`, `rfq_attachments`, dan `rfq_activities`.
- Audit umum menggunakan `activity_logs`.

Tidak ada tabel ekstra untuk page revisions atau counter RFQ pada MVP.

### Compatibility MariaDB 10.11
PASS dengan catatan implementasi.

- BIGINT UNSIGNED didukung.
- JSON didukung; dokumentasikan JSON hanya untuk snapshot spesifikasi RFQ.
- Status direkomendasikan VARCHAR karena state machine harus divalidasi di service dan VARCHAR lebih mudah untuk migrasi.
- Enum dapat dihindari karena perubahan status sulit dan migration cost lebih tinggi.
- Composite unique `(seoable_type, seoable_id)` kompatibel.
- Foreign key, restrict, cascade, set null, dan index didukung.
- Slug memakai VARCHAR(191) atau panjang yang memastikan index tanpa prefix; unique index utf8mb4 aman pada ukuran umum.
- UNIQUE slug harus mempertahankan slug aktif dan soft-deleted sebagai reserved. Restore memeriksa konflik dan ditolak atau dilakukan penggantian slug sah.
- Quantity menggunakan DECIMAL(18,3). Penambahan CHECK > 0 didukung MariaDB modern, tetapi tetap wajib divalidasi oleh application/Form Request.

### SEO polymorphic
PASS.

- Gunakan Laravel morph map dengan alias stabil, bukan nama class yang dapat berubah.
- Target dibatasi pages, products, articles, dan galleries.
- Unique composite wajib.
- Tidak ada foreign key polymorphic MariaDB.
- Integritas target divalidasi sebelum insert/update/delete.
- Penghapusan permanen konten wajib menghapus SEO metadata lewat service/application layer.

### RFQ
PASS dengan keputusan approval sementara.

- Format baseline: RFQ-YYYY-{id padded 6 digit}.
- Nomor dibentuk dari satu AUTO_INCREMENT global lintas tahun.
- Tidak menggunakan reset tahunan, MAX(id)+1, atau tabel counter.
- Contoh lintas tahun: ID 154/2026 = RFQ-2026-000154; ID 156/2027 = RFQ-2027-000156.
- Gap akibat failed transaction atau concurrent insert diterima dan tidak ditutup.
- Tidak ada urutan harian atau reset tahunan; urutan global ID dijaga oleh AUTO_INCREMENT.
- Quantity DECIMAL(18,3) harus > 0.
- product_id nullable dan ON DELETE SET NULL.
- product_name wajib snapshot.
- product_sku nullable snapshot.
- specifications_snapshot JSON nullable.
- Snapshot tetap utuh jika katalog berubah atau produk dihapus.
- Attachment private dan download memerlukan permission plus data scope.
- RFQ dan activity tidak boleh dihapus biasa; retention harus disetujui.
- Status terminal dan jalur Rejected/Cancelled telah didokumentasikan.

### RBAC
PASS.

- Permission dan data scope merupakan dua lapisan.
- Sales biasa hanya melihat RFQ yang assigned.
- rfqs.view_all membuka seluruh RFQ.
- RFQ tanpa PIC dibatasi Administrator/view_all.
- Viewer tidak mendapat permission RFQ implisit.
- Administrator tidak otomatis mendapat seluruh permission.
- Super Admin hanya boleh bypass authorization, bukan authentication, validation, CSRF, upload validation, atau business rule.
- Download attachment memerlukan permission dan scope.

### Activity log
PASS.

- activity_logs digunakan untuk audit umum CMS/admin.
- rfq_activities digunakan untuk lifecycle dan operasi RFQ.
- rfq_activities append-only untuk admin biasa.
- Edit, delete, dan purge memerlukan policy khusus.

### WordPress migration
PASS terhadap batasan desain, WARNING terhadap validasi data.

- Spam, pingback, dan komentar massal tidak direkomendasikan untuk migrasi.
- Halaman theme/demo tidak boleh dipindahkan.
- Redirect lama, slug, canonical, sitemap, dan validation cutover sudah dirancang.
- Konten mesin, sertifikasi, kapasitas, produk, dan kantor memerlukan verifikasi perusahaan.

## 3. Temuan kritis

### KR-01: Retensi data RFQ dan attachment belum disetujui
Severity: Critical sebelum implementasi RFQ.
Rekomendasi: tentukan masa retensi, soft delete, purge, backup, dan restriction pengguna sebelum migration.

### KR-02: Kebijakan slug aktif dan restore belum ditetapkan
Severity: Medium.
Rekomendasi: tentukan apakah soft-deleted slug boleh dipakai kembali atau tetap reservasi selama retensi.

### KR-03: Sequence format sudah difinalkan
Severity: Informational.
Rekomendasi: gunakan satu sequence global lintas tahun; tidak ada reset tahunan, tabel counter, atau MAX(id)+1.

### KR-04: Model kategori produk masih terbuka
Severity: Medium.
Rekomendasi: baseline many-to-many dipertahankan sampai perusahaan mengonfirmasi kebutuhan kategori tunggal.

### KR-05: Permission detail dan kewenangan Administrator perlu konfirmasi
Severity: Medium.
Rekomendasi: finalisasi kewenangan granular Administrator dalam mengelola user/role. Sales sudah final dengan view/update_status/view_internal pada RFQ assigned dan tanpa view_all, assign, attachment download, atau export.

## 4. Keputusan yang masih membutuhkan persetujuan
- Masa retensi RFQ, attachment, dan rfq_activities.
- Ukuran/mime attachment dan waktu signed/private download.
- Kebijakan soft delete, slug restore, dan purge permanen.
- Apakah kategori produk satu atau banyak.
- Apakah artikel memiliki satu atau banyak kategori.
- Apakah page revisions diperlukan pada MVP.
- Notifikasi email/WhatsApp dan routing manager sales.

## 5. Checklist kesiapan implementasi

### Siap sebagai baseline
- [x] 32 tabel telah didaftarkan eksplisit.
- [x] BIGINT UNSIGNED dipilih untuk primary/foreign key relasional.
- [x] ERD konseptual tersedia.
- [x] Slug unik dan relasi delete ditentukan secara konseptual.
- [x] RFQ snapshot dan status lifecycle tersedia.
- [x] Permission dan data scope RFQ tersedia.
- [x] SEO polymorphic dan morph map tersedia.
- [x] Media relasi eksplisit tersedia.
- [x] Migration tidak dijalankan.

### Belum boleh dimulai implementasi database
- [ ] Retensi RFQ/attachment disetujui.
- [ ] Policy delete/purge disetujui.
- [ ] Format RFQ final disetujui.
- [ ] Detail permission granular Administrator/Sales dan assignment manager disetujui.
- [ ] Spesifikasi attachment disetujui.
- [ ] Data kategori, produk, dan mesin terverifikasi perusahaan.
- [ ] Workflow approval dan page revisions diputuskan.
- [ ] Detail permission granular Administrator/Sales dan attachment/export disetujui.

## 6. Urutan tahap implementasi berikutnya
Setelah approval pengguna:
1. Buat migrations foundation: users/roles/permissions dan pivots.
2. Buat pages, menus, dan menu items.
3. Buat media, categories, products, product images/specifications.
4. Buat manufacturing, articles, galleries, SEO, redirect, settings, contact.
5. Buat tabel RFQ, item, attachment, dan activities.
6. Buat policies dan data scope RFQ.
7. Buat Livewire admin MVP dan public pages.
8. Implement WordPress staging mapping dan redirect.
9. Jalankan test authorization, RFQ, attachment, migration, dan security.

Urutan migrasi dapat berubah bila approval menyimpulkan revisi terhadap tabel atau retention.

## 7. Koreksi dokumentasi minimal yang dilakukan
- Format nomor RFQ distandardkan menjadi RFQ-YYYY-{id padded 6 digit} dengan AUTO_INCREMENT global lintas tahun.
- Baseline 13 tetap memiliki compatibilitas MariaDB dan kebijakan purge/slug yang konsisten.

## 8. Batas audit
Tidak ada perubahan pada source code, migration, database, .env, credential, package, Git, WordPress production, Plesk, atau service MYSQL_FINAPP.

## Koreksi keputusan final Phase 4.1.3
- Sales memiliki rfqs.view, rfqs.update_status, dan rfqs.view_internal hanya untuk RFQ assigned.
- Sales tidak memiliki rfqs.view_all, rfqs.assign, rfqs.download_attachment, atau rfqs.export.
- Masa retensi RFQ, attachment, dan rfq_activities tetap OPEN QUESTION.
