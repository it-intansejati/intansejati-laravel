# 9. Rencana Migrasi WordPress

## Prinsip
Migration hanya membaca WordPress production. Tidak ada login admin, perubahan database, atau perubahan file production selama desain maupun staging.

## Mapping awal
| WordPress | Target Laravel | Rekomendasi |
|---|---|---|
| Halaman template utama | Pages | Migrasikan hanya konten valid |
| Posts | Articles | Migrasikan tiga post relevan setelah review |
| Categories | Article categories | Gabungkan Uncategorized ke category yang tepat atau hapus |
| Tags | Article tags | Buat hanya jika kebutuhan nyata |
| Featured image | Media relation | Nilai setelah pemeriksaan media |
| wp-content/uploads | Media library | Ekspor dan transformasi metadata |
| Author | Users | Buat hanya author yang masih bertanggung jawab |
| Comments | Tidak dipindahkan default | Disaring manual, tidak massal |
| Halaman produk | Products/categories/pages | Ubah menjadi konten terstruktur |
| Manufacturing pages | Manufacturing modules | Gabungkan berdasarkan fungsi |
| SEO title/description | Seo metadata | Ambil bila tersedia; nilai lama diverifikasi |

## Tahapan
1. Buat export yang lengkap dari endpoint publik/sitemap dan media inventory bila disetujui.
2. Buat manifest URL lama ke konten baru.
3. Bersihkan halaman demo, template, dan comment spam.
4. Validasi perusahaan, produk, mesin, sertifikasi, dan alamat.
5. Transform konten menjadi CSV/JSON staging.
6. Review redaksi dan approval perusahaan.
7. Import ke staging.
8. Download dan verifikasi semua gambar.
9. Periksa link internal dan file media.
10. Buat 301 redirects untuk URL lama yang dipertahankan.
11. Verifikasi canonical, sitemap, robots, dan metadata.
12. Uji pada staging sebelum cutover.

## Validasi cutover
- Jumlah halaman dipindahkan.
- Jumlah produk dipindahkan.
- Jumlah artikel dipublikasikan.
- Semua gambar berhasil dimuat dan memiliki alt text.
- Tidak ada broken internal link.
- Slug lama memiliki redirect atau status 410 yang diputuskan.
- 404, canonical, dan sitemap diuji.

## Halaman yang tidak direkomendasikan untuk migrasi
- Sample page/theme demo.
- Shortcode/demo pages.
- Pricing tables tanpa konteks bisnis.
- Full-width/template pages.
- Komentar spam dan pingback massal.
