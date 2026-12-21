# Laporan Hasil Praktik — Modul 13: Perencanaan Praktik Aplikasi Terintegrasi

## 1. Identitas
- **Mata Kuliah**: Praktikum Pemrograman Web (INF11197)
- **Modul**: 13 — Perencanaan Praktik Aplikasi Terintegrasi
- **Fokus**: Perancangan kebutuhan, hak akses, skema data, alur MVC, wireframe, backlog, dan kriteria penerimaan (tanpa penambahan kode fitur baru).

---

## 2. Tujuan dan Kebutuhan Pengguna

### Kasus: Katalog Buku Laboratorium
Petugas laboratorium (`admin`) bertugas mengelola katalog buku, sedangkan mahasiswa (`pembaca`) hanya perlu menemukan buku berdasarkan judul atau kategori tanpa mengubah data. Aplikasi awal dari Modul 12 sudah menyediakan autentikasi (login/logout), dua peran (`admin` dan `pembaca`), serta CRUD buku dan kategori. Penambahan yang direncanakan untuk Modul 14 adalah filter `GET /buku` berdasarkan kata kunci judul (`cari`) dan kategori (`kategori_id`).

| Pengguna | Masalah | Kebutuhan Terukur |
| :--- | :--- | :--- |
| **Admin** | Daftar buku sulit ditelusuri saat jumlah data bertambah. | Dapat mencari judul (`cari`) dan memfilter kategori (`kategori_id`), serta tetap dapat menambah, mengubah, dan menghapus buku. |
| **Pembaca** | Tidak cepat menemukan buku yang dibutuhkan. | Dapat mencari judul dan memfilter kategori tanpa akses ke fungsi tulis (tambah/ubah/hapus). |

---

