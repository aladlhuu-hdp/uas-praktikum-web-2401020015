# Sistem Reservasi Ruang Kampus

Aplikasi reservasi ruang kampus berbasis Laravel untuk mengelola pengajuan penggunaan ruangan oleh mahasiswa serta proses persetujuan oleh administrator.

## Identitas

- **Nama:** Al Adlhu Sodri Niwrad
- **NIM:** 2401020015
- **Mata Kuliah:** Praktikum Pemrograman Web (INF11197)
- **Paket UAS:** Paket A — Reservasi Ruang Kampus

## Fitur

- Autentikasi pengguna.
- Pengajuan reservasi ruang kampus.
- Validasi data pengajuan.
- Persetujuan dan penolakan pengajuan oleh administrator.
- Pembatasan akses berdasarkan role pengguna.
- Pembatasan akses terhadap pengajuan milik pengguna lain.
- Pembatalan pengajuan.
- Pencegahan keputusan berulang terhadap pengajuan.
- Proteksi output untuk mencegah XSS.

## Teknologi

- PHP
- Laravel
- MariaDB / MySQL
- Blade Template
- PHPUnit

## Instalasi dan Menjalankan Aplikasi

1. Instal dependensi:

   ```bash
   composer install
   ```
2. Salin file konfigurasi:

   ```bash
   cp .env.example .env
   ```
3. Atur konfigurasi database pada `.env`.
4. Generate application key:

   ```bash
   php artisan key:generate
   ```
5. Jalankan migrasi dan seeder:

   ```bash
   php artisan migrate:fresh --seed
   ```
6. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```
7. Buka aplikasi melalui `http://127.0.0.1:8000`.

## Akun Pengujian

| Role    | Email                | Password |
| ------- | -------------------- | -------- |
| Admin   | admin@kampus.test    | password |
| Pemohon | pemohon1@kampus.test | password |
| Pemohon | pemohon2@kampus.test | password |

## Pengujian

Jalankan pengujian menggunakan perintah:

```bash
php artisan test tests/Feature/UasPaketAPermintaanTest.php
```

Hasil pengujian terakhir:

- **8 tests passed**
- **57 assertions**
- Seluruh skenario pengujian berhasil.

## Catatan

File `.env` tidak disertakan dalam repository. Gunakan `.env.example` sebagai acuan konfigurasi lingkungan lokal.
