# finTracker — Panduan Project

Mata kuliah: COMP6821001 Web Programming  
Kelompok: 3–5 orang  
Repository: https://github.com/ggeann/finTrack

## Ringkasan

finTracker adalah aplikasi pencatat keuangan pribadi. Pengguna mendaftar dan masuk, mencatat pemasukan serta pengeluaran, mengatur kategori, dan melihat ringkasan bulanan. Admin mengelola kategori bawaan serta melihat daftar pengguna dan statistik aplikasi.

## Stack dan fitur

- Laravel 13.48.0, PHP 8.3 atau lebih baru, Blade, dan Tailwind CSS.
- MySQL atau MariaDB sebagai database aplikasi.
- Laravel Breeze untuk daftar akun, login, logout, dan profil.
- Dua role: `user` dan `admin`.
- CRUD transaksi dengan validasi server dan pemeriksaan kepemilikan data.
- CRUD kategori pribadi; admin juga dapat mengelola kategori bawaan bersama.
- Filter transaksi berdasarkan bulan, tahun, kategori, dan tipe; pencarian berdasarkan deskripsi; pagination 10 transaksi per halaman.
- Dashboard dengan total pemasukan, pengeluaran, saldo bulan berjalan, lima transaksi terbaru, dan grafik pengeluaran per kategori menggunakan Chart.js.
- Panel admin untuk melihat pengguna dan statistik jumlah pengguna, transaksi, dan kategori.
- Branding: nama `finTracker`, logo `public/finLogo.png`, favicon `public/finLogoK.webp`, dan aksen hijau.

## Kebutuhan software

- PHP 8.3+ dengan ekstensi Laravel yang diperlukan, termasuk `pdo_mysql`.
- Composer.
- MySQL/MariaDB.
- Node.js dan npm.
- Git.

Versi utama yang terkunci di `composer.lock`: Laravel Framework 13.48.0, Breeze 2.4.3, dan PHPUnit 12.5.50. Tes PHPUnit memakai SQLite in-memory, sehingga ekstensi `pdo_sqlite` juga harus aktif bila menjalankan test suite.

## Setup lokal (Windows PowerShell)

Clone project dan pasang dependency:

```powershell
git clone https://github.com/ggeann/finTrack.git
cd finTrack
composer install
npm.cmd install
Copy-Item .env.example .env
php artisan key:generate
```

Salin `.env.example` hanya saat membuat setup baru. Jangan menimpa `.env` yang sudah berisi konfigurasi lokal.

Buat database kosong bernama `finance_tracker` lewat phpMyAdmin atau MySQL. Konfigurasi lokal bawaan `.env.example`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=finance_tracker
DB_USERNAME=root
DB_PASSWORD=
```

Ubah host, nama database, username, dan password sesuai instalasi MySQL masing-masing. Setelah database dibuat dan server MySQL berjalan, jalankan:

```powershell
php artisan migrate --seed
npm.cmd run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Jika PowerShell menolak `npm`, gunakan `npm.cmd` seperti di atas. Untuk menghentikan server Laravel, tekan `Ctrl+C` di terminal.

`migrate --seed` membuat tabel dan kategori bawaan. Seeder **tidak** membuat akun admin, akun demo, atau transaksi contoh. Jangan gunakan `migrate:fresh` pada database berisi data karena perintah itu menghapus seluruh tabel.

## Akun dan role admin

1. Buka halaman login lalu pilih **Daftar sekarang** untuk membuat akun. Akun baru otomatis mendapat role `user` dan langsung masuk.
2. Untuk menjadikan akun terdaftar sebagai admin, jalankan dari terminal project:

```powershell
php artisan app:promote-admin email@kamu.com
```

Perintah tersebut hanya mempromosikan akun yang sudah terdaftar; password tidak ditulis di source code atau seeder. Gunakan akun admin secukupnya.

## Struktur database

- `users`: data akun dan role.
- `categories`: nama dan tipe `income`/`expense`; `user_id` kosong berarti kategori bawaan yang dibagikan.
- `transactions`: pemilik, kategori, nominal, deskripsi opsional, dan tanggal transaksi. Tipe transaksi mengikuti tipe kategori.
- Tabel `cache`, `jobs`, dan `sessions` berasal dari scaffold Laravel.

Transaksi dibatasi ke pemiliknya. Kategori yang masih dipakai transaksi tidak dapat dihapus.

## Testing

Jalankan automated test dengan:

```powershell
php artisan test
```

Pastikan ekstensi PHP `pdo_sqlite` aktif untuk test suite. Checklist manual sebelum presentasi:

1. Daftar akun baru, login, dan logout.
2. Coba login dengan password salah.
3. Tambah, edit, dan hapus transaksi; input nominal kosong atau negatif harus ditolak.
4. Pastikan pengguna tidak bisa melihat atau mengubah transaksi milik pengguna lain.
5. Pastikan pengguna biasa mendapat 403 pada halaman admin.
6. Coba filter bulan, tahun, kategori, dan tipe serta pencarian deskripsi.
7. Cocokkan total di dashboard dengan transaksi dan pastikan pagination berjalan.
8. Pastikan kategori yang masih dipakai tidak bisa dihapus.
9. Coba CRUD kategori pribadi dan pengelolaan kategori bawaan sebagai admin.

Selenium belum dipasang. Instruksi tugas awal meminta testing manual; tambahkan browser automation hanya bila dosen mensyaratkannya.

## Hosting

GitHub menyimpan source code, tetapi GitHub Pages hanya melayani file statis dan tidak menjalankan aplikasi PHP/Laravel. Pilih hosting yang menyediakan PHP 8.3+, MySQL/MariaDB, dan dapat mengarahkan document root ke folder `public` project.

Sebelum deploy:

1. Buat database dan user database pada hosting.
2. Build aset: `npm run build`.
3. Pasang dependency production: `composer install --no-dev --optimize-autoloader`.
4. Atur `.env` production melalui panel atau secret store hosting; isi `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, dan konfigurasi database hosting. Jangan commit atau kirim `.env` berisi secret.
5. Pastikan document root mengarah ke `public/`, serta `storage` dan `bootstrap/cache` dapat ditulis oleh PHP.
6. Jika tersedia terminal, jalankan `php artisan migrate --seed`, lalu `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache`.
7. Daftarkan akun admin pertama lalu promosikan dengan `php artisan app:promote-admin email@kamu.com`.
8. Uji signup, login, transaksi, dashboard, dan halaman admin pada domain hosting.

Status workspace saat panduan ini ditulis: koneksi MySQL lokal belum berhasil diverifikasi karena server MariaDB XAMPP mengalami crash. Migrasi database perlu dijalankan setelah server MySQL lokal atau hosting siap.

## Tugas kuliah yang masih perlu diselesaikan

- Pastikan topik telah disetujui dosen.
- Siapkan hosting dan tautan aplikasi sebelum presentasi.
- Siapkan slide, akun admin, dan data transaksi yang dibuat saat demo.
- Pastikan seluruh anggota memahami alur aplikasi, validasi, relasi database, dan pembatasan akses.
