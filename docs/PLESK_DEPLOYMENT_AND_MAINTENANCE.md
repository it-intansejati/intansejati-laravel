# Panduan Deployment & Perawatan Plesk — PT Intan Sejati Laravel

Dokumen ini merupakan panduan operasional praktis untuk mengelola environment **Staging** (`staging.intansejati.co.id`), melakukan perawatan rutin (**Lokal -> GitHub -> Server**), serta men-deploy ke **Produksi** (`www.intansejati.co.id`) pada hosting **Plesk (Laravel Toolkit)**.

> Untuk daftar periksa persetujuan owner, keamanan, dan verifikasi rilis lengkap, lihat juga [DEPLOYMENT_CHECKLIST.md](DEPLOYMENT_CHECKLIST.md).

---

## 1. Informasi Lingkungan & Catatan Penting Server Plesk

* **Repository GitHub:** `git@github.com:it-intansejati/intansejati-laravel.git` (branch `main`).
* **Versi PHP:** Proyek Laravel 13 ini membutuhkan **PHP >= 8.3**.
  * Di **Manage domain -> PHP Settings**, pastikan versi PHP domain diset ke **8.3** (atau **8.4**).
  * Di **Terminal Plesk** (`chrootsh`), perintah `php` default mungkin menunjuk ke PHP 8.2, sehingga jalankan Artisan menggunakan binary Plesk:
    ```bash
    /opt/plesk/php/8.3/bin/php artisan <perintah>
    ```
* **Document Root:** Harus mengarah langsung ke folder **`public/`** di dalam root proyek Laravel (contoh: `intansejati-laravel/public`), **bukan** ke root proyek dan **bukan** ke subfolder `public/public`.
* **Node.js / Vite (`public/build`):**
  * Folder `/public/build` dikecualikan di `.gitignore`.
  * Karena `npm` tidak tersedia langsung di shell `chrootsh` Terminal Plesk, build aset frontend dilakukan lewat tab **Node.js** di Plesk Laravel Toolkit atau di-build di lokal (`npm run build`) lalu folder `public/build/` di-upload ke server.
* **Media & Storage Symlink:**
  * File media upload tersimpan di `storage/app/public/` (bukan di `public/storage/`).
  * `public/storage` harus berupa **symlink** (`lrwxrwxrwx`) yang mengarah ke `storage/app/public`.
  * Di **Manage domain -> Apache & nginx Settings**, pastikan opsi **"Restrict the ability to follow symbolic links"** **tidak dicentang**, agar file di `/storage/...` tidak terkena `403 Forbidden`.
* **File yang Dilarang Masuk Git:**
  * `.env`, `/vendor`, `/node_modules`, `/public/build`, `/public/storage`, dan `/resources/img/Bahan web/` (berisi file `.tif` >100 MB yang ditolak GitHub serta file `log.txt` lokal).

---

## 2. Perawatan & Alur Update Rutin (Lokal -> GitHub -> Staging)

### A. Update Kode (PHP, Blade, Routes, CSS/JS)

1. **Di Komputer Lokal (`D:\PROJECT\intansejati-laravel`):**
   * Lakukan perubahan kode dan uji di lokal.
   * Jika ada perubahan pada file CSS, JS, atau class Tailwind di Blade, jalankan:
     ```powershell
     npm run build
     ```
   * Commit dan push ke GitHub (pastikan hanya perubahan kode yang masuk, bukan `.env` atau folder besar):
     ```powershell
     git status
     git add .
     git commit -m "Deskripsi singkat perubahan"
     git push origin main
     ```

2. **Di Server Staging (Plesk):**
   * **Ambil kode terbaru:** klik **Pull** pada Git/Laravel Toolkit di Plesk, atau jalankan di Terminal (`~/intansejati-laravel`):
     ```bash
     git pull origin main
     ```
   * **Jika `composer.json` / `composer.lock` berubah:** jalankan install/update lewat tab **Composer** di Plesk Laravel Toolkit.
   * **Jika ada file migration baru di `database/migrations/`:**
     ```bash
     /opt/plesk/php/8.3/bin/php artisan migrate --force
     ```
   * **Jika aset frontend (`resources/css`, `resources/js`, atau view Tailwind) berubah:**
     * Jalankan script `build` di tab **Node.js** Plesk Laravel Toolkit, **atau**
     * Zip isi `public/build/` dari lokal lalu upload dan extract ke `intansejati-laravel/public/build/` di File Manager Plesk (pastikan `manifest.json` berada di `public/build/manifest.json`).
   * **Bersihkan & perbarui cache Laravel:**
     ```bash
     /opt/plesk/php/8.3/bin/php artisan optimize:clear
     ```

