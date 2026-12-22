**UNIVERSITAS MARITIM RAJA ALI HAJI**

**FAKULTAS TEKNIK DAN TEKNOLOGI KEMARITIMAN**

**PROGRAM STUDI TEKNIK INFORMATIKA**

**SOAL UJIAN AKHIR SEMESTER**

Praktikum Pemrograman Web (INF11197) — Lima Paket Studi Kasus Setara

| Ketentuan          | Isi                                                                                                                             |
| :----------------- | :------------------------------------------------------------------------------------------------------------------------------ |
| Semester dan bobot | V, 1 SKS; UAS menyumbang 20% nilai akhir mata kuliah.                                                                           |
| Waktu              | 1 × 170 menit; praktik individual.                                                                                             |
| Fokus              | Materi pertemuan 9–15: MVC Laravel, Eloquent, alur persetujuan, autentikasi, otorisasi,  keamanan, pengujian, dan dokumentasi. |
| Paket              | Peserta hanya mengerjakan satu paket A, B, C, D, atau E sesuai pembagian dosen.                                                 |

**Kondisi awal dan batasan**

Peserta menerima starter Laravel yang sudah berjalan lokal. Starter menyediakan login/logout dan  password hash, tiga akun uji (admin, pemohon\_1, pemohon\_2), tabel users, tabel sumber daya sesuai  paket, tabel permintaans, migration/seeder, dua sumber daya, dua permintaan berstatus menunggu, serta  kerangka route, controller, model Eloquent, dan Blade. Kode permintaan baru dibuat oleh helper pada  starter. Tidak ada tugas memasang Laravel atau membuat ulang CRUD sumber daya.

Pada starter, alur permintaan dan putusan belum lengkap; beberapa akses masih salah dibatasi. Dosen  menyiapkan starter dengan tingkat kesiapan yang sepadan untuk semua paket. Gunakan basis data ujian  terisolasi. Aturan akses internet, referensi, dan bantuan perangkat digital diumumkan dosen sebelum  ujian.

**Tugas yang berlaku untuk semua paket**

1\. MVC dan Eloquent. Telusuri alur route → controller → model → Blade, perbaiki relasi sumber  daya–permintaan–user, dan tampilkan nama sumber daya serta status pada daftar. Sebutkan berkas  dan fungsi yang diperbaiki.

2\. Alur permintaan. Pemohon yang login dapat mengirim permintaan untuk satu sumber daya, melihat  hanya permintaannya sendiri, dan membatalkan hanya permintaan miliknya yang masih menunggu.  Admin dapat melihat semua permintaan dan mengubah status menunggu menjadi disetujui atau

ditolak dengan catatan keputusan; putusan yang sudah final tidak boleh diproses ulang.

3\. Hak akses dan keamanan. Pertahankan autentikasi/session yang tersedia. ID pemohon dan status awal  harus ditetapkan di server, bukan dipercaya dari input form. Batasi route/detail/aksi dengan

pemeriksaan peran dan pemilik di server; validasi sumber daya yang dipilih dan catatan; pasang  CSRF pada form; tampilkan catatan sebagai teks aman melalui Blade.

4\. Pengujian dan debugging. Jalankan minimal enam skenario pada halaman paket: alur normal,  keputusan admin, akses milik orang lain, akses aksi admin oleh pemohon, validasi input, dan

pembatalan/putusan ulang. Catat satu bug yang ditemukan, berkas penyebab, perbaikan, serta hasil  uji ulang.

5\. Pengumpulan. Serahkan source code/repository, migration/seeder, riwayat commit, dan laporan PDF  ringkas maksimal dua halaman: identitas, paket, pemetaan MVC, tabel enam hasil uji,

bug/perbaikan, tangkapan layar hasil sendiri, serta cara menjalankan aplikasi secara lokal.

Tidak perlu membuat pencarian/filter atau CRUD katalog seperti pada UTS. Tampilan cukup HTML  sederhana tanpa CSS. Hosting publik tidak wajib: aplikasi lokal yang dapat didemonstrasikan dan  petunjuk menjalankannya cukup dalam batas waktu ujian.

UAS Praktikum Pemrograman Web INF11197, Halaman 1
**PAKET A — Reservasi Ruang Kampus**

Mahasiswa mengajukan penggunaan ruang. Admin fasilitas memutuskan setiap permintaan yang masih  menunggu.

Kerjakan tugas umum pada halaman petunjuk. Kebutuhan, enam pengujian, dan rubrik untuk seluruh  paket identik; hanya objek dan data awal yang berbeda.

| Komponen          |
| :---------------- |
| Model sumber daya |
| Model Permintaan  |
| Relasi            |
| Status dan URL    |
| Aturan input      |

**Data awal pada starter**

Sumber daya (Ruang):
**Spesifikasi starter**

Ruang; tabel ruangs; id, kode, nama.

Tabel permintaans; id, kode, user\_id, ruang\_id, catatan, status, catatan\_admin. User hasMany Permintaan; Permintaan belongsTo User dan belongsTo Ruang; Ruang hasMany  Permintaan.

menunggu → disetujui atau ditolak; /permintaan untuk pemohon dan admin, aksi putusan khusus  admin.

ruang\_id harus ada; catatan pemohon wajib (maksimal 200 karakter); catatan keputusan admin  wajib (maksimal 200 karakter).

