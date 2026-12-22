# Laporan UAS Praktikum Pemrograman Web (INF11197)

**Penanda Paket:** Paket A — Reservasi Ruang Kampus  
**Program Studi:** Teknik Informatika, FTTK — Universitas Maritim Raja Ali Haji  
**Identitas Peserta:** `[Nama Lengkap]` — NIM `2401020015`  
**Semester / Bobot:** V / 1 SKS  

---

## 1. Pemetaan MVC & Berkas yang Diubah/Dibuat

Alur aplikasi mengikuti pola Laravel MVC: `route` → `controller` → `model` → `Blade view`.

| Lapisan | Berkas | Fungsi / Peran Utama |
| :--- | :--- | :--- |
| **Route** | `routes/web.php` | Mendefinisikan route publik `/login`, `/logout`, serta 6 route `/permintaan` di dalam middleware `auth` dan `can:kelola-permintaan` untuk aksi `putusan`. |
| **Auth / Gate** | `app/Http/Controllers/Auth/LoginController.php`, `app/Providers/AppServiceProvider.php` | Mengarahkan login sukses ke `permintaan.index` dan mendefinisikan Gate `kelola-permintaan` khusus role `admin`. |
| **Controller** | `app/Http/Controllers/PermintaanController.php` | `index` (filter per akun/semua untuk admin), `create`/`store` (validasi + penetapan `kode`, `user_id`, `status` di server), `show` (cek pemilik/admin), `batal` (khusus pemilik & status `menunggu`), `putusan` (khusus admin & status `menunggu`). |
| **Model** | `app/Models/User.php`, `app/Models/Ruang.php`, `app/Models/Permintaan.php` | `User hasMany Permintaan` (+ `isAdmin()`); `Ruang hasMany Permintaan`; `Permintaan belongsTo User & Ruang` (+ helper `kodeBerikutnya()`, `isMenunggu()`, `isFinal()`). |
| **Database** | `database/migrations/2026_12_22_000001_create_ruangs_table.php`, `database/migrations/2026_12_22_000002_create_permintaans_table.php`, `database/seeders/*` | Skema `ruangs` & `permintaans` serta data awal 3 akun uji (`admin`, `pemohon_1`, `pemohon_2` dengan password hash), 2 ruang (`RG01`, `RG02`), dan 2 permintaan awal (`RS01`, `RS02`). |
| **Blade Views** | `resources/views/permintaan/{index,create,show}.blade.php`, `resources/views/welcome.blade.php` | Form ber-CSRF (`@csrf`), tampilan HTML sederhana tanpa CSS, dan output teks aman (`{{ ... }}`) untuk mencegah XSS. |

> Berkas praktikum sebelumnya (`BukuController`, `Buku`, `Kategori`, migrasi/seeder `bukus`/`kategoris`, view `buku/*`, SQL lama, dan tes modul lama) telah dihapus agar repository fokus pada Paket A.

---

## 2. Tabel Hasil Pengujian (6 Skenario Wajib + Keamanan)

Pengujian otomatis dijalankan menggunakan Pest (`php artisan test tests/Feature/UasPaketAPermintaanTest.php`).  
**Hasil:** `8 passed, 57 assertions (623 ms)`.

| No | Skenario Uji | Langkah | Hasil yang Diharapkan | Hasil Aktual | Status |
| :--: | :--- | :--- | :--- | :--- | :--: |
| 1 | Alur normal pembuatan permintaan | `pemohon_1` mengirim permintaan `RG02 — Ruang Seminar` dengan catatan `"Rapat kelompok riset"` (disertai field palsu `user_id` & `status`). | Tersimpan `RS03` berstatus `menunggu`, `user_id` milik `pemohon_1`; tampil di daftar pribadi tanpa `RS02`. | `RS03` tersimpan dengan `user_id = pemohon_1`, `status = menunggu`; daftar pribadi hanya memuat `RS01` & `RS03`. | **LULUS** |
| 2 | Keputusan admin | `admin` melihat `RS01` & `RS02`, menyetujui `RS01` dan menolak `RS02` dengan catatan keputusan. | Status berubah menjadi `disetujui` dan `ditolak`; `catatan_admin` tersimpan dan terlihat sesuai hak akses. | `RS01` → `disetujui` (`"Silakan gunakan lab sesuai jadwal."`), `RS02` → `ditolak` (`"Ruang seminar sedang direnovasi."`). | **LULUS** |
| 3 | Akses milik orang lain | `pemohon_1` membuka detail `RS02` milik `pemohon_2`. | Ditolak oleh server (`403`); detail orang lain tidak bocor. | Server mengembalikan HTTP `403 Forbidden`. | **LULUS** |
| 4 | Aksi admin oleh pemohon | `pemohon_1` mengirim langsung `PATCH /permintaan/{RS01}/putusan`. | Ditolak oleh server (`403`); status tidak berubah. | Server mengembalikan HTTP `403 Forbidden`; status `RS01` tetap `menunggu`. | **LULUS** |
| 5 | Validasi input | Kirim `ruang_id = 9999` (tidak ada) dan `catatan = ""` (kosong). | Validasi menolak; tidak ada permintaan baru tersimpan. | Redirect kembali dengan error validasi `ruang_id` & `catatan`; jumlah data tetap. | **LULUS** |
| 6 | Pembatalan & larangan putusan ulang | `pemohon_1` membatalkan `RS03` (`menunggu`); `pemohon_2` mencoba membatalkan `RS03`; `admin` mencoba memutuskan ulang `RS01` yang sudah `disetujui`. | Pembatalan milik sendiri berhasil (`dibatalkan`); pembatalan oleh orang lain ditolak (`403`); putusan ulang ditolak dan status final tidak berubah. | `RS03` → `dibatalkan`; `pemohon_2` → `403`; putusan ulang `RS01` ditolak dengan error `status`, tetap `disetujui`. | **LULUS** |
| 7 | Keamanan output XSS | `pemohon_1` mengirim catatan `<script>alert("xss")</script>` lalu membuka detail. | Tampil sebagai teks aman tanpa mengeksekusi skrip. | HTML mentah tidak ada; output di-escape dengan Blade `{{ ... }}`. | **LULUS** |
| 8 | Autentikasi & redirect | Guest membuka `/permintaan`, lalu login sebagai `pemohon_1`. | Guest diarahkan ke `/login`; login sukses mengarah ke `/permintaan`. | Redirect `/login` → login sukses → redirect `/permintaan`. | **LULUS** |

