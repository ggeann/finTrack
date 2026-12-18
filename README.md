# finTracker

finTracker adalah aplikasi web untuk mencatat pemasukan dan pengeluaran pribadi. Pengguna dapat mengelola transaksi dan kategori, melihat saldo bulanan, serta memahami pengeluaran lewat grafik per kategori. Admin dapat mengelola kategori bawaan dan melihat statistik aplikasi.

> Project COMP6821001 Web Programming — kelompok 3–5 orang.

## Fitur

- Daftar akun, login, logout, dan profil pengguna.
- Role `user` dan `admin`.
- CRUD transaksi dengan validasi, filter bulan/tahun/kategori/tipe, pencarian deskripsi, dan pagination.
- CRUD kategori pribadi; admin dapat membuat dan mengelola kategori bawaan bersama.
- Dashboard berisi pemasukan, pengeluaran, saldo bulan ini, transaksi terbaru, dan grafik pengeluaran per kategori.
- Halaman admin untuk melihat pengguna dan statistik transaksi/kategori.
- Pembatasan akses agar pengguna hanya melihat dan mengubah transaksi miliknya.

## Teknologi

- **Laravel Framework 13.48.0** dan PHP 8.3 atau lebih baru.
- Laravel Breeze 2.4.3, Blade, dan Tailwind CSS.
- MySQL atau MariaDB.
- Chart.js untuk grafik.
- PHPUnit 12.5.50 untuk automated test.

## Menjalankan secara lokal

### 1. Siapkan project

Pastikan PHP 8.3+, Composer, Node.js/npm, Git, dan MySQL/MariaDB sudah terpasang. Clone repo dan pasang dependency:

```powershell
git clone https://github.com/ggeann/finTrack.git
cd finTrack
composer install
npm.cmd install
```

Pada setup baru, buat file `.env` dari contoh lalu buat application key. Jangan menimpa `.env` yang sudah berisi konfigurasi lokal.

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

### 2. Siapkan database

Buat database kosong bernama `finance_tracker` lewat phpMyAdmin atau MySQL. Atur koneksi di `.env` sesuai instalasi MySQL-mu. Nilai lokal bawaan:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=finance_tracker
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi dan kategori bawaan:

```powershell
php artisan migrate --seed
```

Seeder tidak membuat akun atau transaksi demo. Hindari `php artisan migrate:fresh` jika database berisi data karena perintah itu menghapus tabel beserta isinya.

### 3. Build dan jalankan

```powershell
npm.cmd run build
php artisan serve
```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000). Biarkan terminal Laravel tetap berjalan selama menggunakan aplikasi. Di PowerShell, gunakan `npm.cmd` jika perintah `npm` diblokir oleh execution policy.

## Cara menggunakan

1. Pada halaman login, pilih **Daftar sekarang**, isi nama/email/password, lalu daftar. Akun baru otomatis menjadi `user` dan langsung login.
2. Dari dashboard, pilih **Catat transaksi** atau buka **Transaksi** untuk menambah pemasukan/pengeluaran.
3. Gunakan filter dan pencarian di halaman Transaksi untuk menemukan catatan. Pilih Edit atau Hapus untuk mengelola transaksi.
4. Buka **Kategori** untuk membuat kategori pribadi. Kategori bawaan bersama dapat dikelola admin; kategori yang sudah dipakai transaksi tidak dapat dihapus.
5. Dashboard menampilkan total bulanan, saldo, transaksi terbaru, dan grafik pengeluaran per kategori.

### Membuat admin pertama

Daftarkan akun biasa terlebih dahulu, lalu jalankan perintah ini dari terminal project dengan email akun tersebut:

```powershell
php artisan app:promote-admin email@kamu.com
```

Perintah hanya mempromosikan akun yang sudah terdaftar. Tidak ada kredensial admin demo di source code atau seeder.

## Database

Tabel utama:

- `users`: akun dan role.
- `categories`: kategori `income`/`expense`; `user_id` kosong menandakan kategori bawaan untuk semua pengguna.
- `transactions`: pemilik, kategori, jumlah, deskripsi opsional, dan tanggal.

Tipe transaksi mengikuti tipe kategori. Transaksi terhubung ke pengguna pemiliknya; kategori yang masih digunakan dilindungi dari penghapusan.

## Testing

Jalankan test suite dengan:

```powershell
php artisan test
```

Test suite PHPUnit menggunakan SQLite in-memory, jadi ekstensi PHP `pdo_sqlite` harus aktif untuk testing. Database aplikasi tetap MySQL/MariaDB.

Jalankan 100 skenario browser Selenium yang berbeda dengan Chrome:

```powershell
npm install
npm.cmd run test:selenium
```

Tes mencakup navigasi, pencatatan/pencarian/filter transaksi, serta tambah/ubah/hapus transaksi dan kategori. Suite menjalankan Laravel pada SQLite sementara di folder temp sistem dan tidak menyentuh database aplikasi. Chrome dan ekstensi SQLite PHP harus tersedia. Selenium Manager mengunduh ChromeDriver yang cocok saat pertama kali dijalankan.

## Hosting

GitHub menyimpan source code, tetapi GitHub Pages tidak menjalankan PHP/Laravel. Untuk meng-online-kan aplikasi, gunakan hosting yang mendukung PHP 8.3+, MySQL/MariaDB, dan document root ke folder `public/`. Atur `.env` production melalui panel/secret store hosting, jangan commit file tersebut, jalankan migrasi, lalu uji signup, transaksi, dashboard, dan halaman admin.

Lihat [instructions.MD](instructions.MD) untuk panduan setup dan hosting yang lebih lengkap.