### B. Update Konten & Media Sehari-hari
* Perubahan teks halaman, produk, artikel berita, galeri foto, dan menu navigasi dilakukan langsung melalui **Dashboard Admin website** di staging/produksi (tidak perlu melalui Git).
* File media yang diunggah lewat Dashboard Admin otomatis tersimpan di `storage/app/public/`.

### C. Backup & Keamanan Rutin
* Gunakan **Backup Manager** di Plesk untuk menjadwalkan backup otomatis (database + direktori proyek terutama `storage/app/public/`).
* Selalu buat backup manual sesaat sebelum menjalankan `migrate --force` atau perubahan besar.
* Pastikan `APP_DEBUG=false` di staging dan produksi agar error/stack trace tidak tampil ke pengunjung publik.

---

## 3. Panduan Deploy ke Produksi (`www.intansejati.co.id`)

Saat website di staging sudah disetujui untuk tayang ke domain utama, gunakan folder root proyek dan database yang **terpisah** dari staging agar environment tidak saling mengganggu.

### Langkah 1: Siapkan Domain Produksi di Plesk
1. Buka domain **`www.intansejati.co.id`** di Plesk.
2. Di **PHP Settings**: pilih **PHP 8.3** (atau **8.4**).
3. Di **Hosting Settings**:
   * Set **Document root** ke folder `public` milik proyek produksi (misal `intansejati-prod/public` atau `httpdocs/public`).
4. Di **Apache & nginx Settings**:
   * **Hilangkan centang** pada **"Restrict the ability to follow symbolic links"**.
