# Panduan deploy

Panduan ini memasang Latihan Psikotes di server Coolify. Aplikasi berjalan di FrankenPHP, dan pengunjung masuk lewat Cloudflare. Ikuti dari atas ke bawah.

Jalur request: pengunjung → Cloudflare → Cloudflare Tunnel (`cloudflared` di server) → `127.0.0.1:8093` → container aplikasi (FrankenPHP, port 8080) → MySQL. Traefik milik Coolify tidak dipakai.

Image dibuat dari `Dockerfile` di root repo. Isinya:
- PHP dengan `php.ini-production`;
- aset Vite yang sudah di-build;
- konfigurasi di folder `docker/`.

Saat container mulai, `docker/start.sh` menyimpan cache konfigurasi, route, view, dan komponen Filament, lalu menjalankan FrankenPHP. Queue worker dan scheduler tidak dibutuhkan.

## Yang perlu disiapkan

- Server dengan Coolify dan Cloudflare Tunnel (`cloudflared`) yang sudah berjalan di server itu.
- Domain yang DNS-nya dikelola Cloudflare. Di panduan ini ditulis `<domain>`.
- Repo GitHub yang sudah terhubung ke Coolify lewat GitHub App.
- `APP_KEY` baru. Buat di komputer lokal dengan `php artisan key:generate --show`, lalu simpan di pengelola kata sandi.

## 1. Database MySQL

1. Di project Coolify, pilih New Resource → Databases → MySQL. Letakkan di project dan server yang sama dengan aplikasi nanti, supaya keduanya terhubung lewat jaringan internal.
2. Ganti image menjadi `mysql:9.7` (LTS terbaru).
3. Jalankan, lalu catat host, nama database, user, dan password dari "MySQL URL (internal)". Formatnya `mysql://user:password@host:3306/database`.
4. Aktifkan backup terjadwal di tab Backups. Database ini berisi bank soal dan akun admin. Hasil tes pengunjung memang tidak pernah disimpan.

## 2. Aplikasi

New Resource → Private Repository (with GitHub App) → repo `psikotes`, branch `main`. Lalu atur:

| Pengaturan | Isi |
| --- | --- |
| Build Pack | Dockerfile |
| Ports Exposes | `8080` |
| Ports Mappings | `127.0.0.1:8093:8080` |
| Domains | kosongkan (domain diurus Cloudflare Tunnel) |
| Health check | aktif, path `/up`, port `8080` (image sudah berisi `curl`) |
| Post-deployment command | lihat di bawah |

`127.0.0.1` di Ports Mappings wajib. Tanpa itu, Docker membuka port 8093 di semua alamat server, sehingga situs bisa dibuka lewat `http://IP-server:8093` tanpa melewati Cloudflare. `ufw` juga tidak menghalanginya, karena port yang dibuka Docker tidak melewati aturan `ufw`. Untuk mengecek, jalankan `curl -m 5 http://IP-server:8093/up` dari komputer lain: perintah itu harus gagal.

Post-deployment command:

```sh
sh -c "php artisan migrate --force && php artisan shield:generate --all --panel=admin --option=permissions --no-interaction"
```

Perintah ini menjalankan migration baru dan membuat permission Shield untuk Resource, Page, dan Widget baru. Keduanya aman dijalankan pada setiap deploy.

## 3. Variabel lingkungan

Isi di tab Environment Variables. Tidak ada yang perlu ditandai sebagai build variable.

```dotenv
APP_NAME="Latihan Psikotes"
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://<domain>
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
```

- **`APP_URL`** harus `https://` dan sama persis dengan domain. Canonical, sitemap, dan semua tautan di produksi dibentuk dari nilai ini, bukan dari header `Host`.
- **`APP_KEY`** jangan diganti setelah situs berjalan. Kalau diganti, tes yang sedang dikerjakan pengunjung tidak bisa dinilai dan admin harus masuk ulang.
- **`APP_LOCALE=id`** wajib, karena bawaan Laravel `en` membuat panel admin berbahasa Inggris.
- **`LOG_CHANNEL=stderr`** membuat log tampil di tab Logs Coolify dan tidak menumpuk di dalam container.
- **`QUEUE_CONNECTION=sync`**, karena tidak ada queue worker.

