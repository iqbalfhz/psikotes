# Panduan deploy

Panduan ini memasang Latihan Psikotes di server Coolify. Aplikasi berjalan di FrankenPHP, dan pengunjung masuk lewat Cloudflare. Ikuti dari atas ke bawah.

Jalur request: pengunjung → Cloudflare → Traefik (proxy bawaan Coolify) → container aplikasi (FrankenPHP, port 8080) → MySQL.

Image dibuat dari `Dockerfile` di root repo. Isinya:
- PHP dengan `php.ini-production`;
- aset Vite yang sudah di-build;
- konfigurasi di folder `docker/`.

Saat container mulai, `docker/start.sh` menyimpan cache konfigurasi, route, view, dan komponen Filament, lalu menjalankan FrankenPHP. Queue worker dan scheduler tidak dibutuhkan.

## Yang perlu disiapkan

- Server dengan Coolify, Docker Engine 28.0.1 atau lebih baru (lihat bagian IPv6).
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
| Domains | `https://<domain>` |
| Health check | aktif, path `/up`, port `8080` (image sudah berisi `curl`) |
| Post-deployment command | lihat di bawah |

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

## 5. Cloudflare

1. **DNS.** Buat record `A` ke IP server, ditambah `AAAA` kalau server punya IPv6. Status: Proxied (awan oranye).
2. **SSL/TLS → Overview.** Pilih Full (strict).
3. **SSL/TLS → Origin Server → Create Certificate.**
   - Hostname `<domain>` dan `*.<domain>`, masa berlaku 15 tahun.
   - Simpan sertifikat ke `/data/coolify/proxy/certs/origin.pem` dan private key ke `/data/coolify/proxy/certs/origin.key` di server. Salin lewat SSH, lalu jalankan `chmod 600` pada key.
   - Di Coolify, buka Servers → server Anda → Proxy → Dynamic Configurations. Tambahkan file `cloudflare-origin.yaml`:

     ```yaml
     tls:
       certificates:
         - certFile: /traefik/certs/origin.pem
           keyFile: /traefik/certs/origin.key
     ```

     Folder `/data/coolify/proxy` terpasang sebagai `/traefik` di container Traefik. Karena sertifikat ini mencakup domain aplikasi, Traefik memakainya dan tidak meminta sertifikat Let's Encrypt. Rinciannya ada di [dokumentasi Coolify](https://coolify.io/docs/knowledge-base/cloudflare/origin-cert).
4. **SSL/TLS → Edge Certificates.** Aktifkan Always Use HTTPS. HSTS tidak perlu diaktifkan di Cloudflare, karena aplikasi sudah mengirimnya sendiri (1 tahun, tanpa subdomain).
5. **Firewall (disarankan).** Buka port 80 dan 443 hanya untuk [rentang IP Cloudflare](https://www.cloudflare.com/ips/). Pakai firewall dari penyedia server, bukan `ufw`, karena port yang dibuka Docker tidak melewati aturan `ufw`.

## 6. IP pengunjung asli

Laravel hanya memercayai header `X-Forwarded-*` dari jaringan privat dan rentang IP Cloudflare (daftarnya di `bootstrap/app.php`). Traefik juga harus memercayai Cloudflare. Tanpa itu, Traefik mengganti `X-Forwarded-For` dengan alamat Cloudflare. Akibatnya, semua pengunjung tampak berasal dari Cloudflare, dan batas 60 request per menit per IP di halaman tes berlaku untuk banyak orang sekaligus.

1. Buka Servers → server Anda → Proxy → Configuration.
2. Di daftar `command`, cari `--entrypoints.http.address=:80` dan `--entrypoints.https.address=:443`. Tambahkan dua baris di bawahnya. Kalau nama entrypoint di konfigurasi Anda bukan `http`/`https`, sesuaikan.

   ```yaml
   - '--entrypoints.http.forwardedHeaders.trustedIPs=173.245.48.0/20,103.21.244.0/22,103.22.200.0/22,103.31.4.0/22,141.101.64.0/18,108.162.192.0/18,190.93.240.0/20,188.114.96.0/20,197.234.240.0/22,198.41.128.0/17,162.158.0.0/15,104.16.0.0/13,104.24.0.0/14,172.64.0.0/13,131.0.72.0/22,2400:cb00::/32,2606:4700::/32,2803:f800::/32,2405:b500::/32,2405:8100::/32,2a06:98c0::/29,2c0f:f248::/32'
   - '--entrypoints.https.forwardedHeaders.trustedIPs=173.245.48.0/20,103.21.244.0/22,103.22.200.0/22,103.31.4.0/22,141.101.64.0/18,108.162.192.0/18,190.93.240.0/20,188.114.96.0/20,197.234.240.0/22,198.41.128.0/17,162.158.0.0/15,104.16.0.0/13,104.24.0.0/14,172.64.0.0/13,131.0.72.0/22,2400:cb00::/32,2606:4700::/32,2803:f800::/32,2405:b500::/32,2405:8100::/32,2a06:98c0::/29,2c0f:f248::/32'
   ```

3. Simpan, lalu Restart Proxy.

**Cek hasilnya:**
1. Dari ponsel, buka `https://<domain>/cdn-cgi/trace` dan catat baris `ip=`.
2. Dari ponsel yang sama, buka beranda situs.
3. Di Terminal aplikasi, jalankan:

   ```sh
   php artisan tinker --execute 'echo DB::table("sessions")->orderByDesc("last_activity")->value("ip_address");'
   ```

Hasilnya harus sama dengan `ip=` tadi:
- **Alamat Cloudflare** yang muncul: periksa lagi langkah Traefik.
- **Alamat gateway Docker** (misalnya `10.0.1.1` atau `172.18.0.1`): lihat bagian berikut.

Kalau Cloudflare mengubah daftar IP-nya, perbarui `bootstrap/app.php` dan konfigurasi Traefik bersamaan.

## 7. IPv6

Coolify versi lama membuat jaringan Docker `coolify` tanpa IPv6. Akibatnya, pengunjung IPv6 tampak memakai alamat gateway Docker. Cek di server:

```sh
docker network inspect coolify --format 'IPv6: {{.EnableIPv6}}'
```

Kalau hasilnya `false`, ikuti [langkah dari Coolify](https://coolify.io/docs/troubleshoot/applications/wrong-client-ip) untuk membuat ulang jaringan dengan IPv6 (butuh Docker Engine 28.0.1 atau lebih baru). Setelah itu, restart proxy dan deploy ulang aplikasi.

## 8. Update dan perawatan

- **Update.** Push ke `main` setelah workflow `tests`, `lint`, dan `docker` hijau, lalu Deploy di Coolify (atau biarkan auto deploy kalau diaktifkan). Image dibangun ulang, dan post-deployment command menjalankan migration baru.
- **Mode perawatan.** Di Terminal, jalankan `php artisan down`. Pengunjung melihat halaman 503 berbahasa Indonesia sampai Anda menjalankan `php artisan up`. Status ini tersimpan di dalam container, jadi deploy berikutnya otomatis mengakhirinya.
- **Log.** Error aplikasi tampil di tab Logs, karena `LOG_CHANNEL=stderr`.
