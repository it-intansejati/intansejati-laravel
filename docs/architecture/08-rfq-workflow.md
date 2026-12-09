# 8. Workflow RFQ

## Tujuan
Merekam permintaan penawaran dari calon pelanggan secara terstruktur, privat, dan dapat dilacak.

## Tabel rfqs
Field minimum:
- `id BIGINT UNSIGNED PRIMARY KEY`
- `rfq_number VARCHAR(50) UNIQUE`
- `company_name`, `contact_name`, `email`, `phone`, `country`
- `message TEXT`
- `status VARCHAR(32)`
- `assigned_user_id BIGINT UNSIGNED NULL` FK ke users
- `source_url VARCHAR(2048) NULL`
- `ip_hash VARCHAR(64) NULL`
- `internal_notes TEXT NULL`
- `requested_at TIMESTAMP`
- `created_at`, `updated_at`, dan soft delete bila disetujui

## Keputusan internal notes
`internal_notes` tetap disimpan sebagai ringkasan atau catatan operasional terbaru yang dapat diedit. `rfq_activities` tetap menjadi audit trail immutable untuk status, assignment, dan perubahan penting. `internal_notes` tidak boleh digunakan sebagai pengganti aktivitas.

## Tabel rfq_items
Setiap RFQ dapat memiliki satu atau lebih item:
- `id BIGINT UNSIGNED PRIMARY KEY`
- `rfq_id BIGINT UNSIGNED` FK, delete cascade karena tidak bermakna tanpa RFQ
- `product_id BIGINT UNSIGNED NULL` FK ke products
- `product_name VARCHAR(191)` snapshot
- `product_sku VARCHAR(191) NULL` snapshot
- `quantity DECIMAL(18,3)`
- `unit VARCHAR(50) NULL`
- `specifications_snapshot JSON NULL`
- `target_date DATE NULL`
- timestamps

Jika product dihapus, `product_id` disarankan `ON DELETE SET NULL` dan snapshot nama/SKU tetap dipertahankan.

## Tabel rfq_attachments
- `id BIGINT UNSIGNED PRIMARY KEY`
- `rfq_id BIGINT UNSIGNED` FK
- `uploaded_by BIGINT UNSIGNED NULL` FK
- original_name, stored_name, disk_path, mime_type, size_bytes, checksum
- timestamps

Lampiran disimpan di private disk. Penghapusan file mengikuti kebijakan retensi atau soft delete terkontrol.

## Tabel rfq_activities
Setiap perubahan penting membuat satu record:
- `id BIGINT UNSIGNED PRIMARY KEY`
- `rfq_id BIGINT UNSIGNED` FK
- `user_id BIGINT UNSIGNED NULL` FK ke users
- `activity_type VARCHAR(64)`
- `old_value VARCHAR(255) NULL`
- `new_value VARCHAR(255) NULL`
- `note TEXT NULL`
- `created_at TIMESTAMP`

`user_id` bernilai null untuk aktivitas sistem atau submit anonim. Aktor login direlasikan ke users. Type direkomendasikan: `created`, `status_changed`, `assigned`, `internal_note_added`, `attachment_uploaded`, `attachment_removed`, `exported`, `contacted_customer`.

## Status dan transisi
Status:
- New
- Reviewed
- In Progress
- Quoted
- Closed
- Rejected
- Cancelled

Rejected dan Cancelled adalah jalur alternatif, bukan tahapan wajib.

Transisi valid yang direkomendasikan:
```text
New -> Reviewed
New -> Rejected
New -> Cancelled
Reviewed -> In Progress
Reviewed -> Rejected
Reviewed -> Cancelled
In Progress -> Quoted
In Progress -> Rejected
In Progress -> Cancelled
Quoted -> Closed
Quoted -> Rejected
Quoted -> Cancelled
Closed -> tidak menerima transisi normal
Rejected -> tidak menerima transisi normal
Cancelled -> tidak menerima transisi normal
```

Transition hanya melalui application/service rule dan setiap perubahan membuat `rfq_activities`.

## Workflow
1. Pengunjung mengisi RFQ dan menerima nomor referensi.
2. Sistem melakukan validasi, rate limiting, CAPTCHA/honeypot, dan menyimpan RFQ serta item snapshot.
3. Status awal menjadi New dan aktivitas `created` tercatat.
4. Tim menerima notifikasi sesuai role Sales/Administrator.
5. Sales melihat RFQ berdasarkan data scope; Sales biasa hanya assigned.
6. Reviewer meninjau RFQ dan dapat mengubah status menjadi Reviewed atau jalur alternatif.
7. Assignment PIC mencatat `rfq_activities.activity_type=assigned` dan memperbarui `assigned_user_id`.
8. Penawaran diproses; status In Progress kemudian Quoted.
9. Setelah transaksi/konfirmasi selesai, status menjadi Closed; penolakan atau pembatalan mencatat alasan pada activity.

