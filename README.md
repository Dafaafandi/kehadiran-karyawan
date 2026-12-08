# Aplikasi Absensi Karyawan Outsourcing (OS)

Aplikasi web absensi sederhana untuk karyawan outsourcing (OS) berbasis **Laravel 12** dan **Tailwind CSS v4** untuk mencatat kehadiran harian berdasarkan lokasi penempatan (**site**).

Demo live: `https://abidafaaa.infinityfree.me`

## Fitur Utama

1. **Data Karyawan & Site Penempatan (`/karyawan`)**
   - Memuat ID karyawan, nama lengkap, jabatan, dan lokasi penempatan/site.
   - Data awal (*seeder*) menyediakan 8 karyawan fiktif (`OS-001`–`OS-008`) pada 2 site (`SITE-JKT` Menara Sudirman Jakarta & `SITE-SBY` Kawasan Industri Rungkut Surabaya).
   - Dilengkapi pencarian, filter site, tambah karyawan baru, edit/pindah site, serta tambah site.

2. **Absen Masuk & Absen Pulang (`/`)**
   - Karyawan dapat dipilih dari daftar (*dropdown* dengan filter per site atau tombol **Pilih** di daftar kehadiran hari ini).
   - Tanggal dan waktu tercatat otomatis oleh server menggunakan zona waktu `Asia/Jakarta` (WIB).

3. **Validasi Absensi**
   - Mencegah absen masuk lebih dari 1 kali pada hari yang sama.
   - Mencegah absen pulang sebelum absen masuk.
   - Mencegah absen pulang lebih dari 1 kali pada hari yang sama.

4. **Riwayat & Rekap Absensi (`/riwayat`)**
   - Menampilkan nama, ID karyawan, site, tanggal, jam masuk, jam pulang, durasi kerja, dan status.
   - Filter berdasarkan rentang tanggal, preset cepat (`Hari Ini`, `7 Hari Terakhir`, `Bulan Ini`), site, status, serta pencarian nama/ID.
   - Ringkasan rekap per site, rekap per karyawan, dan fitur **Export CSV** (`/riwayat/export`).

5. **Tampilan Responsif**
   - Menyesuaikan tampilan desktop (tabel terstruktur) maupun ponsel (kartu ringkas dan navigasi mobile).

## Menjalankan di Komputer Lokal (XAMPP / MySQL)

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database di `.env` (misalnya MySQL XAMPP dengan database `absensi_karyawan`), lalu jalankan:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Jalankan pengujian otomatis:

```bash
php artisan test
```

## Opsi Deploy Gratis

- **InfinityFree (Shared Hosting PHP + MySQL):** Upload project tanpa `node_modules` dan `.git` (gunakan `composer install --no-dev` serta `npm run build` di lokal) ke dalam folder `htdocs/`, arahkan trafik ke `public/` melalui `.htaccess`, dan import database MySQL lewat phpMyAdmin.
- **Render / Koyeb + Neon (PostgreSQL Free):** Alternatif berbasis container dengan database PostgreSQL gratis dari Neon.tech apabila membutuhkan deployment otomatis dari GitHub.