5. Pastikan sertifikat **SSL/TLS (Let's Encrypt)** sudah aktif dan redirect HTTP -> HTTPS diaktifkan.

### Langkah 2: Clone Repository dari GitHub
1. Buka **Laravel Toolkit** pada domain `www.intansejati.co.id` -> pilih **Install from remote repository**.
2. Masukkan URL SSH: `git@github.com:it-intansejati/intansejati-laravel.git` (branch `main`).
3. Jika diminta SSH Public Key baru oleh Plesk, tambahkan ke GitHub (**Repository -> Settings -> Deploy keys -> Add deploy key**, centang read-only).
4. Setelah ter-clone, pastikan **Document root** di **Hosting Settings** tetap mengarah ke `<folder-proyek-produksi>/public` (tidak ganda menjadi `public/public`).

### Langkah 3: Siapkan Database Produksi
1. Buat database MySQL/MariaDB baru dan user-nya di menu **Databases** Plesk.
2. **Export** database dari staging (atau lokal) dalam format `.sql`:
   * Jika memakai **HeidiSQL**: pastikan opsi `Table(s)` mencentang **Drop** & **Create**, `Data` diset ke **Insert**, dan `Database(s)` (`Drop`/`Create`) tidak dicentang.
3. **Import** file `.sql` tersebut ke database produksi melalui **phpMyAdmin** di Plesk.
4. *(Opsional)* Periksa apakah ada URL internal di database (tabel `settings`, `pages`, `articles`, `redirects`, dll.) yang masih menulis `staging.intansejati.co.id` dan sesuaikan ke `www.intansejati.co.id`.

### Langkah 4: Konfigurasi `.env` Produksi
Edit file `.env` di root proyek produksi (via File Manager Plesk atau Terminal):
```env
APP_NAME="PT Intan Sejati"
APP_ENV=production
APP_KEY=base64:... # generate dengan php artisan key:generate jika masih kosong
APP_DEBUG=false
APP_URL=https://www.intansejati.co.id
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_db_produksi
DB_USERNAME=user_db_produksi
DB_PASSWORD=password_db_produksi

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
```
*(Lengkapi juga konfigurasi `MAIL_*` SMTP yang valid bila fitur notifikasi email RFQ/kontak diaktifkan).*

### Langkah 5: Upload Aset Frontend & Media
1. **Aset Vite (`public/build/`):**
   * Jalankan build lewat tab **Node.js** di Plesk, atau upload & extract `public/build/` dari staging/lokal ke `<folder-proyek-produksi>/public/build/`.
2. **Media Upload (`storage/app/public/`):**
   * Zip isi `storage/app/public/` dari staging (atau lokal), lalu upload & extract ke `<folder-proyek-produksi>/storage/app/public/`.
3. **Set Permission Media** di Terminal Plesk:
   ```bash
   chmod 755 storage storage/app storage/app/public
   find storage/app/public -type d -exec chmod 755 {} \;
   find storage/app/public -type f -exec chmod 644 {} \;
   ```

### Langkah 6: Finalisasi via Terminal Plesk
Masuk ke folder root proyek produksi di Terminal Plesk, lalu jalankan:
```bash
# Jika APP_KEY di .env masih kosong:
/opt/plesk/php/8.3/bin/php artisan key:generate

# Buat folder target jika belum ada & pasang symlink storage:
mkdir -p storage/app/public
rm -rf public/storage
/opt/plesk/php/8.3/bin/php artisan storage:link

# Verifikasi symlink (harus diawali huruf 'l' -> storage/app/public):
ls -ld public/storage

# Pastikan migrasi terbaru sudah terpasang & optimalkan cache:
/opt/plesk/php/8.3/bin/php artisan migrate --force
/opt/plesk/php/8.3/bin/php artisan optimize
```

### Langkah 7: Verifikasi Pasca-Deploy (`www.intansejati.co.id`)
1. Buka `https://www.intansejati.co.id` dan lakukan hard refresh (`Ctrl + F5`).
2. Tekan **F12 -> Console & Network**, pastikan tidak ada status `403`, `404`, atau `500` pada file CSS/JS `/build/...` maupun gambar `/storage/media/...`.
3. Uji halaman utama, halaman profil, katalog produk, manufaktur, berita, galeri, form kontak/RFQ, dan login Dashboard Admin.
4. Aktifkan indeksing mesin pencari (`seo_allow_indexing`) di menu Settings jika sudah siap dipublikasikan ke Google.

---

## 4. Troubleshooting Cepat di Plesk

| Gejala / Error | Penyebab | Solusi |
| :--- | :--- | :--- |
| Tampilan web berantakan (tanpa CSS) | `public/build/` belum ada atau `APP_URL` bukan `https://...` | Pastikan `public/build/manifest.json` ada dan `APP_URL` di `.env` pakai `https://`, lalu `php artisan optimize:clear`. |
| Gambar `/storage/...` error `403 Forbidden` | Plesk memblokir symlink atau permission folder `storage/app/public` kurang tepat | Hilangkan centang **"Restrict the ability to follow symbolic links"** di *Apache & nginx Settings*; jalankan `chmod 755` untuk folder dan `644` untuk file di `storage/app/public`. |
| `storage:link` error `No such file or directory` atau `public/storage` jadi folder biasa | `storage/app/public` belum ada atau `public/storage` sudah terlanjur jadi folder biasa | Jalankan `mkdir -p storage/app/public && rm -rf public/storage`, lalu jalankan ulang `artisan storage:link`. |
| Terminal error PHP version `8.2.28` (`>= 8.3.0 required`) | CLI `php` default di server menunjuk ke PHP 8.2 | Gunakan path lengkap: `/opt/plesk/php/8.3/bin/php artisan ...` |
| `npm: command not found` di Terminal | Terminal berjalan di `chrootsh` | Gunakan tab **Node.js** di Plesk Laravel Toolkit atau build di lokal lalu upload `public/build/`. |
| Plesk Laravel Toolkit menampilkan `The file ".env" does not exist` padahal `.env` ada | Path aplikasi di Laravel Toolkit masih menunjuk ke direktori lama | Buka menu **Laravel** di sidebar kiri Plesk -> klik **Scan** agar Plesk mendeteksi path baru. |
| `git push` ditolak GitHub (`GH001: Large files detected`) | File `.tif` / aset mentah besar ikut ter-commit | Pastikan `/resources/img/Bahan web/` ada di `.gitignore` dan tidak ikut di-commit. |
