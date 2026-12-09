# Laporan Migrasi Konten WordPress → Laravel CMS

| | |
|---|---|
| Tanggal | 2026-11-26 |
| Sumber | https://intansejati.co.id (WordPress 7.1.5), hanya dibaca. Tidak ada perubahan pada WordPress, Plesk, atau hosting |
| Tujuan | Database lokal `intansejati_dev` (MariaDB-IntanSejati-Dev) |
| Alat | `php artisan app:import-wordpress-site` (`app/Services/WordPressSiteImporter.php`, peta struktur `config/wordpress_import.php`) |
| Log mentah | `storage/app/private/wordpress-import/logs/20261126-033433-commit.json` (commit), dry run, dan rerun di folder yang sama |
| Pemetaan ID | `storage/app/private/wordpress-import/mapping.json` (ID WordPress → ID CMS) |
| Snapshot sumber | `storage/app/private/wordpress-import/snapshot/` (JSON REST API, `home.html`, 117 file upload) |

Status yang dipakai: **DISCOVERED** (ditemukan / rencana dry run), **IMPORTED**, **SKIPPED**, **FAILED**, **NEEDS OWNER REVIEW**.

## Ringkasan

Semua konten publik WordPress yang relevan **berhasil dimigrasikan**. Migrasi ini lengkap untuk konten yang tersedia secara publik (REST API). Ada tiga batasan:

- **Komentar tidak dimigrasikan.** CMS tidak memiliki fitur komentar, dan sampel komentar berisi spam.
- **Beberapa data tidak ada di sumber.** Deskripsi dan spesifikasi produk tidak tersedia di website lama, jadi dibiarkan kosong dan tidak dikarang.
- **Tiga gambar gagal** (lihat §8).

Seluruh konten tampil dari database dan dapat dikelola lewat Admin CMS. Tidak ada teks perusahaan yang ditulis di Blade.

## Sumber data dan keterbatasannya

1. **File XML (WXR) dari owner** `percetakanintansejatiklaten.WordPress.2026-11-26.xml` (41,5 MB) **tidak lengkap**.
   - Proses ekspor di server berhenti dengan *"Allowed memory size of 268435456 bytes exhausted"* (baris 617.745). Sisa file berisi halaman error WordPress, sehingga XML tidak valid.
   - Bagian yang sempat terekspor: 83 attachment, 17 item menu, 9 halaman (mayoritas demo tema), **0 artikel**, dan 36.285 komentar (32.932 disetujui, 3.353 menunggu).
   - Halaman inti (Tentang, produksi, produk) dan semua artikel tidak ada di file ini.
   - File ini hanya dipakai untuk audit (struktur menu dan statistik komentar), tidak untuk impor.
2. **Sitemap** `wp-sitemap.xml` tersedia: posts, pages, category, dan users.
3. **WordPress REST API publik** (`/wp-json/wp/v2/…`) lengkap untuk konten terbit: 33 halaman, 3 artikel, 83 media, 3 kategori, 0 tag. **Ini sumber utama migrasi.**
4. **Footer beranda** (`home.html`) menjadi sumber alamat, telepon, dan email.
5. **Yoast/SEO:** plugin SEO tidak aktif (tidak ada `yoast_head_json`). Halaman juga tidak memiliki meta description, sehingga tidak ada metadata SEO untuk dimigrasikan.

Karena REST API hanya menampilkan konten **terbit**, draf atau halaman privat di WordPress (bila ada) tidak terlihat. Bila owner ingin memastikannya, ekspor WXR perlu diulang setelah batas memori PHP di server dinaikkan, atau ekspor per jenis konten (Pages saja, Posts saja).

## 1–2. Halaman ditemukan dan diambil