## 3. Perangkat dan Data Awal (Baseline Modul 12)
- **Framework**: Laravel (PHP) dengan arsitektur MVC dan Blade template (HTML biasa tanpa CSS).
- **Tabel**: `users`, `kategoris`, `bukus`.
- **Route Awal** ([routes/web.php](file:///home/aladlhusodriniwrad/praktikum-web-2401020015/routes/web.php)):
  - `GET /login`, `POST /login`, `POST /logout`
  - `GET /buku` (`auth`) → `BukuController@index`
  - `GET /buku/create`, `POST /buku`, `GET /buku/{buku}/edit`, `PUT /buku/{buku}`, `DELETE /buku/{buku}` (`auth`, `can:kelola-buku`)

---

## 4. Matriks Fitur dan Hak Akses

| Fitur | Admin | Pembaca | Kriteria Penerimaan |
| :--- | :---: | :---: | :--- |
| Login / Logout | Ya | Ya | Password ter-hash; logout mengakhiri sesi pengguna. |
| Daftar dan Cari (`GET /buku?cari=...`) | Ya | Ya | `GET /buku?cari=Laravel` menampilkan hanya `BK002`. |
| Filter Kategori (`GET /buku?kategori_id=...`) | Ya | Ya | Memilih kategori `Pemrograman` menampilkan `BK001` dan `BK002`. |
| Tambah / Ubah / Hapus Buku | Ya | Tidak | Pembaca mendapat respons `403 Forbidden` meskipun mengakses URL tulis secara langsung (mis. `/buku/create`). |

**Batasan**:
- Menggunakan HTML dan kontrol browser standar tanpa CSS.
- Satu aplikasi dan satu repository individu dilanjutkan dari Modul 12.
- Tidak menambah fitur peminjaman atau tabel baru di luar `users`, `kategoris`, dan `bukus`.

---

## 5. Skema Basis Data (Tiga Tabel)

| Entitas | Atribut Pokok | Relasi / Aturan Integritas |
| :--- | :--- | :--- |
| `users` | `id`, `name`, `email`, `password`, `role` | `email` unik; `role` bernilai `admin` atau `pembaca`. |
| `kategoris` | `id`, `nama` | `nama` kategori unik; satu kategori memiliki banyak buku (`1:N`). |
| `bukus` | `id`, `kode`, `judul`, `kategori_id` | `kode` unik; `kategori_id` adalah Foreign Key ke `kategoris.id`. |

---

## 6. Alur MVC yang Direncanakan (Modul 14)

| Langkah | Komponen | Hasil |
| :--- | :--- | :--- |
| 1. Pembaca memasukkan `cari=Laravel` | `GET /buku` → `BukuController@index` | Parameter query `cari` (maks. 100 karakter) dan `kategori_id` (opsional, valid di tabel `kategoris`) divalidasi. |
| 2. Filter data | Model `Buku` dengan relasi `Kategori` | Query Eloquent memfilter judul/kategori; hanya `BK002` yang ditemukan. |
| 3. Sajikan daftar | `resources/views/buku/index.blade.php` | Tabel menampilkan satu baris (`BK002`) tanpa kolom Aksi untuk `pembaca`. |
| 4. Pembaca mencoba `/buku/create` | Middleware `auth` → `can:kelola-buku` | Ditolak dengan status `403` sebelum masuk ke controller CRUD. |

---

## 7. Wireframe Rancangan Tampilan (HTML Sederhana)
> **Catatan**: Berikut adalah rancangan tata letak untuk Modul 14, bukan tangkapan layar hasil program yang sudah dijalankan pada Modul 13.

### Tampilan Pembaca (`GET /buku?cari=Laravel`)
```text
Katalog Buku Laboratorium
Login sebagai: Mahasiswa (pembaca) | [Logout]

Cari Judul: [ Laravel          ]  Kategori: [ Semua Kategori v ]  [Cari] [Reset]

+-------+----------------------------+-------------+
| Kode  | Judul                      | Kategori    |
+-------+----------------------------+-------------+
| BK002 | Pemrograman Web Laravel    | Pemrograman |
+-------+----------------------------+-------------+
```

### Tampilan Admin (`GET /buku`)
```text
Katalog Buku Laboratorium
Login sebagai: Petugas Lab (admin) | [Logout]

[+ Tambah Buku]

Cari Judul: [                  ]  Kategori: [ Semua Kategori v ]  [Cari] [Reset]

+-------+----------------------------+-------------+---------------+
| Kode  | Judul                      | Kategori    | Aksi          |
+-------+----------------------------+-------------+---------------+
| BK001 | Algoritma & Struktur Data  | Pemrograman | [Edit][Hapus] |
| BK002 | Pemrograman Web Laravel    | Pemrograman | [Edit][Hapus] |
+-------+----------------------------+-------------+---------------+
```

---

## 8. Backlog Praktik Individu (Acuan Modul 14)

| Urutan | Langkah Praktik Modul 14 | Bukti Selesai |
| :---: | :--- | :--- |
| 1 | Validasi input `cari` (≤100 karakter) dan `kategori_id` yang ada di tabel `kategoris`. | Input tidak valid ditolak; input valid diterima. |
| 2 | `BukuController@index` memfilter data menggunakan Eloquent (`when` / `where` + relasi `kategori`). | `GET /buku?cari=Laravel` hanya mengembalikan `BK002`. |
| 3 | Blade `resources/views/buku/index.blade.php` menampilkan form filter dan tetap membedakan peran. | `Admin` melihat kolom Aksi, `Pembaca` tidak. |
| 4 | Uji CRUD admin, larangan `403` pembaca, dan relasi kategori. | Matriks uji terisi dan seluruh skenario lulus. |
| 5 | Commit perubahan pada branch `praktik/filter-buku` dan susun laporan. | Riwayat Git dan bukti tangkapan layar browser asli. |

---

## 9. Kriteria Penerimaan (Acceptance Criteria)

1. **Pencarian Pembaca**: Diberikan akun `pembaca` serta data `BK001` dan `BK002`; ketika mengakses `GET /buku?cari=Laravel`; maka hanya `BK002` yang tampil dan tidak ada kolom Aksi.
2. **Filter Kategori**: Diberikan akun `pembaca` dan kategori `Pemrograman`; ketika mengakses `GET /buku?kategori_id=<id_pemrograman>`; maka hanya buku berkategori `Pemrograman` (`BK001`, `BK002`) yang tampil.
3. **Pencarian Admin**: Diberikan akun `admin`; ketika mengakses `GET /buku?cari=Laravel`; maka hanya `BK002` yang tampil dan kolom Aksi (`Edit`, `Hapus`) tetap tersedia.
4. **Input Kosong / Reset**: Diberikan akun `admin` atau `pembaca`; ketika mengakses `GET /buku` tanpa parameter atau dengan `cari=` kosong; maka seluruh daftar buku tampil normal.
5. **Proteksi URL Tulis**: Diberikan akun `pembaca`; ketika mengakses `GET /buku/create` atau mengirim `POST /buku`; maka sistem mengembalikan HTTP `403 Forbidden`.

---

## 10. Catatan Konsultasi, Revisi Rancangan, dan Repository
- **Hasil Konsultasi**: *(Diisi setelah konsultasi rancangan dengan dosen)*
- **Revisi Rancangan**: *(Catat minimal satu revisi rancangan yang dapat ditelusuri sebelum implementasi Modul 14)*
- **Rencana Branch Git**: Pertahankan branch utama yang berjalan; buat branch `praktik/filter-buku` pada Modul 14 untuk perubahan di `BukuController@index` dan `resources/views/buku/index.blade.php`.
- **Tautan Repository**: *(Lampirkan URL repository Git individu Anda)*

---

## 11. Kesimpulan
Rancangan Modul 13 telah memetakan kebutuhan dua aktor (`admin` dan `pembaca`), matriks hak akses, skema tiga tabel (`users`, `kategoris`, `bukus`), alur MVC, wireframe HTML sederhana, 5 butir backlog, serta 5 kriteria penerimaan terukur sebagai acuan langsung implementasi pada Modul 14.