Konfigurasi di-cache saat container mulai. Jadi, setelah mengubah variabel, jalankan Redeploy.

## 4. Deploy pertama

Klik Deploy, lalu tunggu sampai status Running dan health check hijau. Setelah itu buka tab Terminal aplikasi.

1. Isi bank soal (cukup sekali, tetapi aman diulang):

   ```sh
   php artisan db:seed --class=QuestionSeeder --force
   ```

   Jangan menjalankan `db:seed` tanpa `--class`. `DatabaseSeeder` membuat akun contoh `test@example.com` dan memakai Faker, yang tidak terpasang di image produksi.

2. Buat admin pertama, lalu jadikan super admin. Pilih akun tadi saat diminta.

   ```sh
   php artisan make:filament-user
   php artisan shield:super-admin --panel=admin
   ```

   Admin berikutnya dibuat dari menu Pengguna di panel `/admin`.

## 5. Cloudflare Tunnel

`cloudflared` di server meneruskan request ke port lokal aplikasi. Karena itu, tidak ada record `A`, Origin Certificate, maupun port 80/443 yang perlu dibuka untuk situs ini.

1. **Zero Trust → Networks → Tunnels → tunnel Anda → Public Hostname.** Isi hostname `<domain>`, type `HTTP`, URL `127.0.0.1:8093`. Pakai `127.0.0.1`, bukan `localhost`: port aplikasi hanya terbuka di IPv4, sedangkan `localhost` bisa diarahkan ke `::1` lebih dulu.
2. **SSL/TLS → Edge Certificates.** Aktifkan Always Use HTTPS. HSTS tidak perlu diaktifkan di Cloudflare, karena aplikasi sudah mengirimnya sendiri (1 tahun, tanpa subdomain).

## 6. IP pengunjung asli

Cloudflare menulis IP pengunjung ke header `X-Forwarded-For` dan skema `https` ke `X-Forwarded-Proto`. Laravel hanya membaca kedua header itu dari jaringan lokal dan privat, tempat `cloudflared` masuk lewat gateway Docker (daftarnya di `bootstrap/app.php`). Header `X-Forwarded-Host` dan `X-Forwarded-Port` selalu diabaikan, karena Cloudflare meneruskannya apa adanya dari pengunjung.

**Cek hasilnya:**
1. Dari ponsel, buka `https://<domain>/cdn-cgi/trace` dan catat baris `ip=`.
2. Dari ponsel yang sama, buka beranda situs.
3. Di Terminal aplikasi, jalankan:

   ```sh
   php artisan tinker --execute 'echo DB::table("sessions")->orderByDesc("last_activity")->value("ip_address");'
   ```

Hasilnya harus sama dengan `ip=` tadi. Kalau yang muncul alamat privat (`10.x`, `172.16.x` sampai `172.31.x`, atau `192.168.x`), header dari Cloudflare tidak sampai ke aplikasi. Pastikan tunnel mengarah langsung ke `127.0.0.1:8093`, bukan lewat proxy lain.

## 7. Update dan perawatan

- **Update.** Push ke `main` setelah workflow `tests`, `lint`, dan `docker` hijau, lalu Deploy di Coolify (atau biarkan auto deploy kalau diaktifkan). Image dibangun ulang, dan post-deployment command menjalankan migration baru. Karena aplikasi memakai Ports Mappings, Coolify tidak bisa melakukan rolling update, jadi situs mati sebentar selama container diganti.
- **Soal bank baru.** Kalau update menambah soal di `QuestionSeeder`, jalankan `php artisan db:seed --class=QuestionSeeder --force` sekali di Terminal setelah deploy. Seeder hanya menambah soal yang belum ada, jadi soal yang sudah Anda ubah atau nonaktifkan di admin tidak ditimpa.
- **Mode perawatan.** Di Terminal, jalankan `php artisan down`. Pengunjung melihat halaman 503 berbahasa Indonesia sampai Anda menjalankan `php artisan up`. Status ini tersimpan di dalam container, jadi deploy berikutnya otomatis mengakhirinya.
- **Log.** Error aplikasi tampil di tab Logs, karena `LOG_CHANNEL=stderr`.