| | Jumlah |
|---|---|
| Halaman ditemukan (REST API) | **33** |
| Halaman berhasil diambil ke snapshot | **33** |
| Dimigrasikan sebagai halaman CMS | 4 |
| Dimigrasikan sebagai kategori/produk | 5 (1 kategori + 4 produk) |
| Dimigrasikan sebagai bagian manufaktur | 6 |
| Digabung (duplikat) | 1 (`/ragam-produk-2/` ke kategori Ragam Produk) |
| Tidak dimigrasikan (duplikat, kosong, demo) | 17 |

## 3. Artikel

| WordPress | Status | Laravel |
|---|---|---|
| #974 Wakili Solo Raya untuk kegiatan Lomba Saptam (2020-09-02) | IMPORTED | `/berita/wakili-solo-raya-untuk-keg-lomba-saptam` |
| #952 Dirgahayu Indonesia Ku (2020-09-02) | IMPORTED | `/berita/dirgahayu-indonesia-ku` |
| #948 Halal Bi Halal Keluarga Besar PT Intan Sejati Klaten (2020-09-02) | IMPORTED | `/berita/halal-bi-halal-keluarga-besar-pt-intan-sejati-klaten` |

Tanggal terbit, ringkasan, dan gambar utama dipertahankan.

Foto di dalam isi artikel (total 7, beserta keterangannya) dijadikan **galeri per artikel**, karena isi teks CMS tidak mengizinkan gambar (keputusan keamanan sebelumnya). Galeri ini tersedia di `/galeri/<slug artikel>`.

## 4. Kategori dan tag

| WordPress | Status | Catatan |
|---|---|---|
| Berita (`news`, 3 artikel) | IMPORTED | Kategori artikel "Berita", slug `news` |
| Uncategorized (2) | SKIPPED | Kategori bawaan. Kedua artikelnya juga berkategori Berita |
| Videos (0) | SKIPPED | Kosong |
| Tag | SKIPPED | WordPress tidak memiliki tag |

## 5. Produk dan kategori produk

| WordPress | Status | Laravel | Gambar |
|---|---|---|---|
| #313 Ragam Produk (+ #1006 duplikat) | IMPORTED | Kategori `/produk/ragam-produk` | 1 |
| #579 Buku & Majalah | IMPORTED · NEEDS OWNER REVIEW | `/produk/ragam-produk/buku-majalah` | 9 |
| #636 Hardcover & Boardbook | IMPORTED · NEEDS OWNER REVIEW | `/produk/ragam-produk/hardcover-boardbook` | 3 |
| #616 Paperbag dan Kemasan | IMPORTED · NEEDS OWNER REVIEW | `/produk/ragam-produk/berbagai-jenis-paperbag-dan-kemasan` | 1 |
| #648 Berbagai Agenda | IMPORTED · NEEDS OWNER REVIEW | `/produk/ragam-produk/berbagai-agenda` | 1 |

- **Deskripsi kategori:** paragraf daftar produk dari beranda WordPress ("Segala macam jenis buku dan majalah, Tabloid dan Surat kabar, …").
- **Deskripsi produk:** hanya Hardcover & Boardbook dan Paperbag dan Kemasan yang memiliki teks di sumber, berupa satu kalimat. Dua produk lain hanya berisi gambar.
- **Spesifikasi produk:** tidak ada di sumber, jadi dibiarkan kosong (0 baris).

## Manufaktur (halaman "Produksi")

| WordPress | Laravel | Item |
|---|---|---|
| #315 Proses Pra Cetak | `/manufaktur/proses-pra-cetak` | Komputer PC; Mesin CTP Agfa Avalon; Imagesetter Heidelberg Primesetter 102; Plate Maker dan Processor Plate |
| #317 Mesin Cetak Tercanggih | `/manufaktur/mesin-cetak-tercanggih` | Heidelberg Speedmaster XL 105-4P Perfecting (4 warna); CD 102 (4 Warna); 102 (2 warna); 52 (1 warna); 52 (4 warna) |
| #323 Finishing | `/manufaktur/finishing` | Finishing (daftar 13 proses) |
| #321 Ketersediaan Bahan Baku | `/manufaktur/ketersediaan-bahan-baku` | Gudang Kertas |
| #305 Siap Sampai Tujuan | `/manufaktur/siap-sampai-tujuan` | Sistem Pengepakan |
| #311 Sarana Pendukung | `/manufaktur/sarana-pendukung` | Genset; Armada Ekspedisi |

