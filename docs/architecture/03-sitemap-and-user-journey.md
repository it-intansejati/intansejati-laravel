# 3. Sitemap dan User Journey

## Sitemap publik MVP
```text
/
├── /tentang-kami
├── /produk
│   ├── /produk/{kategori}
│   └── /produk/{kategori}/{slug}
├── /manufaktur
│   ├── /manufaktur/proses-pra-cetak
│   ├── /manufaktur/pencetakan
│   ├── /manufaktur/finishing
│   └── /manufaktur/peralatan
├── /berita
│   └── /berita/{slug}
├── /galeri
├── /kontak
└── /rfq
```

## Struktur menu utama
1. Beranda
2. Perusahaan
3. Produk
4. Manufaktur
5. Berita
6. Galeri
7. Kontak

RFQ disarankan menjadi call-to-action tombol utama, bukan item menu sekunder apabila conversion menjadi target utama.

## Produk
- Relasi produk dan kategori direkomendasikan many-to-many melalui `product_category_product` agar satu produk dapat muncul pada lebih dari satu kategori.
- Situs tetap menampilkan satu kategori utama sebagai default/featured bila desain navigasi menginginkannya.
- Jika kebutuhan bisnis perusahaan membuktikan bahwa satu produk hanya memiliki satu kategori, relasi dapat disederhanakan menjadi foreign key pada `products` pada tahap refinement berikutnya.
- Detail produk menyertakan gambar, deskripsi, kategori, spesifikasi terverifikasi, dan tombol RFQ dengan prefill produk.

## User journey pengunjung
1. Pengunjung memahami profil perusahaan dari homepage.
2. Pengunjung memilih kategori produk atau manfaat utama.
3. Pengunjung membuka detail produk/manufaktur.
4. Pengunjung meninjau spesifikasi yang relevan.
5. Pengunjung mengirim RFQ dengan satu atau beberapa produk.
6. Tim sales menerima notifikasi, meninjau RFQ, menetapkan PIC, dan memperbarui status.

## User journey admin
1. Login dan verifikasi sesi.
2. Melihat dashboard ringkasan.
3. Membuat atau memperbarui konten.
4. Meninjau data dan menyimpan draft.
5. Memublikasikan jika memiliki permission.
6. Mengelola RFQ dan status aktivitas.
7. Meninjau histori perubahan.

## Slug yang direkomendasikan
- Gunakan lowercase, hyphen, tanpa tahun kecuali konten memerlukannya.
- Simpan slug lama untuk redirect pada migrasi.
- Slug unik dalam scope tipe konten.
- URL lama 33 halaman perlu dipetakan dengan 301 atau dinyatakan sebagai tidak dipindahkan.

## Retensi komentar lama
Komentar WordPress tidak direkomendasikan untuk migrasi massal. Sebagai baseline, migrasikan hanya komentar bisnis yang terverifikasi dan bebas spam.