---

## 3. Analisis Satu Bug & Perbaikannya

- **Bug yang ditemukan:** Kolom `role` pada tabel `users` belum terdaftar di atribut `Fillable` model `app/Models/User.php`, dan redirect pasca-login pada `LoginController.php` masih mengarah ke `route('buku.index')` (route yang sudah dihapus).
- **Dampak:** Saat seeding akun `admin`, `pemohon_1`, dan `pemohon_2`, nilai `role` berisiko terabaikan oleh mass-assignment sehingga semua akun kembali ke role default. Selain itu, login berhasil akan menimbulkan `RouteNotFoundException` karena route `buku.index` tidak lagi tersedia.
- **Perbaikan:**
  1. Menambahkan `'role'` ke `#[Fillable(['name', 'email', 'password', 'role', 'current_team_id'])]` serta helper `isAdmin()` di `app/Models/User.php`.
  2. Mengubah redirect pada `LoginController::login()` menjadi `redirect()->intended(route('permintaan.index'))`.
- **Hasil uji ulang:** `php artisan migrate:fresh --seed` mengisi ketiga akun dengan role yang benar (`admin`, `pemohon`, `pemohon`), dan `test_guest_diarahkan_ke_login_dan_login_mengarah_ke_permintaan` lulus.

---

## 4. Tangkapan Layar Pengujian (Bukti Layar Asli)

Silakan ambil tangkapan layar asli dari `http://127.0.0.1:8000` pada browser Anda untuk memenuhi ketentuan **"bukti layar harus berasal dari aplikasi sendiri"**:

| No | Bukti Layar yang Diperlukan | URL / Akun | File Screenshot |
| :--: | :--- | :--- | :--- |
| 1 | Halaman Login & Daftar pribadi `pemohon_1` (`RS01`, `RS03`, tanpa `RS02`) | `http://127.0.0.1:8000/login` → `pemohon1@kampus.test` | `_[sisipkan screenshot 1]_` |
| 2 | Dasbor `admin` menampilkan semua permintaan (`RS01`, `RS02`, `RS03`) | `admin@kampus.test` → `/permintaan` | `_[sisipkan screenshot 2]_` |
| 3 | Detail `RS01` (`disetujui`) & `RS02` (`ditolak`) beserta catatan admin | `admin@kampus.test` → `/permintaan/1`, `/permintaan/2` | `_[sisipkan screenshot 3]_` |
| 4 | Penolakan akses detail `RS02` milik `pemohon_2` (`403 Forbidden`) | `pemohon1@kampus.test` → `/permintaan/2` | `_[sisipkan screenshot 4]_` |
| 5 | Error validasi form (ruang tidak dipilih / catatan kosong) | `pemohon1@kampus.test` → `/permintaan/create` | `_[sisipkan screenshot 5]_` |
| 6 | Detail `RS03` setelah dibatalkan (`dibatalkan`) / uji XSS teks aman | `pemohon1@kampus.test` → `/permintaan/3` | `_[sisipkan screenshot 6]_` |

---

## 5. Cara Menjalankan Aplikasi Secara Lokal

```bash
# 1. Jalankan migrasi dan seeder data awal Paket A
php artisan migrate:fresh --seed

# 2. Jalankan pengujian otomatis (opsional untuk verifikasi)
php artisan test tests/Feature/UasPaketAPermintaanTest.php

# 3. Jalankan server lokal
php artisan serve
```

Akses aplikasi di `http://127.0.0.1:8000/login` menggunakan akun uji (password semua akun: `password`):
- **Admin:** `admin@kampus.test`
- **Pemohon 1:** `pemohon1@kampus.test`
- **Pemohon 2:** `pemohon2@kampus.test`