Status: 6 bagian dan 14 item IMPORTED.

- **Judul item** adalah judul, keterangan gambar, atau frasa pembuka kalimat sumber.
- **Deskripsi item** adalah kalimat sumber apa adanya.
- **Gambar mesin** dipasangkan berdasarkan nama file WordPress (mis. `CD_102_isk.jpg` untuk CD 102).
- Urutan bagian mengikuti menu "Produksi" WordPress.

## Halaman, pengaturan, dan menu

**Halaman CMS:**

| WordPress | Laravel |
|---|---|
| #307 Tentang PT Intan Sejati Klaten (termasuk Visi dan Misi) | `/tentang-pt-intan-sejati-klaten` |
| #717 "PT. INTAN SEJATI KLATEN" | `/komitmen`, berjudul "Komitmen" sesuai label menu WordPress |
| #309 Sebuah Keinginan | `/sebuah-keinginan` |
| #325 Lima Alasan | `/lima-alasan` |

**Pengaturan** (hanya diisi bila masih kosong):

| Kunci | Nilai | Sumber |
|---|---|---|
| Nama website | Percetakan Intan Sejati Klaten | Judul situs, huruf kapital disesuaikan |
| Tagline | One Stop Printing Solutions | Tagline situs |
| Nama resmi | PT Intan Sejati Klaten | Teks halaman |
| Alamat | Jl. Kopral Sayom (Ring Road), Klaten 57431, Jawa Tengah | Footer |
| Telepon | (0272) 327008 | Footer |
| Email | marketing@intansejati.co.id | Footer |

**Menu header** mengikuti menu WordPress:

- Beranda
- Perusahaan: Tentang, Komitmen, Sebuah Keinginan, Lima Alasan
- Produk
- Produksi: 6 bagian manufaktur
- Berita
- Galeri
- Hubungi Kami

Menu Produk, Galeri, dan RFQ adalah halaman bawaan Laravel. Menu footer berisi Tentang, Ragam Produk, Minta Penawaran, dan Hubungi Kami. Item menu lama (data contoh) **dinonaktifkan, tidak dihapus**.

## 6. Gambar dan media

| | Jumlah |
|---|---|
| Attachment media WordPress | **83** |
| URL upload yang dirujuk (attachment + gambar di isi konten, semua ukuran) | 120 |
| Berhasil diunduh ke snapshot | 117 |
| Tidak dapat diakses (404) | 3 URL (2 file) |
| Attachment yang masuk Media Library | 81 dari 83 |
| File unik di Media Library (duplikat isi file digabung) | **79** |
| Terhubung ke halaman, produk, manufaktur, artikel, atau galeri | 43 |
| Tidak dipakai konten mana pun (header/slider lama, logo, ikon; tetap tersedia di Media Library) | 36 |

- **Kualitas gambar:** gambar diambil dari file asli (ukuran penuh), bukan thumbnail, dan tidak diubah.
- **Pemeriksaan:** semua gambar melewati pemeriksaan Media Library (tipe, dimensi, ukuran maksimal 5 MB).
- **Gambar pengganti:** tidak ada gambar generik atau gambar AI yang dipakai.

## 7. Total konten yang berhasil diimpor

| Jenis | IMPORTED |
|---|---|
| Halaman | 4 |
| Kategori produk / produk | 1 / 4 |
| Bagian / item manufaktur | 6 / 14 |
| Kategori artikel / artikel | 1 / 3 |
| Galeri (foto artikel) | 3 |
| Media (file unik) | 79 |
| Pengaturan | 6 |
| Menu (header, footer) | 2 menu, 21 item |
| Redirect 301 | 21 |
| Koreksi ejaan ringan | 9 jenis |

