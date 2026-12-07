# Aplikasi Absensi Karyawan Outsourcing (OS) — Laravel

Aplikasi web absensi karyawan outsourcing (OS) berbasis **Laravel 12** untuk mencatat kehadiran harian berdasarkan lokasi penempatan (**site**). Dirancang responsif untuk penggunaan di komputer maupun ponsel.

---

## Fitur Utama

1. **Data Karyawan & Site Penempatan (`/karyawan`)**
   - Memuat **ID Karyawan**, **Nama Lengkap**, **Jabatan**, dan **Lokasi Penempatan / Site**.
   - Tersedia fitur filter berdasarkan site, pencarian karyawan, tambah karyawan baru, edit data/pindah site, serta tambah lokasi site baru.
   - Dilengkapi data awal (*seeder*): **8 karyawan fiktif** yang tersebar pada **2 site**:
     - `SITE-JKT` — **Menara Sudirman (Jakarta)** (`OS-001` s/d `OS-004`)
     - `SITE-SBY` — **Kawasan Industri Rungkut (Surabaya)** (`OS-005` s/d `OS-008`)

2. **Absen Masuk & Absen Pulang (`/`)**
   - Karyawan dapat dipilih dari daftar (*dropdown* dengan filter cepat per site, atau tombol **Pilih** dari papan kehadiran hari ini).
   - Tanggal dan waktu dicatat **otomatis oleh server** menggunakan zona waktu `Asia/Jakarta` (WIB).
   - Menampilkan jam WIB real-time dan pratinjau status absensi karyawan yang dipilih.

3. **Validasi Absensi Ketat (Backend & Database)**
   - Mencegah **absen masuk lebih dari 1 kali** pada hari yang sama.
   - Mencegah **absen pulang sebelum absen masuk** pada hari tersebut.
   - Mencegah **absen pulang lebih dari 1 kali** pada hari yang sama.
   - Diperkuat constraint unik database `(employee_id, attendance_date)` serta transaksi database (`lockForUpdate`).

4. **Riwayat & Rekap Absensi (`/riwayat`)**
   - Menampilkan **Nama**, **ID Karyawan**, **Site**, **Tanggal**, **Jam Masuk**, **Jam Pulang**, **Durasi Kerja**, dan **Status**.
   - Filter berdasarkan **rentang tanggal** (`Dari Tanggal` & `Sampai Tanggal`), tombol cepat (`Hari Ini`, `7 Hari Terakhir`, `Bulan Ini`), **Site**, **Status** (`Hadir Lengkap` / `Belum Pulang`), dan pencarian nama/ID.
   - Ringkasan **Rekap per Site** dan **Rekapitulasi per Karyawan** (total hari hadir, lengkap, belum pulang, akumulasi jam kerja).
   - Fitur **Export CSV** (`/riwayat/export`) sesuai filter aktif.

5. **Tampilan Responsif**
   - Dibangun dengan **Tailwind CSS v4** (mode tabel terstruktur di desktop, kartu ringkas di ponsel, navigasi 1-ketuk di mobile).

---

## Menjalankan di Komputer Lokal

### Prasyarat
- PHP `>= 8.2` (ekstensi `pdo_sqlite` / `pdo_mysql` / `pdo_pgsql`, `mbstring`, `openssl`, `intl`, `zip`)
- Composer
- Node.js & npm (opsional jika ingin mengubah tampilan/aset Vite; aset hasil build sudah siap dikompilasi)

### Langkah Instalasi Lokal

```bash
# 1. Install dependensi PHP
composer install

# 2. Salin file environment (jika belum ada .env)
cp .env.example .env

# 3. Generate application key
php artisan key:generate

# 4. Buat file database SQLite (jika memakai SQLite default)
touch database/database.sqlite

# 5. Jalankan migrasi dan seeder data awal (2 site, 8 karyawan, contoh riwayat 3 hari lalu)
php artisan migrate --seed

# 6. Install & build aset frontend
npm install
npm run build

# 7. Jalankan server lokal
php artisan serve
```

Buka browser dan kunjungi `http://127.0.0.1:8000`.

### Menjalankan Pengujian Otomatis

```bash
php artisan test
```

---

## Cara Deploy Gratis (Free Tier)

Aplikasi ini sudah dilengkapi `Dockerfile`, `docker/start.sh`, `.dockerignore`, dan `render.yaml` agar langsung siap di-deploy ke layanan cloud gratis.

> **Catatan Penting Arsitektur Free Tier:**
> Platform container gratis seperti Render dan Koyeb menggunakan *ephemeral filesystem* (file lokal terhapus saat container restart/tidur). Karena itu, untuk deployment cloud gratis yang datanya **permanen**, gunakan **PostgreSQL/MySQL eksternal gratis** (jangan memakai file SQLite lokal di dalam container).

---

### Opsi 1 (Paling Direkomendasikan): Render (Free Web Service) + Neon (Free PostgreSQL Permanen)

Kombinasi ini **100% gratis tanpa kartu kredit** dan database Anda tidak kedaluwarsa dalam 30 hari (berbeda dengan Render PostgreSQL Free yang otomatis expired setelah 30 hari).

#### Langkah 1: Push Project ke GitHub
1. Buat repository baru di GitHub (public/private).
2. Push seluruh kode project ini ke GitHub:
   ```bash
   git init
   git add .
   git commit -m "Initial commit: Aplikasi Absensi Karyawan OS"
   git branch -M main
   git remote add origin https://github.com/USERNAME/REPO-ANDA.git
   git push -u origin main
   ```

