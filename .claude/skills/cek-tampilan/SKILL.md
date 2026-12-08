---
name: cek-tampilan
description: "Verifikasi visual situs Latihan Psikotes di browser headless dengan satu perintah: screenshot setiap halaman dalam mode terang dan gelap di desktop dan ponsel, plus cek otomatis font Kertas termuat, tidak ada scroll horizontal, tidak ada error console, dan tombol mode (klik, simpan, reload). Pakai setiap kali selesai mengubah tampilan (view Blade, class Tailwind, resources/css, layout, tema Kertas, panel Filament) sebelum menyatakan pekerjaan selesai, dan setiap kali diminta mengecek tampilan, mengambil screenshot, melihat hasil di HP, atau memastikan mode gelap jalan. Jangan merakit screenshot sendiri dengan msedge --screenshot, file:// atau Playwright."
---

# Cek tampilan

CLAUDE.md mewajibkan cek tampilan di mode terang dan gelap sebelum pekerjaan dinyatakan selesai. Skrip `scripts/check.mjs` (Node 22+, tanpa dependensi) mengerjakannya lewat Chrome DevTools Protocol terhadap situs asli di Herd.

Kenapa pakai skrip ini, bukan screenshot buatan sendiri: cara manual sudah pernah gagal di project ini dengan cara yang tidak kelihatan.
- Snapshot dari `file://` membuat font Kertas diblokir CORS, sehingga halaman tampil dengan font sistem.
- `--window-size` di bawah 500px diabaikan Edge, sehingga "tampilan ponsel" sebenarnya selebar 500px.
- `--virtual-time-budget` membuat halaman Livewire (login admin) macet.
- `public/hot` milik dev server yang mati membuat CSS tidak termuat.

Skrip ini memakai emulasi CDP untuk lebar layar dan `prefers-color-scheme`, membuka URL asli (asal yang sama, jadi font termuat), dan memeriksa sumber aset lebih dulu.

## Menjalankan

Dari root project:

```bash
node .claude/skills/cek-tampilan/scripts/check.mjs --out=<folder-scratchpad>/cek-tampilan
```

- `--out`: folder screenshot. Pakai folder scratchpad sesi kalau ada; default-nya `<tmp>/cek-tampilan`.
- `--pages`: daftar halaman dipisah koma, default `/,tes,riwayat,tentang,disclaimer,admin/login`. Untuk perubahan kecil, batasi ke halaman yang kena, misalnya `--pages=/,tes`. Halaman baru harus ditambahkan di sini supaya ikut dicek. Path boleh dengan atau tanpa `/` di depan; konversi path Git Bash sudah ditangani.
- `--base`: default `APP_URL` dari `.env`.
- `--browser`: path Chrome/Edge kalau tidak ditemukan otomatis (atau env `CEK_TAMPILAN_BROWSER`).

Setiap halaman dicek dalam 4 varian: `desktop-terang`, `desktop-gelap` (1280px), `ponsel-terang`, dan `ponsel-gelap` (390px). Tombol mode dicek di halaman publik pertama dalam daftar.

## Sebelum menjalankan

Request pertama ke dev server Vite dan ke Herd bisa butuh belasan detik (kompilasi CSS, cold start), jadi skrip menunggu sampai 30 detik sebelum menyerah. Skrip berhenti (exit 2, baris `BERHENTI`) kalau aset tetap tidak bisa dimuat:
- **`public/hot` ada tapi dev server tidak merespons**: itu proses `npm run dev` milik pengguna. Jangan matikan prosesnya dan jangan hapus `public/hot`. Sampaikan ke pengguna dan minta dia menjalankan ulang `npm run dev`.
- **Tidak ada `public/hot` maupun `public/build`**: jalankan `npm run build`, lalu ulangi.

Kalau dev server tidak jalan, perubahan CSS atau view baru terlihat setelah `npm run build`. Kalau dev server jalan, build tidak perlu.

## Membaca hasil

Satu baris per halaman dan varian: `OK` atau `MASALAH` beserta alasannya. Exit code 1 berarti ada `MASALAH`.

| Pesan | Artinya biasanya |
| --- | --- |
| `class .dark tidak ada padahal perangkat gelap` | Script mode di `<head>` layout tidak jalan, atau halaman tidak memakai `<x-layout>`. |
| `font belum termuat` | Halaman tidak memuat `app.css` atau tema Filament. Kalau halamannya memang tidak memakai judul serif, catat alasannya dan abaikan. |
| `scroll horizontal` | Ada elemen yang lebih lebar dari layar, hampir selalu di varian ponsel: tabel tanpa `overflow-x-auto`, teks panjang tanpa wrap, atau lebar tetap. |
| `error console` | Error JavaScript atau resource gagal dimuat (404). |

Cek otomatis tidak melihat tata letak yang rusak, kontras rendah, teks bertumpuk, atau warna yang lupa diberi varian `dark:`. Karena itu, setelah skrip selesai, buka screenshot halaman yang diubah dengan Read (keempat variannya) dan lihat sendiri. Contoh yang dicari:
- elemen menempel ke tepi atau terpotong di ponsel;
- teks atau latar yang tidak berubah di mode gelap;
- bentuk tombol atau badge yang tidak konsisten dengan halaman lain.

Lencana "Edit with Herd" di screenshot adalah overlay Herd Studio di lokal, bukan bagian situs. Karena posisinya fixed, ia bisa muncul di tengah screenshot halaman penuh.

## Melapor ke pengguna

Sebutkan halaman dan varian yang dicek, setiap `MASALAH` beserta perbaikannya, dan temuan dari melihat screenshot. Tulis path folder screenshot secara lengkap. Kalau ada cek yang dilewati, misalnya karena dev server mati, katakan dengan jelas bahwa tampilan belum terverifikasi.