**Koreksi ejaan:** Betanggung→Bertanggung, meberikan→memberikan, di dukung→didukung, Laminanting→Laminating, "Leafl et"→Leaflet, "fl eksibel"→fleksibel, Expedisi→Ekspedisi, mendisdrupsi→mendisrupsi, mengahadapi→menghadapi. Makna tidak berubah.

**Uji jalankan ulang:** importer dijalankan ulang dengan `--commit`. Hasilnya, semua item SKIPPED ("sudah diimpor sebelumnya") dan tidak ada duplikat.

## 8. Konten yang gagal diimpor (FAILED)

| Sumber | Alasan | Saran |
|---|---|---|
| `2014/07/JK-e1582639964308.png` (attachment) | 404 di website lama | Hanya dipakai beranda lama (2014); tidak berdampak |
| `2020/02/berbagai-jenis-paperbag-dan-kemasan-1.jpg` (gambar di halaman Paperbag) | 404 di website lama | Produk Paperbag memakai gambar lain yang tersedia; owner dapat mengunggah ulang bila punya filenya |
| `2020/02/ragam_produk_terbaik-1.jpg` (attachment, 6,3 MB) | Melebihi batas Media Library 5 MB | Owner mengunggah versi yang sudah dikompres. Foto yang sama juga ada di folder `Bahan web` |

## 9. Konten duplikat atau tidak relevan (SKIPPED)

| Halaman WordPress | Alasan | Redirect |
|---|---|---|
| #562 Beranda (`/`) | Isi sama dengan halaman Tentang; beranda Laravel dibangun dari konten CMS | — |
| #832 `/beranda-2/` (draf beranda Elementor) | Isinya tercakup di Tentang, Lima Alasan, Ragam Produk, Manufaktur | → `/` |
| #248 Home (`/home/`) | Beranda lama 2014, duplikat | → `/` |
| #1006 Ragam Produk (`/ragam-produk-2/`) | Duplikat #313 | → `/produk/ragam-produk` |
| #327 Hubungi Kami (`/hubungi-kami/`) | Isi kosong (formulir tema) | → `/kontak` |
| #11 Hubungi Kami (`/contact-us/`) | Shortcode Contact Form 7 | → `/kontak` |
| #249 Latest News (`/latest-news/`) | Isi kosong | → `/berita` |
| #2, #247 Sample Page | Halaman contoh bawaan WordPress | — |
| #13, #15, #70, #206, #211, #213, #252, #253, #275 | Halaman demo tema (Shortcodes, Full Width, Home Version 2 dan 3 subhalaman, FAQ, Pricing Tables, Maps and Videos) | — |
| Komentar (36.285 di WXR) | CMS tidak memiliki komentar. Sampel komentar di Hubungi Kami berisi spam (penawaran jasa impor, tautan farmasi) | — |

## 10–11. URL lama → URL baru dan redirect mapping

Semua redirect berstatus **301 aktif**. Nilai ini hanya ada di database lokal; WordPress produksi tidak diubah.

