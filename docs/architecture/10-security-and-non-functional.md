# 10. Security dan Non-Functional Requirements

## Authentication
- Password hashing menggunakan Laravel Hash.
- Password policy disetujui berdasarkan kebijakan perusahaan.
- MFA direkomendasikan untuk Admin/Super Admin bila hosting mendukung email/TOTP.
- Lockout dan audit login gagal.
- Session regenerate setelah login.
- Secure, HttpOnly, SameSite cookie.
- Logout semua sesi bila password atau role berubah.

## Authorization
- Gunakan Gate/Policy dan permission matrix.
- Jangan hanya menyembunyikan UI; enforcement wajib di server.
- RFQ, internal notes, dan attachments harus dijaga permission-level.

## Authorization RFQ scope
- Permission `rfqs.view` dan data scope assignment diterapkan bersamaan untuk Sales biasa.
- Permission `rfqs.view_all` dapat memperluas visibility seluruh RFQ.
- Permission untuk assign, status, internal notes, attachment, dan export diperiksa terpisah.
- Administrator tidak mendapat seluruh permission secara implisit.
- Super Admin hanya dapat bypass melalui policy pusat yang terdokumentasi dan diuji.
- Setiap assignment, status change, attachment action, export, dan internal note penting direkam pada `rfq_activities`.

## Web Security
- CSRF pada form mutasi.
- Escape output Blade secara default; hanya HTML yang disanitasi masuk rich text.
- Parameterized query/Eloquent untuk mencegah SQL injection.
- CSP, security headers, dan X-Frame-Options/Frame-Ancestors sesuai konfigurasi Plesk.
- Penanganan upload menjaga ekstensi dan MIME, bukan hanya ekstensi.

## RFQ
- Rate limiting per IP/email.
- Honeypot/CAPTCHA.
- Attachment private.
- Maksimum ukuran dan format ditentukan.
- Tidak menyimpan nomor kartu atau credential klien.

## Performance
- Index slug, status, published_at, foreign key, dan kolom filter.
- Cache list publik, categories, settings, dan SEO yang aman.
- Avoid N+1 pada Livewire tables.
- Responsive image dengan WebP/AVIF bila server mendukung.
- Lazy-load image, sitemap, dan cache header secara wajar.

## Availability dan backup
- Backup database dan media melalui prosedur Plesk/hosting yang disetujui.
- Simpan backup credential dan koneksi aman.
- Uji restore secara berkala.
- Deploy staging sebelum production.
- Tidak mengungkap credential atau stack trace publik.

## Accessibility
- WCAG 2.2 AA sebagai target.
- Kontras, keyboard navigation, focus state, label form, heading order, and alt text.
- Status berbasis warna harus dilengkapi teks.

## SEO
- Meta title/description, canonical, robots, Open Graph.
- Sitemap otomatis, redirect 301, 404 monitoring, structured data relevan.
- Jangan duplikasi canonical homepage atau kategori kosong.

## Testing
- Unit untuk model/domain rules.
- Feature untuk route/public and authorization.
- Browser testing responsif untuk modul kritis.
- Security test RFQ, upload, permission, and session.
- Migration staging test dan rollback.

## Plesk compatibility
- PHP-FPM dan document root public.
- Environment production terpisah.
- Storage writable terbatas.
- Cron dan queue hanya jika tersedia dan disetujui.
- Database MariaDB 10.11 production.

## RFQ lifecycle dan assignment
- Satu RFQ memiliki satu PIC utama melalui `assigned_user_id`; assignment baru harus mencatat perubahan pada `rfq_activities`.
- RFQ tanpa PIC hanya dapat dilihat oleh Administrator atau role dengan `rfqs.view_all`.
- Sales biasa tidak dapat melihat RFQ tanpa PIC atau bukan miliknya.
- Download attachment memerlukan `rfqs.download_attachment` serta data scope yang mengizinkan RFQ.
- Menonaktifkan user tidak menghapus assignment lama atau activity histori.
- `rfq_activities` bersifat append-only untuk admin biasa; edit/delete dan purge memerlukan policy khusus dan audit.
- Retensi RFQ dan attachment harus disetujui sebelum cascade/delete otomatis diaktifkan.

## Retensi dan purge RFQ
- Retensi RFQ, attachment, dan rfq_activities adalah kebijakan terpisah.
- Angka masa retensi belum ditetapkan; jangan mengarang jumlah hari/bulan/tahun.
- RFQ tidak dipurge melalui CRUD biasa.
- rfq_attachments.rfq_id dan rfq_activities.rfq_id menggunakan ON DELETE RESTRICT.
- Purge menghapus file private storage, kemudian attachment record, items, activity sesuai policy, dan akhirnya RFQ.
- Database dan filesystem diproses terpisah; kegagalan file dicatat untuk retry/reconciliation.

## Role RBAC final
- Super Admin: bypass authorization terpusat tetapi tidak melewati authentication atau validasi lain.
- Administrator: mengelola users/roles sesuai kewenangan, konten, pengaturan, dan seluruh RFQ.
- Content Editor: mengelola pages, articles, dan galleries; tanpa RFQ default.
- Marketing: mengelola products, categories, articles, galleries, dan SEO; tanpa RFQ default.
- Sales Manager: rfqs.view, rfqs.view_all, rfqs.assign, monitoring status dan seluruh RFQ.
- Sales: hanya assigned RFQ; dapat update status/catatan sesuai permission; tidak melihat RFQ lain atau tanpa PIC.
- Viewer: hanya data yang diberikan secara eksplisit.

Perubahan permission dan role harus audit pada activity/audit log. Sales Manager tidak otomatis mengelola users atau pengaturan; Administrator tidak otomatis menjadi Super Admin.
