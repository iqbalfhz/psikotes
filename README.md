# Latihan Psikotes

Situs latihan psikotes kerja dan tes buta warna. Gratis, tanpa login, dan hasil tes tidak disimpan di server.

Latihan di sini bukan tes psikologi resmi. Batasannya dijelaskan di halaman Disclaimer situs.

## Tes yang tersedia

| Tes | Asal soal |
| --- | --- |
| Deret angka | Dibuat kode dari seed acak |
| Penalaran verbal | Bank soal di database, dikelola lewat panel admin |
| Penalaran gambar | Soal deret, analogi, dan mencari gambar yang berbeda (SVG) dibuat kode |
| Hitung cepat | Dibuat kode dari seed acak |
| Tes koran (Kraepelin/Pauli) | Lajur angka dibuat kode, hasil ditampilkan per lajur |
| Tes buta warna | Pelat titik berwarna dibuat kode, singkat (10 pelat) atau lengkap (20 pelat) |

Daftar tes diatur di `config/psikotes.php`. Saat tes dimulai, halaman soal membawa token terenkripsi. Penilaian membaca token itu tanpa menulis apa pun ke database, jadi jawaban dan skor pengunjung tidak tersimpan di server. Ringkasan skor hanya disimpan di `localStorage` browser pengunjung untuk halaman Riwayat.

Panel admin di `/admin` dipakai untuk mengelola bank soal dan akun admin.

## Teknologi

PHP 8.6, Laravel 13, Filament 5 dengan Filament Shield, Tailwind CSS 4, Vite, Pest, dan MySQL.

## Menjalankan di komputer sendiri

Yang dibutuhkan: PHP 8.6, Composer, Node.js LTS, dan MySQL. Laravel Herd sudah menyediakan PHP dan situs lokal.

```sh
git clone https://github.com/iqbalfhz/psikotes.git
cd psikotes
composer install
cp .env.example .env
php artisan key:generate
```

Buat database `psikotes` di MySQL, isi `DB_USERNAME` dan `DB_PASSWORD` di `.env`, lalu jalankan:

```sh
php artisan migrate
php artisan db:seed --class=QuestionSeeder
npm install
npm run dev
```

Dengan Herd, situs terbuka di `http://psikotes.test`. Tanpa Herd, jalankan `php artisan serve` dan sesuaikan `APP_URL` di `.env`.

Untuk masuk ke panel admin, buat akun lalu jadikan super admin:

```sh
php artisan make:filament-user
php artisan shield:generate --all --panel=admin --option=permissions --no-interaction
php artisan shield:super-admin --panel=admin
```

## Tes dan format kode

```sh
php artisan test
php vendor/bin/pint
```

GitHub Actions menjalankan tes, Pint, dan uji image Docker setiap ada push ke `main`.

## Deploy

Situs dipasang di Coolify dengan FrankenPHP dan diakses lewat Cloudflare Tunnel. Langkah lengkapnya ada di [docs/deploy.md](docs/deploy.md).