## Aktivitas wajib dicatat
- Submission RFQ.
- Perubahan status beserta old/new value.
- Penetapan atau pelepasan PIC.
- Penambahan/perubahan internal note penting.
- Upload dan removal attachment.
- Export data dan download attachment sensitif.
- Penyesuaian manual atau aktivitas admin lain yang memengaruhi RFQ.

## Proteksi attachment
- Private storage.
- Route download memerlukan login dan permission `rfqs.download_attachment` serta data scope assignment.
- Signed URL private bersifat sementara jika digunakan.
- Tipe dan ukuran dibatasi berdasarkan approval perusahaan.
- Rekam MIME, nama aman, ukuran, checksum, dan uploader.
- Bersihkan attachment mengikuti retensi atau kebijakan perusahaan.

## Proteksi spam
- Server-side validation.
- Honeypot dan CAPTCHA.
- Rate limit per IP dan email.
- Penundaan respons seragam.
- Blokir attachment executable.
- Jangan menyimpan PII lebih banyak dari kebutuhan.

## Notifikasi
- Email ke Sales Manager/PIC bila assignment ada.
- Notifikasi in-app untuk role Sales.
- Konfirmasi email customer bersifat opsional dan harus disetujui.

## Keputusan PIC utama
- Satu RFQ memiliki maksimum satu `assigned_user_id` utama.
- `assigned_user_id` nullable sampai PIC ditetapkan.
- RFQ tanpa PIC hanya terlihat Administrator atau pengguna dengan `rfqs.view_all`.
- Sales biasa hanya dapat melihat RFQ yang `assigned_user_id` sama dengan user login.
- Penggantian PIC harus mencatat user lama, user baru, aktor, dan waktu pada `rfq_activities`.
- Menonaktifkan user tidak menghapus historinya dan tidak otomatis melepas assignment. Perubahan PIC dilakukan melalui proses assignment resmi.

## Foreign key dan penghapusan RFQ
- `rfq_attachments.uploaded_by` FK ke users dengan `ON DELETE SET NULL`.
- `rfq_activities.user_id` FK ke users dengan `ON DELETE SET NULL`.
- `rfq_items.product_id` FK ke products dengan `ON DELETE SET NULL`.
- `rfq_items.rfq_id` FK ke rfqs dengan `ON DELETE RESTRICT`; purge RFQ harus menghapus rfq_items secara eksplisit setelah retention dan approval.
- RFQ, attachments, dan rfq_activities tidak boleh dihapus otomatis oleh soft-delete normal. Aplikasi harus menjalankan kebijakan retention dan audit eksplisit.

## Foreign key purge RFQ final
- `rfq_attachments.rfq_id`: ON DELETE RESTRICT.
- `rfq_activities.rfq_id`: ON DELETE RESTRICT selama aktivitas terkait masih wajib disimpan.
- RFQ tidak dapat dipurge sebelum attachment dan aktivitas ditangani secara eksplisit.
- Purge service harus memproses private attachment storage terpisah dari transaksi database.
- Jika file gagal dihapus, jangan menghapus attachment atau activity record sebagai upaya bypass; catat status retry/reconciliation.

## Strategi nomor RFQ
Format wajib: `RFQ-YYYY-{id padded 6 digit}`.

Contoh global sequence:
- ID 154 pada tahun 2026 → `RFQ-2026-000154`
- ID 155 pada tahun 2026 → `RFQ-2026-000155`
- ID 156 pada tahun 2027 → `RFQ-2027-000156`

Aturan:
1. Satu AUTO_INCREMENT global terus bertambah lintas tahun; tidak ada reset tahunan.
2. Tahun dihitung dari tanggal pembuatan RFQ pada timezone server yang disetujui.
3. Insert RFQ dan items dilakukan dalam satu database transaction.
4. rfq_number memiliki UNIQUE constraint database.
5. Celah ID akibat transaction gagal diperbolehkan.
6. Tidak menggunakan MAX(id)+1 atau pencarian nomor kosong.
7. Tidak diperlukan tabel sequence tahunan pada baseline 32 tabel.

## Kebijakan rfq_activities
- Admin biasa tidak dapat mengedit atau menghapus record `rfq_activities`.
- Aplikasi hanya dapat append record baru.
- Penghapusan atau purge hanya boleh dilakukan administrator berwenang berdasarkan retensi dan audit policy.
- Retensi ditentukan perusahaan, dan attachment/export log mengikuti kebijakan yang sama.

## Role dan data scope RFQ
- **Sales Manager:** memiliki `rfqs.view`, `rfqs.view_all`, `rfqs.assign`, dapat memantau seluruh RFQ, dan dapat mengubah atau menetapkan PIC.
- **Administrator:** dapat melihat seluruh RFQ termasuk RFQ tanpa PIC.
- **Sales:** hanya dapat melihat RFQ dengan `assigned_user_id` sama dengan user login. Tidak dapat melihat RFQ Sales lain atau RFQ tanpa PIC.
- **Content Editor, Marketing, dan Viewer:** tidak memiliki akses RFQ secara default.
- `rfqs.download_attachment` dan `rfqs.export` selalu memerlukan permission dan data scope tambahan.