| URL lama | URL Laravel |
|---|---|
| `/tentang-pt-intan-sejati-klaten/` | `/tentang-pt-intan-sejati-klaten` (sama, tanpa redirect) |
| `/tentang-pt-intan-sejati-klaten-2/` | `/komitmen` |
| `/sebuah-keinginan/` | `/sebuah-keinginan` (sama) |
| `/lima-alasan/` | `/lima-alasan` (sama) |
| `/ragam-produk/`, `/ragam-produk-2/` | `/produk/ragam-produk` |
| `/buku-majalah/` | `/produk/ragam-produk/buku-majalah` |
| `/hardcover-boardbook/` | `/produk/ragam-produk/hardcover-boardbook` |
| `/berbagai-jenis-paperbag-dan-kemasan-2/` | `/produk/ragam-produk/berbagai-jenis-paperbag-dan-kemasan` |
| `/berbagai-agenda/` | `/produk/ragam-produk/berbagai-agenda` |
| `/proses-pra-cetak/` | `/manufaktur/proses-pra-cetak` |
| `/mesin-cetak-tercanggih/` | `/manufaktur/mesin-cetak-tercanggih` |
| `/finishing/` | `/manufaktur/finishing` |
| `/ketersediaan-bahan-baku/` | `/manufaktur/ketersediaan-bahan-baku` |
| `/siap-sampai-tujuan/` | `/manufaktur/siap-sampai-tujuan` |
| `/sarana-pendukung/` | `/manufaktur/sarana-pendukung` |
| `/wakili-solo-raya-untuk-keg-lomba-saptam/` | `/berita/wakili-solo-raya-untuk-keg-lomba-saptam` |
| `/post-2/` | `/berita/dirgahayu-indonesia-ku` |
| `/elementor-948/` | `/berita/halal-bi-halal-keluarga-besar-pt-intan-sejati-klaten` |
| `/beranda-2/`, `/home/` | `/` |
| `/hubungi-kami/`, `/contact-us/` | `/kontak` |
| `/latest-news/` | `/berita` |

**Belum diredirect:**

