# ROOMASTER

**Mata Kuliah:** Perencanaan & Pengembangan Perangkat Lunak — Kelas A

## Deskripsi Produk

Roomaster merupakan platform digital terintegrasi yang dirancang untuk mempermudah proses peminjaman ruangan serta pelaporan kerusakan fasilitas di lingkungan Institut Teknologi Sepuluh Nopember (ITS). Aplikasi ini dikembangkan sebagai solusi atas permasalahan proses peminjaman ruangan yang masih memiliki tahapan birokrasi cukup panjang, kurangnya transparansi informasi ketersediaan ruangan, serta belum adanya media pelaporan kerusakan fasilitas yang terintegrasi.

### Latar Belakang

Proses peminjaman ruangan di lingkungan ITS sebelumnya masih melibatkan beberapa tahapan administrasi dan koordinasi dengan berbagai pihak, seperti Biro Manajemen Aset (BMA) dan Tata Usaha (TU). Pengguna sering kali harus melakukan konfirmasi dan follow-up berulang kali untuk mengetahui ketersediaan ruangan maupun status pengajuan peminjaman. Selain itu, informasi mengenai jadwal penggunaan ruangan belum tersedia secara terpusat dan transparan.

Di sisi lain, mahasiswa maupun civitas akademika yang menemukan kerusakan fasilitas kampus belum memiliki media pelaporan yang jelas dan terintegrasi dengan pihak Sarana dan Prasarana (Sarpras). Kondisi tersebut dapat menyebabkan keterlambatan penanganan kerusakan serta kurangnya transparansi terhadap proses perbaikan fasilitas.

### Tujuan

Oleh sebab itu, kami hendak mengembangkan Roomaster sebagai platform digital terintegrasi yang dapat menyederhanakan proses peminjaman ruangan dan menyediakan sistem pelaporan kerusakan fasilitas kampus, sehingga mahasiswa dan civitas akademika dapat mengakses informasi ketersediaan ruangan, mengajukan peminjaman, serta melaporkan kerusakan fasilitas secara lebih mudah, efisien, dan transparan.

### Manfaat

Dengan demikian, diharapkan bahwa Roomaster dapat meningkatkan efisiensi administrasi peminjaman ruangan, mengurangi kebutuhan koordinasi dan follow-up manual, serta meningkatkan transparansi informasi antara pengguna dan pihak pengelola fasilitas kampus. Selain itu, aplikasi ini diharapkan dapat membantu pihak Sarpras dalam memantau dan menangani kerusakan fasilitas secara lebih terstruktur, sehingga tercipta ekosistem pengelolaan fasilitas kampus ITS yang responsif, terorganisir, dan berbasis data.

## Anggota Kelompok

<table>
  <tr>
    <td align="center"><img src="docs/images/thoriq.png" width="150" alt="Muhammad Trinanda Thoriq"><br><b>Muhammad Trinanda Thoriq</b><br>5026241124</td>
    <td align="center"><img src="docs/images/satya.png" width="150" alt="Satya Azka Aqilla"><br><b>Satya Azka Aqilla</b><br>5026241199</td>
    <td align="center"><img src="docs/images/tasia.png" width="150" alt="Anastasia Azzahra Rafif"><br><b>Anastasia Azzahra Rafif</b><br>5026241036</td>
    <td align="center"><img src="docs/images/satrio.png" width="150" alt="Muhammad Satrio Adjie"><br><b>Muhammad Satrio Adjie</b><br>5026241065</td>
    <td align="center"><img src="docs/images/thalia.png" width="150" alt="Thalia Harnum Fathina"><br><b>Thalia Harnum Fathina</b><br>5026241201</td>
  </tr>
</table>

| NRP | Nama | GitHub Profile |
| --- | --- | --- |
| 5026241124 | Muhammad Trinanda Thoriq | https://github.com/MuhammadTrinandaThoriq |
| 5026241199 | Satya Azka Aqilla | https://github.com/SatyaAzka |
| 5026241036 | Anastasia Azzahra Rafif | https://github.com/azzahrarff |
| 5026241065 | Muhammad Satrio Adjie | https://github.com/satrieee-ux |
| 5026241201 | Thalia Harnum Fathina | https://github.com/thaliaharnumfathina |

## Menjalankan Aplikasi di Komputer Lokal

### Kebutuhan

- PHP 8.2 atau lebih baru, beserta Composer
- Node.js 20.19+ atau 22.12+, beserta npm
- MariaDB 10.5+ atau MySQL 8.0.16+, beserta `mysql` CLI

### 1. Pasang dependensi

```bash
composer install
npm install
```

### 2. Siapkan konfigurasi

Salin `.env.example` menjadi `.env` (`copy .env.example .env` di Command Prompt, `cp .env.example .env` di macOS/Linux), lalu jalankan:

```bash
php artisan key:generate
```

Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env`. Biarkan `CACHE_STORE=file` dan `SESSION_DRIVER=file`, karena skema database tidak menyediakan tabel cache dan sesi.

### 3. Buat database

Skema dan data berasal dari file SQL, bukan dari `php artisan migrate`. Jalankan lewat Command Prompt (PowerShell tidak mendukung `<`):

```bash
mysql -u root -p < database/roomaster.sql
```

Lanjutkan dengan script `01` sampai `09` di `database/db_scripts`, **berurutan**. Perintah lengkap, akun testing, dan catatan tiap script ada di [database/db_scripts/README.md](database/db_scripts/README.md). Baca catatan password sebelum menjalankan `05_security_rls.sql`.

Untuk mengulang dari awal, jalankan `DROP DATABASE roomaster;` lalu ulangi langkah ini. Semua data lama akan terhapus.

### 4. Siapkan folder unggahan

```bash
php artisan storage:link
```

Untuk unggah foto atau video bukti laporan, naikkan batas di `php.ini`, misalnya `upload_max_filesize = 20M` dan `post_max_size = 64M`.

### 5. Jalankan

```bash
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Saat mengubah tampilan, jalankan `npm run dev` di terminal kedua sebagai pengganti `npm run build`.

Akun testing tersedia setelah `07_seed_demo.sql`, misalnya `satrio` dengan password `roomaster123`.

### Catatan untuk demo

- **Persetujuan otomatis:** simulator TU/Sarpras aktif, sehingga pengajuan dan laporan berubah status sendiri. Cara mematikannya ada di README database.
- **Login MyITS hanya simulasi:** password tidak diperiksa. Jangan membuka aplikasi ke internet umum dalam kondisi ini.
- **Setelah mengganti versi kode:** jalankan `php artisan view:clear`, lalu `npm run build`.