**Kode Nama**

RG01 Lab Komputer

RG02 Ruang Seminar

Permintaan awal:

| Kode | Akun       | Sumber daya | Status   |
| :--- | :--------- | :---------- | :------- |
| RS01 | pemohon\_1 | RG01        | menunggu |
| RS02 | pemohon\_2 | RG02        | menunggu |

**Keluaran yang harus ditunjukkan**

Sebagai pemohon\_1, buat permintaan baru untuk RG02 — Ruang Seminar dengan catatan “Rapat  kelompok riset”. Daftar pribadi hanya berisi permintaan pemohon\_1, sedangkan dasbor admin  memperlihatkan milik kedua pemohon. Admin menyetujui RS01 dan menolak RS02 dengan catatan  keputusan. Pemohon\_1 kemudian membatalkan permintaan baru miliknya yang masih menunggu.

**Enam skenario uji wajib**

| Langkah uji                                         | Hasil yang diharapkan                                                                         |
| :-------------------------------------------------- | :-------------------------------------------------------------------------------------------- |
| pemohon\_1 membuat permintaan RG02 — Ruang Seminar | Tersimpan berstatus menunggu dengan user\_id akun yang login;  tampak pada daftar pribadinya. |
| Admin memutuskan RS01 dan RS02                      | Status menjadi disetujui dan ditolak; catatan admin tersimpan dan  terlihat sesuai hak akses. |
| pemohon\_1 membuka detail RS02 milik pemohon\_2     | Ditolak oleh server (403/404); detail orang lain tidak bocor.                                 |
| pemohon\_1 mengirim langsung aksi persetujuan RS01  | Ditolak oleh server (403); status tidak berubah.                                              |
| Kirim ruang\_id tidak ada atau catatan kosong       | Validasi menolak; tidak ada permintaan baru yang tersimpan.                                   |
| Batalkan permintaan baru; coba putuskan ulang RS01  | Pembatalan milik sendiri yang menunggu berhasil; status final  tidak dapat diubah lagi.       |

Penanda berkas dan laporan: Paket A. Pengujian tampilan catatan berisi tag HTML dilakukan tanpa  mengeksekusi skrip; bukti layar harus berasal dari aplikasi sendiri.

**Rubrik penilaian UAS**

Skor berikut berjumlah 100 poin. Nilai UAS kemudian dikonversi menjadi 20% dari nilai akhir mata  kuliah. Rubrik berlaku identik untuk Paket A–E.

| Rincian pemeriksaan                                                                                                                                                          |
| :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Relasi User–Permintaan–sumber daya dan Eloquent (9);   route/controller/Blade terpisah sesuai tanggung jawab (10); kesesuaian  migration/struktur kode (6).                |
| Login/session dan hash tetap berfungsi (4); pembatasan peran, pemilik, dan  route di server (12); validasi dan CSRF (6); output catatan aman (3).                            |
| Pembuatan dan daftar permintaan per akun (9); keputusan admin dan  catatannya (10); pembatalan terbatas serta larangan putusan ulang (8);  tampilan status terintegrasi (3). |
| Enam skenario dengan bukti (10); analisis satu bug dan uji ulang (4); aplikasi  lokal dapat dijalankan (2); laporan dan commit/repository rapi (4).                          |
|                                                                                                                                                                              |

**Aspek RPS Poin** Framework dan MVC25

Autentikasi, otorisasi, keamanan 25

Implementasi dan integrasi30

Pengujian, debugging, deployment,
dokumentasi20 Total 100

**Keterkaitan dengan capaian**

**Sub-CPMK Kompetensi yang diuji**

091.2 Struktur MVC serta rancangan autentikasi dan otorisasi. 092.2 Framework, version control, debugging, dan dokumentasi. 083.2 Keamanan dasar, pengujian, serta aplikasi yang dapat dijalankan.

**Catatan untuk dosen pengampu**

Sebelum membagikan soal, siapkan lima starter yang sepadan: tiga akun uji ber-hash dan role, dua  sumber daya, dua permintaan menunggu, helper pembentuk kode baru, kerangka

migration/model/route/controller/Blade, serta kekurangan yang setara pada relasi, alur putusan, batasan  pemilik, validasi, dan keamanan form. Bagikan satu halaman petunjuk, satu paket, dan rubrik kepada  tiap peserta. Bila starter belum tersedia, siapkan lebih dahulu atau sesuaikan ruang lingkup/waktu ujian;  soal tidak mengasumsikan proyek Laravel dibuat dari nol dalam 170 menit.

Perbedaan dari UTS: UTS menguji perancangan tabel, PHP/PDO, CRUD katalog, pencarian, dan filter;  UAS menguji pemeliharaan aplikasi Laravel MVC yang sudah ada, integrasi alur persetujuan, otorisasi  dua peran dan kepemilikan data, keamanan, serta pengujian dan debugging. Tidak ada pengulangan  tugas katalog dari nol.

Rujukan penyusunan: RPS Praktikum Pemrograman Web INF11197, bagian Rencana UAS Mahasiswa  dan Rubrik UAS. Rincian teknis mengikuti materi praktikum Laravel pertemuan 9–15.

UAS Praktikum Pemrograman Web INF11197, Halaman 7