#### Langkah 2: Buat Database PostgreSQL Gratis di Neon
1. Daftar/login gratis di [neon.tech](https://neon.tech) (tanpa kartu kredit).
2. Buat project baru (pilih region terdekat seperti **AWS Singapore / ap-southeast-1**).
3. Salin **Connection String** PostgreSQL yang diberikan (formatnya seperti `postgresql://user:password@ep-xxxx.ap-southeast-1.aws.neon.tech/neondb?sslmode=require`).

#### Langkah 3: Deploy ke Render
1. Daftar/login gratis di [render.com](https://render.com) menggunakan akun GitHub Anda.
2. Klik **New +** -> **Web Service** (atau gunakan **Blueprint** karena file `render.yaml` sudah tersedia di repo ini).
3. Hubungkan repository GitHub Anda, lalu pastikan pengaturannya:
   - **Language / Runtime**: `Docker` (Render otomatis mendeteksi `Dockerfile` di root repo).
   - **Instance Type**: `Free` (\$0/month).
   - **Health Check Path**: `/up`.
4. Tambahkan **Environment Variables** berikut pada dashboard Render:
   | Key | Value |
   | --- | --- |
   | `APP_NAME` | `Absensi OS` |
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_KEY` | *(hasil dari `php artisan key:generate --show` di lokal, atau klik Generate di Blueprint)* |
   | `APP_URL` | `https://NAMA-SERVICE-ANDA.onrender.com` |
   | `APP_TIMEZONE` | `Asia/Jakarta` |
   | `APP_LOCALE` | `id` |
   | `DB_CONNECTION` | `pgsql` |
   | `DB_URL` | *(tempel Connection String dari Neon.tech)* |
   | `DB_SSLMODE` | `require` |
   | `SESSION_DRIVER` | `database` |
   | `CACHE_STORE` | `database` |
   | `LOG_CHANNEL` | `stderr` |
5. Klik **Deploy Web Service**.
   Saat container pertama kali menyala, skrip `docker/start.sh` otomatis menjalankan `php artisan migrate --force` dan `php artisan app:seed-if-empty` untuk mengisi 2 site, 8 karyawan OS, serta contoh riwayat absensi.

*Catatan Free Tier Render:* Jika tidak ada trafik selama **15 menit**, layanan free akan *sleep* dan membutuhkan sekitar 30–60 detik (*cold start*) saat pertama kali diakses kembali.

---

### Opsi 2 (Alternatif Gratis): Koyeb (Free Nano Service) + Neon / Aiven / TiDB Cloud

1. Daftar gratis di [koyeb.com](https://www.koyeb.com) (tersedia 1 *Free Web Service* tanpa kartu kredit).
2. Pilih **Create Service** -> **GitHub** -> pilih repo Anda.
3. Pada bagian **Builder**, pilih **Dockerfile** (otomatis menggunakan `Dockerfile` di repo).
4. Pilih instance **Free (0.1 vCPU / 512 MB RAM)** dan pasang Environment Variables yang sama seperti tabel pada Opsi 1 (bisa memakai PostgreSQL gratis dari **Neon.tech** atau **Aiven**, maupun MySQL-compatible gratis dari **TiDB Cloud Starter** dengan `DB_CONNECTION=mysql`).
5. Expose port **8000** (atau biarkan Koyeb menyuntikkan variabel `PORT`, yang otomatis ditangani oleh `docker/start.sh`).

---

### Opsi 3 (Tanpa Docker — Shared Hosting PHP Gratis): Serv00.com / InfinityFree

Jika Anda ingin mengunggah Laravel ke shared hosting PHP gratis tradisional (seperti **Serv00.com** atau **InfinityFree**) menggunakan database MySQL bawaan hosting:

1. Di komputer lokal, jalankan:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm install && npm run build
   ```
   Pastikan folder `vendor/` dan `public/build/` ikut terunggah karena shared hosting gratis umumnya tidak memiliki Node.js untuk build Vite.
2. Buat database MySQL melalui panel hosting, lalu atur `.env` di server dengan `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
3. Arahkan *Document Root* domain ke folder `/public` (atau gunakan file `.htaccess` di root hosting untuk meneruskan request ke `public/`).
4. Import struktur database atau jalankan `php artisan migrate --seed` (pada Serv00 tersedia akses SSH sehingga perintah Artisan dapat dijalankan langsung).

---

### Ringkasan Perbandingan Platform Populer

| Platform | Status Gratis | Cocok untuk Laravel Ini? | Catatan |
| --- | --- | --- | --- |
| **Render + Neon** | Gratis permanen | Sangat Cocok | Butuh `Dockerfile` (sudah tersedia). Ada *cold start* jika idle 15 menit. |
| **Koyeb + Neon/TiDB** | Gratis permanen (1 service) | Sangat Cocok | Mendukung `Dockerfile` dari GitHub tanpa kartu kredit. |
| **Serv00 / InfinityFree** | Gratis permanen | Cocok | Hosting PHP + MySQL tradisional tanpa Docker. |
| **Railway** | Trial kredit (\$5) lalu berbayar | Kurang cocok untuk gratis permanen | Kredit gratis habis setelah masa trial/pemakaian. |
| **Vercel** | Gratis untuk frontend/serverless | Tidak disarankan | Arsitektur serverless stateless; tidak cocok untuk Laravel standar tanpa refactor besar. |
