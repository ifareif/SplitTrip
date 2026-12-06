# SplitTrip

SplitTrip adalah aplikasi berbasis web untuk membantu mengelola perjalanan bersama dan mencatat pembagian biaya antar peserta. Aplikasi ini memudahkan pengguna mencatat pengeluaran selama perjalanan, mengetahui siapa yang membayar, menentukan peserta yang ikut menanggung biaya, serta memantau saldo patungan dan pelunasan.

## Ringkasan Aplikasi

Dalam perjalanan bersama, pengeluaran sering dibayarkan oleh orang yang berbeda. SplitTrip menyediakan pencatatan terpusat agar pembagian biaya lebih teratur dan transparan.

Melalui aplikasi ini, pengguna dapat membuat data perjalanan, menambahkan peserta, mencatat transaksi, menyusun agenda perjalanan, dan melihat perhitungan saldo setiap peserta.

## Fitur Utama

### 1. Akun Pengguna
- Membuat akun baru menggunakan nama, email, dan kata sandi.
- Masuk dan keluar dari aplikasi.
- Kata sandi disimpan dalam bentuk hash.

### 2. Pengelolaan Perjalanan
- Membuat perjalanan dengan nama, tujuan, tanggal mulai, tanggal selesai, dan deskripsi.
- Melihat daftar perjalanan yang dibuat.
- Mengubah informasi perjalanan atau menghapus perjalanan.

### 3. Pengelolaan Peserta
- Menambahkan peserta ke dalam perjalanan.
- Menyimpan nama dan nomor kontak peserta.
- Menghapus peserta dari daftar perjalanan.

### 4. Pencatatan Pengeluaran
- Mencatat deskripsi, jumlah, tanggal, kategori, dan pihak yang membayar.
- Memilih peserta yang ikut menanggung suatu pengeluaran.
- Membagi jumlah pengeluaran secara rata kepada peserta yang dipilih.
- Mengubah atau menghapus catatan pengeluaran.

### 5. Perhitungan Saldo Patungan
- Menghitung total biaya perjalanan.
- Menampilkan jumlah yang telah dibayarkan dan tanggungan setiap peserta.
- Menghitung saldo bersih untuk menunjukkan peserta yang perlu membayar atau berhak menerima penggantian.

Perhitungan saldo menggunakan konsep berikut:

```
Saldo Bersih = (Total Dibayar - Total Tanggungan)
               + (Pelunasan Dibayar - Pelunasan Diterima)
```

Saldo positif menunjukkan peserta berhak menerima uang, sedangkan saldo negatif menunjukkan peserta masih memiliki tanggungan pembayaran.

### 6. Pencatatan Pelunasan
- Mencatat pembayaran dari satu peserta kepada peserta lain.
- Menyimpan jumlah, tanggal, dan catatan pelunasan.
- Memperbarui perhitungan saldo berdasarkan catatan pelunasan.

### 7. Itinerary Perjalanan
- Menambahkan agenda kegiatan perjalanan.
- Menyimpan tanggal, waktu, kegiatan, dan lokasi.
- Menghapus agenda yang tidak diperlukan.

## Teknologi yang Digunakan

| Teknologi | Penggunaan |
|---|---|
| PHP Native | Bahasa pemrograman dan logika aplikasi |
| MySQL | Penyimpanan data aplikasi |
| PDO | Koneksi dan pengelolaan query database |
| Bootstrap 5.3.3 | Komponen dan tata letak antarmuka |
| Bootstrap Icons | Ikon pada antarmuka |
| HTML dan CSS | Struktur dan tampilan halaman |
| JavaScript | Interaksi pada beberapa komponen antarmuka |

## Struktur Direktori

Struktur repository saat ini:

```
SplitTrip/
├── Laporan Dokumentasi/
│   └── Laporan_Dokumentasi_Project_SplitTrip.pdf
├── assets/
│   └── img/
│       └── logo.png
├── auth/
│   ├── login.php
│   ├── logout.php
│   └── register.php
├── config/
│   └── database.php
├── database/
│   └── splittrip.sql
├── includes/
│   ├── footer.php
│   ├── functions.php
│   └── header.php
├── itinerary/
│   ├── hapus.php
│   └── tambah.php
├── pelunasan/
│   ├── hapus.php
│   └── tambah.php
├── pengeluaran/
│   ├── edit.php
│   ├── hapus.php
│   └── tambah.php
├── peserta/
│   ├── hapus.php
│   └── tambah.php
├── trip/
│   ├── create.php
│   ├── delete.php
│   ├── detail.php
│   └── edit.php
├── .gitignore
├── index.php
└── README.md
```

## Rancangan Database

Database aplikasi bernama `splittrip`. Berdasarkan file `database/splittrip.sql`, database terdiri dari tabel berikut:

| Tabel | Fungsi |
|---|---|
| `pengguna` | Menyimpan informasi akun pengguna |
| `trip` | Menyimpan data perjalanan yang dibuat pengguna |
| `peserta` | Menyimpan daftar peserta pada setiap perjalanan |
| `kategori` | Menyimpan kategori pengeluaran |
| `pengeluaran` | Menyimpan transaksi pengeluaran dan pihak yang membayar |
| `pembagian_biaya` | Menyimpan jumlah tanggungan setiap peserta untuk suatu pengeluaran |
| `pelunasan` | Menyimpan catatan pembayaran antar peserta |
| `itinerary` | Menyimpan jadwal kegiatan dan lokasi perjalanan |

Relasi antartabel menggunakan primary key dan foreign key untuk menghubungkan data pengguna, perjalanan, peserta, pengeluaran, pembagian biaya, pelunasan, dan itinerary.

## Persiapan Menjalankan Aplikasi

Sebelum menjalankan aplikasi, siapkan perangkat lunak berikut:

- Web server lokal, misalnya XAMPP atau Laragon.
- PHP.
- MySQL atau MariaDB.
- Browser web.
- Repository SplitTrip yang telah diunduh atau di-clone.

## Instalasi dan Konfigurasi

### 1. Salin Repository

Clone repository ke komputer:

```bash
git clone https://github.com/ifareif/SplitTrip.git
```

Jika tidak menggunakan Git, unduh repository sebagai ZIP lalu ekstrak ke direktori web server lokal.

### 2. Letakkan Folder Project

Untuk XAMPP, letakkan folder project di dalam:

```
C:/xampp/htdocs/SplitTrip
```

Untuk Laragon, letakkan folder project di direktori web root Laragon yang digunakan.

### 3. Jalankan Web Server dan Database

Buka XAMPP atau Laragon, kemudian jalankan layanan web server (Apache) dan database (MySQL).

### 4. Buat Database

1. Buka phpMyAdmin melalui browser.
2. Pilih menu untuk mengimpor database.
3. Pilih file `database/splittrip.sql` dari folder project.
4. Jalankan proses import.

File SQL tersebut membuat database bernama `splittrip` beserta tabel dan data contoh yang disediakan untuk demo dan pengujian.

### 5. Periksa Konfigurasi Database

Buka file `config/database.php` dan sesuaikan konfigurasi berikut dengan pengaturan MySQL di komputer:

```php
$host = '127.0.0.1';
$port = '3306';
$dbname = 'splittrip';
$username = 'root';
$password = '';
```

Nilai di atas merupakan konfigurasi bawaan yang tertulis pada repository. Sesuaikan nama pengguna, kata sandi, host, atau port apabila konfigurasi lokal berbeda.

### 6. Buka Aplikasi

Jika folder project berada di `htdocs` XAMPP, buka alamat berikut:

```
http://localhost/SplitTrip/
```

## Panduan Penggunaan

1. Buka aplikasi melalui browser.
2. Buat akun melalui halaman pendaftaran atau masuk menggunakan akun yang tersedia.
3. Buat perjalanan baru dengan mengisi informasi perjalanan.
4. Buka detail perjalanan, kemudian tambahkan peserta.
5. Catat pengeluaran dan tentukan peserta yang ikut menanggung biaya tersebut.
6. Periksa tab ringkasan saldo untuk melihat hasil perhitungan patungan.
7. Catat pelunasan ketika peserta melakukan pembayaran kepada peserta lain.
8. Tambahkan agenda pada bagian itinerary untuk menyusun jadwal perjalanan.

## Pemecahan Masalah

| Kendala | Hal yang Perlu Diperiksa |
|---|---|
| Aplikasi tidak dapat dibuka | Pastikan Apache atau web server lokal sedang berjalan dan folder project berada di direktori yang benar. |
| Koneksi database gagal | Pastikan MySQL aktif, database `splittrip` sudah dibuat melalui import SQL, dan konfigurasi pada `config/database.php` sesuai. |
| Tabel atau data tidak ditemukan | Periksa apakah file `database/splittrip.sql` sudah berhasil diimpor ke database yang benar. |
| Tidak dapat masuk ke aplikasi | Periksa email dan kata sandi yang digunakan atau buat akun melalui halaman pendaftaran. |
| Tampilan Bootstrap tidak termuat | Periksa koneksi internet karena file Bootstrap dan Bootstrap Icons dimuat melalui CDN. |

## Catatan Pengembangan

- File `index.php` merupakan halaman utama aplikasi.
- Pengaturan koneksi database berada di `config/database.php`.
- Fungsi bantuan umum, termasuk pemeriksaan login dan format data, berada di `includes/functions.php`.
- Bagian header dan footer antarmuka dikelola melalui folder `includes`.
- Struktur tabel dan data awal database tersedia pada `database/splittrip.sql`.

## Lisensi

Informasi lisensi belum dicantumkan secara khusus pada repository ini.