- **Tautan bergaya `?p=325` / `?page_id=309`:** hanya muncul di beranda lama (#248) yang tidak dimigrasikan. Path-nya adalah `/` (beranda), jadi tidak dapat dialihkan.
- **File `/wp-content/uploads/...`:** tidak diredirect. Gambar kini berada di `/storage/media/...`.
- **Halaman demo:** lihat §12 butir 8.

## 12. Perlu verifikasi owner (NEEDS OWNER REVIEW)

1. **Deskripsi dan spesifikasi produk.** Keempat produk tidak memiliki spesifikasi di sumber. Buku & Majalah dan Berbagai Agenda juga tanpa deskripsi.
2. **Spesifikasi mesin dan peralatan** yang dikutip apa adanya dari website lama:
   - XL 105: kertas 75 × 105 cm, 15.000 lembar/jam
   - CD 102: 72 × 102 cm, 15.000 lembar/jam
   - Speedmaster 102: 71,8 × 102 cm
   - Imagesetter: 8 up (78 × 107 cm)
   - Genset: 600 KVA

   Mohon konfirmasi bahwa mesin dan angka ini masih berlaku. Item "Heidelberg Speedmaster 52 (1 warna)" tidak memiliki deskripsi di sumber.
3. **Sertifikasi ISO.** Halaman menyebut ISO 9001:2015, sedangkan beranda lama (2014) menyebut ISO 9001:2008. Website lama juga memiliki gambar logo ISO di Media Library. Mohon konfirmasi sertifikat masih berlaku sebelum website tayang.
4. **Kantor pemasaran di Jakarta dan Yogyakarta** (halaman Tentang): masih berlaku?
5. **Judul halaman #717.** Di WordPress judulnya "PT. INTAN SEJATI KLATEN"; di Laravel diberi judul "Komitmen" sesuai label menu WordPress.
6. **Daftar jenis produk di Ragam Produk** (kalender, flyer/brosur/katalog, stopmap/amplop/kop surat/kartu nama, label, blangko/nota, company profile/annual report, tabloid/surat kabar) hanya ada sebagai teks. Tidak dibuat sebagai produk terpisah karena tanpa gambar dan deskripsi.
7. **Teks yang tidak punya tempat di CMS saat ini:**
   - Judul lima keunggulan di beranda (Sumber Daya Manusia, Profesional, Perencanaan, Solusi Alternatif, Harga Kompetitif). Isinya sudah ada di halaman Lima Alasan.
   - Slogan footer ("ONE STOP PRODUCTION – From Design to Manufacturing", …).
   - Kalimat pembuka halaman kontak lama.
8. **Halaman demo tema** masih terbuka di WordPress (mis. `/pricing-tables/`, `/frequently-asked-questions/`, `/sample-page/`). Di Laravel URL ini menghasilkan 404. Owner memutuskan apakah dibuat 410 (Gone).
9. **Komentar WordPress** (36.285, sebagian besar tampak spam) tidak dimigrasikan.
10. **SEO.** WordPress tidak memiliki meta description/SEO title. Isi "Meta description default" di Pengaturan, dan bila perlu SEO per halaman.
11. **Galeri dari folder `Bahan web`** (Gedung, Hasil Cetak, Mesin Cetak, Finishing, Gudang & Bahan Baku) bukan dari WordPress. Judulnya dibuat dari nama folder, dan foto hasil cetak memuat merek klien (izin tayang, O15).
12. **Berita 2020.** Ketiga artikel berasal dari 2020; owner menentukan apakah tetap ditampilkan.

## 13. Hasil pengujian tampilan Laravel

Pengujian dilakukan lewat `php artisan serve` dan permintaan HTTP ke HTML hasil render.

| Halaman | Hasil |
|---|---|
| Beranda `/` | 200: produk unggulan, bagian manufaktur, 3 berita, nama/tagline/alamat/telepon/email di footer |
| Tentang, Komitmen, Sebuah Keinginan, Lima Alasan | 200 |
| `/produk`, kategori, 4 detail produk | 200 |
| `/manufaktur` dan 6 bagian | 200 |
| `/berita` dan 3 detail artikel | 200 |
| `/galeri` dan galeri artikel | 200 |
| `/kontak`, `/rfq` (formulir Livewire) | 200 |
| `/sitemap.xml` | 200 |
| Gambar (75 URL unik dari 18 halaman) | 75/75 berhasil dimuat, 0 rusak |
| Redirect contoh (`/buku-majalah/`, `/post-2/`, `/hubungi-kami/`, `/mesin-cetak-tercanggih/`, `/tentang-pt-intan-sejati-klaten-2/`) | 301 ke URL baru |
| `/sample-page/` | 404 (sesuai rencana) |

- **Test otomatis:** `tests/Feature/WordPressSiteImportTest.php` berisi 7 test / 55 assertion. Test ini mencakup dry run, commit, rerun tanpa duplikat, slug yang sudah ada tidak ditimpa, mode draf, menu yang dinonaktifkan dan bukan dihapus, serta fetch yang hanya memakai GET. Seluruh suite: **285 test / 2.190 assertion lulus**.
- **Belum diuji:** tampilan di browser nyata dan perilaku responsif di layar ponsel belum dicek secara visual (hanya HTML/HTTP). Lakukan saat pengecekan browser/CSP di staging (DEPLOYMENT_CHECKLIST).

## Perubahan data lokal di luar importer

- **Pratinjau `Bahan web`:** kategori produk, produk, bagian, dan item manufaktur dari pratinjau sebelumnya (D121) **diarsipkan** karena WordPress kini menjadi sumber kebenaran. Bagian pratinjau "Finishing" diganti slug menjadi `finishing-pratinjau` supaya slug `finishing` dipakai konten WordPress. Galeri `Bahan web` tetap terbit.
- **Menu:** menu header/footer data contoh diganti nama menjadi "Menu Utama" / "Menu Footer".
- **Tanpa penghapusan:** tidak ada data yang dihapus.

## Cara menjalankan ulang (mis. di staging)

```bash
# 1. Ambil snapshot (hanya GET). Bila PHP belum punya CA bundle, beri path-nya; verifikasi TLS tidak pernah dimatikan.
php artisan app:import-wordpress-site --fetch --ca-bundle="C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt"
# 2. Tinjau rencana (dry run, tidak menyimpan apa pun)
php artisan app:import-wordpress-site
# 3. Simpan sebagai draf + redirect nonaktif (default aman), atau --publish untuk langsung terbit
php artisan app:import-wordpress-site --commit
```
