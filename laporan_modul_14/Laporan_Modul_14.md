# Laporan Hasil Praktik — Modul 14: Implementasi dan Integrasi Katalog

## 1. Identitas
- **Mata Kuliah**: Praktikum Pemrograman Web (INF11197)
- **Modul**: 14 — Implementasi dan Integrasi Katalog
- **Branch Git**: `praktik/filter-buku`
- **Repository**: https://github.com/aladlhuu-hdp/praktikum-web-2401020015

---

## 2. Tujuan dan Kebutuhan
Mengimplementasikan rancangan **Modul 13** ke dalam aplikasi Laravel hasil **Modul 12** tanpa menghapus fitur CRUD, autentikasi (`login`/`logout`), maupun pembatasan hak akses (`can:kelola-buku`).

- **Admin (petugas laboratorium)**: Dapat mencari buku berdasarkan judul (`cari`), memfilter kategori (`kategori_id`), serta tetap dapat menambah, mengubah, dan menghapus buku.
- **Pembaca (mahasiswa)**: Dapat mencari judul dan memfilter kategori tanpa melihat atau mengakses fungsi tulis (`403 Forbidden`).

---

## 3. Perangkat dan Data Awal
- **Framework**: Laravel (PHP) dengan arsitektur MVC dan Blade template (HTML polos tanpa CSS).
- **Model & Tabel**: `User` (`users`), `Kategori` (`kategoris`), `Buku` (`bukus`).
- **Route Awal** ([routes/web.php](file:///home/aladlhusodriniwrad/praktikum-web-2401020015/routes/web.php)):
  - `GET|HEAD buku` → `BukuController@index` (`auth`)
  - `GET|HEAD buku/create` → `BukuController@create` (`auth`, `can:kelola-buku`)
  - `POST buku` → `BukuController@store` (`auth`, `can:kelola-buku`)
  - `GET|HEAD buku/{buku}/edit` → `BukuController@edit` (`auth`, `can:kelola-buku`)
  - `PUT buku/{buku}` → `BukuController@update` (`auth`, `can:kelola-buku`)
  - `DELETE buku/{buku}` → `BukuController@destroy` (`auth`, `can:kelola-buku`)
- **Data Database Saat Pengujian**:
  - Kategori: `1 = Pemrograman`, `2 = Basis Data`
  - Buku: `1234` (Abdul | Basis Data), `1234566` (Adib | Basis Data), `BK001` (Dasar PHP | Pemrograman), `BK005` (CEO Azizul | Basis Data)
  - User uji: `admin` (`mahasiswa@example.test`), `pembaca` (`test@example.com`)

---

## 4. Rancangan dan Perubahan MVC

| Komponen | Sebelum (Modul 12) | Sesudah (Modul 14) |
| :--- | :--- | :--- |
| Model | `User`, `Buku`, `Kategori` | Tetap; Eloquent membaca data dengan relasi `kategori`. |
| `BukuController@index` | Mengambil semua buku diurutkan `id`. | Memvalidasi query GET (`cari`, `kategori_id`), memfilter Eloquent dengan `when()`, diurutkan `kode`. |
| Blade `buku.index` | Daftar buku dan aksi sesuai peran. | Menambah form `GET` (`cari` & `kategori_id`), `@forelse`/`@empty` (`Buku tidak ditemukan.`), tetap HTML tanpa CSS. |
| Route & Gate | `auth` + `can:kelola-buku` untuk fungsi tulis. | Tetap utuh. |

---

## 5. Langkah dan Kode Penting

### 5.1 Pembuatan Branch Praktik
```bash
git switch -c praktik/filter-buku
```

### 5.2 Perubahan Controller — [BukuController.php](file:///home/aladlhusodriniwrad/praktikum-web-2401020015/app/Http/Controllers/BukuController.php)
```php
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
        ]);

        $cari = trim((string) ($filter['cari'] ?? ''));
        $kategoriId = $filter['kategori_id'] ?? null;
        $kategoris = Kategori::orderBy('nama')->get();

        $bukus = Buku::with('kategori')
            ->when($cari !== '', fn ($q) =>
                $q->where('judul', 'like', '%'.$cari.'%'))
            ->when($kategoriId, fn ($q, $id) =>
                $q->where('kategori_id', $id))
            ->orderBy('kode')
            ->get();

        return view('buku.index', compact(
            'bukus', 'kategoris', 'cari', 'kategoriId'
        ));
    }
```

### 5.3 Perubahan View — [index.blade.php](file:///home/aladlhusodriniwrad/praktikum-web-2401020015/resources/views/buku/index.blade.php)
Menambahkan form filter `GET` dan menangani kondisi data kosong menggunakan `@forelse`:
```html
    <form method="GET" action="{{ route('buku.index') }}">
        <p>Cari judul <input name="cari" value="{{ $cari }}"></p>
        <p>Kategori
            <select name="kategori_id">
                <option value="">Semua</option>
                @foreach ($kategoris as $kategori)
                    <option value="{{ $kategori->id }}" @selected((string)$kategoriId === (string)$kategori->id)>{{ $kategori->nama }}</option>
                @endforeach
            </select>
        </p>
        <button type="submit">Terapkan</button>
    </form>
```

---

## 6. Skenario dan Hasil Pengujian Aktual

Pengujian dilakukan menggunakan `php -l`, `php artisan route:list --path=buku`, `php artisan test tests/Feature/Modul11AuthTest.php`, dan verifikasi `BukuController@index` / `Gate` via `php artisan tinker`:

| No | Skenario Uji | Hasil yang Diharapkan | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :---: |
| 1 | Syntax check `BukuController.php` | Tidak ada error sintaks PHP. | `No syntax errors detected` | Lulus |
| 2 | Daftar route `/buku` | 6 route CRUD tetap terdaftar. | 6 route (`index`, `store`, `create`, `update`, `destroy`, `edit`) terdaftar. | Lulus |
| 3 | Test autentikasi (`Modul11AuthTest.php`) | Seluruh test lulus. | `7/7 passed` (30 assertions). | Lulus |
| 4 | Tamu mengakses `GET /buku` | Redirect ke halaman login (`302`). | `HTTP 302` | Lulus |
| 5 | `GET /buku` tanpa filter | Semua buku tampil urut `kode`. | `[1234, 1234566, BK001, BK005]` (4 baris). | Lulus |
| 6 | Admin `GET /buku?cari=PHP` | `BK001` tampil dengan kolom `Aksi` & `Tambah Buku`. | `has BK001=yes, has Aksi=yes, has Tambah=yes` | Lulus |
| 7 | Pembaca `GET /buku?cari=PHP` | `BK001` tampil tanpa kolom `Aksi` & `Tambah Buku`. | `has BK001=yes, has Aksi=no, has Tambah=no` | Lulus |
| 8 | Filter `GET /buku?kategori_id=1` (Pemrograman) | Hanya buku kategori `Pemrograman`. | `[BK001]` (1 baris). | Lulus |
| 9 | `GET /buku?cari=TidakAda` | Pesan kosong tampil. | `has empty msg=yes` (`Buku tidak ditemukan.`). | Lulus |
| 10 | Pencarian karakter `<b>` (uji keamanan) | Aman tanpa SQL/HTML injection. | `[]` (0 baris, tidak error). | Lulus |
| 11 | Input tidak valid `kategori_id=9999` | Ditolak validasi. | `ValidationException` (ditolak). | Lulus |
| 12 | Gate `kelola-buku` untuk `pembaca` vs `admin` | `pembaca` ditolak, `admin` diizinkan. | `pembaca=deny`, `admin=allow`. | Lulus |

---

## 7. Tangkapan Layar dari Pekerjaan Sendiri
> **Catatan**: Pengambilan screenshot browser otomatis tidak tersedia di lingkungan sesi ini (`chrome_devtools` MCP tidak aktif). Silakan jalankan server lokal (`~/.config/herd-lite/bin/php artisan serve --host=127.0.0.1 --port=8000`) lalu lampirkan tangkapan layar asli Anda untuk skenario berikut:

1. **Admin — `GET /buku?cari=PHP`**: *(lampirkan screenshot di sini)*
2. **Pembaca — `GET /buku?cari=PHP`**: *(lampirkan screenshot di sini)*
3. **Filter kategori `Pemrograman` — `GET /buku?kategori_id=1`**: *(lampirkan screenshot di sini)*
4. **Pencarian tidak ditemukan — `GET /buku?cari=TidakAda`**: *(lampirkan screenshot di sini)*
5. **Pembaca mengakses `GET /buku/create` (`403 Forbidden`)**: *(lampirkan screenshot di sini)*

---

## 8. Kendala dan Solusi
1. **PHP CLI tidak ada di `PATH` default**
   - *Solusi*: Menggunakan binary `/home/aladlhusodriniwrad/.config/herd-lite/bin/php`.
2. **Test suite penuh (`php artisan test`) gagal pada test bawaan starter kit**
   - *Analisis*: Kegagalan berasal dari test `Teams`, `Inertia`, dan `Fortify` yang route-nya memang sudah disederhanakan sejak Modul 10–12 (bukan akibat perubahan Modul 14).
   - *Solusi*: Menjalankan test yang relevan (`tests/Feature/Modul11AuthTest.php` — 7/7 lulus) serta memverifikasi seluruh skenario filter, validasi, HTML render, dan Gate secara langsung via `tinker`.
3. **Screenshot browser otomatis tidak tersedia**
   - *Solusi*: Menyediakan placeholder terstruktur dan daftar URL pengujian agar tangkapan layar asli dari browser pengguna dapat langsung dilampirkan.

---

## 9. Kesimpulan
Fitur pencarian (`cari`) dan filter kategori (`kategori_id`) pada `GET /buku` berhasil diintegrasikan pada branch `praktik/filter-buku` sesuai rancangan Modul 13. Validasi input, query Eloquent yang aman, pemisahan tampilan `admin`/`pembaca`, pesan kosong `@empty`, dan proteksi `can:kelola-buku` seluruhnya berfungsi dengan baik.

---

## 10. Tautan Repository dan Berkas Terkait
- **Repository GitHub**: https://github.com/aladlhuu-hdp/praktikum-web-2401020015
- **Branch**: `praktik/filter-buku`
- **Berkas Perubahan**:
  - [app/Http/Controllers/BukuController.php](file:///home/aladlhusodriniwrad/praktikum-web-2401020015/app/Http/Controllers/BukuController.php)
  - [resources/views/buku/index.blade.php](file:///home/aladlhusodriniwrad/praktikum-web-2401020015/resources/views/buku/index.blade.php)
  - [laporan_modul_14/Laporan_Modul_14.md](file:///home/aladlhusodriniwrad/praktikum-web-2401020015/laporan_modul_14/Laporan_Modul_14.md)
