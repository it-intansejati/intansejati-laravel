# 12. Pertanyaan Terbuka dan Keputusan Perusahaan

## Konten dan bisnis
1. Apakah profil perusahaan dan tahun berdiri perlu diperbarui dari 1978?
2. Siapa pemilik keputusan editorial dan approval konten?
3. Apakah kantor Jakarta dan Yogyakarta masih aktif; apa alamat saat ini?
4. Apakah alamat dan nomor telepon publik saat ini masih benar?
5. Produk lama mana yang masih dipasarkan?
6. Apa definisi kategori produk yang digunakan tim sales?
7. Apakah terdapat daftar SKU/product code dan katalog resmi?
8. Apakah semua model mesin yang ditampilkan masih digunakan?
9. Apakah kapasitas produksi, jumlah mesin, dan waktu pengerjaan dapat dipublikasikan?
10. Apakah sertifikasi ISO 9001:2015 masih berlaku dan dapat ditampilkan dengan bukti?

## RFQ
11. Field wajib dari RFQ: company, contact, email, phone, country, quantity, atau spesifikasi tambahan?
12. Berapa jumlah maksimum file dan ukuran masing-masing?
13. Format file yang disetujui: PDF, DOCX, XLSX, ZIP, atau gambar?
14. Siapa penerima notifikasi RFQ dan siapa manager sales?
15. Apakah RFQ membutuhkan approval quotation/price internal?
16. Apakah pelanggan memerlukan nomor RFQ acak atau format tanggal-sequence?
17. Apakah status Rejected/Cancelled wajib dan siapa yang berwenang mengubahnya?
18. Apakah data RFQ diekspor ke Excel/CSV?
19. Berapa masa retensi RFQ dan attachment?

## CMS
20. Siapa yang boleh mempublikasikan konten?
21. Apakah workflow draft-review-publish diperlukan?
22. Apakah revisi artikel/halaman perlu disimpan?
23. Apakah artikel dapat dijadwalkan?
24. Apakah admin memerlukan kategori/tag untuk artikel dan galeri?
25. Apakah menu harus mendukung hierarchy lebih dari dua level?

## Brand dan UX
26. Apakah tersedia logo resmi dalam SVG/PNG dan brand guideline?
27. Warna primer dan sekunder resmi apa?
28. Font resmi atau lisensi font yang disetujui?
29. Apakah website lama memiliki aset visual yang harus dipertahankan?
30. Apakah iCare hanya referensi UX atau ada sumber inspirasi lain?

## SEO dan migrasi
31. Apakah 33 URL halaman lama harus dipetakan satu per satu?
32. URL lama mana yang perlu 301 dan mana yang 410 atau penggabungan?
33. Postingan lama mana yang masih relevan dan boleh dipublikasikan ulang?
34. Apakah komentar lama dan pingback harus dihapus atau tidak dipindahkan?
35. Siapa yang memvalidasi metadata SEO dan copy baru?
36. Apakah staging harus menggunakan subdomain staging.intansejati.co.id?

## Security dan operations
37. Apakah MFA diwajibkan untuk role tertentu?
38. Siapa yang berhak mengunduh lampiran RFQ?
39. Apakah log activity harus diekspor?
40. Berapa lama session dan password policy yang dibutuhkan?
41. Backup database/media menggunakan Plesk atau mekanisme eksternal?
42. Siapa PIC operasional untuk incident dan restore?

## Keputusan blokir sebelum implementasi
Tahap implementasi tidak boleh dimulai sampai paling sedikit pertanyaan perusahaan, produk, brand, RFQ, dan role PIC mendapatkan keputusan yang jelas.

## Keputusan database yang masih terbuka
43. Apakah satu artikel harus memiliki satu kategori atau banyak kategori?
44. Apakah page revisions diperlukan pada MVP atau ditunda?
45. Apakah produk memerlukan banyak kategori?
46. Apakah ada kebutuhan spesifikasi lintas produk yang memerlukan filter reusable?
47. Apakah masa retensi dan soft delete untuk RFQ, attachment, dan riwayat harus ditentukan?
49. Apakah internal notes hanya ringkasan terbaru atau perlu histori lengkap selain rfq_activities?

## Keputusan RBAC final
Tujuh role telah ditetapkan: Super Admin, Administrator, Content Editor, Marketing, Sales Manager, Sales, dan Viewer. Tidak ada pertanyaan terbuka mengenai pembagian role inti tersebut.

Role dan permission masih memerlukan detail operasional berikut:
- Batas kewenangan Administrator dalam mengelola user/role secara granular.

- Super Admin bypass authorization sudah final sebagai keputusan, dengan tetap berlaku authentication, CSRF, validation, upload validation, dan business rules.

## Keputusan superseded
- Urutan/sequence harian RFQ sudah superseded. RFQ menggunakan global AUTO_INCREMENT lintas tahun dan format RFQ-YYYY-{id padded 6 digit}.

## Retensi tetap OPEN QUESTION
- Masa retensi RFQ belum ditetapkan.
- Masa retensi rfq_attachments belum ditetapkan.
- Masa retensi rfq_activities belum ditetapkan.

## Role dan permission finalisasi residual
- Detail kewenangan Administrator dalam mengelola users/roles harus diselesaikan pada matriks permission granular selanjutnya.
