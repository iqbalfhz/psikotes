---
name: halaman-publik
description: "Pola, token, dan aturan desain Kertas untuk halaman publik Latihan Psikotes (Blade + Tailwind v4): layout <x-layout>, route dan menu, lembar daftar, badge pil, tombol, tautan, pasangan warna mode gelap, isi teks berbahasa Indonesia, dan tes halaman. Pakai setiap kali membuat atau mengubah halaman publik atau view di resources/views/pages dan resources/views/components, mengubah class Tailwind atau resources/css/app.css di sisi publik, atau diminta menambah halaman (halaman tes, hasil, FAQ, kontak) maupun merapikan beranda, daftar tes, tentang, atau disclaimer. Bukan untuk panel admin Filament; untuk itu pakai kertas-theme."
---

# Halaman publik

Situs publik memakai bahasa visual yang sama dengan panel admin (tema Kertas): latar kertas hangat, judul serif, hijau pinus, dan bentuk pil. Tujuan skill ini: halaman baru terasa satu keluarga dengan halaman yang sudah ada, tanpa terlihat seperti buatan AI.

Rujukan hidup ada di `resources/views/pages/` (`home`, `tests`, `about`, `disclaimer`) dan `resources/views/components/layout.blade.php`. Kalau ragu, tiru dari sana.

## Menambah halaman

1. Buat view `resources/views/pages/<nama>.blade.php`, dibungkus `<x-layout title="Judul" description="Satu kalimat untuk meta description.">`. Judul tab otomatis menjadi "Judul · Latihan Psikotes". Untuk beranda, `title` dikosongkan.
2. Tambah route di `routes/web.php`: `Route::view('/<slug>', 'pages.<nama>')->name('<nama-route>');`. URL berbahasa Indonesia (`/tes`, `/tentang`), sedangkan nama route berbahasa Inggris (`tests.index`, `about`), mengikuti yang sudah ada. Halaman yang butuh data dari controller baru boleh memakai controller.
3. Kalau halaman perlu muncul di menu, tambahkan ke array `$navigation` di layout. Halaman turunan seperti `/tes/{slug}` tidak perlu masuk menu.
4. Tes: tambah satu baris ke dataset `renders each public page with its own title` di `tests/Feature/PublicPagesTest.php`, ditambah tes untuk data atau logika yang baru.
5. Verifikasi dengan skill `cek-tampilan` memakai `--pages=` berisi halaman yang baru.

## Token dan pasangan mode gelap

Token didefinisikan di blok `@theme` pada `resources/css/app.css`. Setiap warna harus punya pasangan `dark:`. Pasangan yang sudah dipakai:

| Peran | Terang | Gelap |
| --- | --- | --- |
| Latar halaman | `bg-ground` (sudah di `<body>`) | `dark:bg-gray-950` |
| Lembar atau kartu | `bg-white shadow-kertas ring-1 ring-gray-950/[0.06]` | `dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]` |
| Pemisah | `divide-gray-950/[0.06]`, `border-gray-950/[0.08]` | `dark:divide-white/[0.07]`, `dark:border-white/10` |
| Teks utama dan judul | bawaan `<body>` (`text-gray-900`) | bawaan (`text-gray-100`); judul di dalam teks abu: `dark:text-white` |
| Teks pendukung | `text-gray-600` | `dark:text-gray-300` |
| Label dan meta | `text-gray-500` | `dark:text-gray-400` |
| Aksen atau tautan hijau | `text-primary-700` | `dark:text-primary-300` |
| Tombol utama | `bg-primary-700 text-white hover:bg-primary-800` | `dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200` |
| Badge status tes | komponen `<x-test-status :status="...">` (Tersedia: hijau; Segera tersedia: abu) | sudah termasuk |
| Bahaya atau error | `text-danger` | sama |

Radius sengaja dibedakan per jenis elemen, jangan disamakan semua:
- `rounded-box` (1rem) untuk lembar dan kartu besar;
- `rounded-field` (0.625rem) untuk kotak kecil dan input;
- `rounded-full` untuk tombol, badge, dan item nav.

`shadow-kertas` hanya untuk lembar, bukan untuk setiap elemen.

`h1`–`h3` otomatis serif (Newsreader) lewat base layer; teks lain sans (Plus Jakarta Sans). Angka urut memakai `font-serif tabular-nums`.

Kalau token diubah, sisi admin ikut diubah (lihat bagian Arsitektur di CLAUDE.md).

## Pola yang sudah ada

Kepala halaman (`tests.blade.php`):

```blade
<header class="max-w-2xl">
    <h1 class="text-4xl font-medium sm:text-5xl">Daftar tes</h1>
    <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">…</p>
</header>
```

Lembar daftar (`home.blade.php` dan `tests.blade.php`):

```blade
<ol class="mt-6 divide-y divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
    <li class="flex items-center gap-4 px-5 py-4 sm:gap-6 sm:px-6">…</li>
</ol>
```

Label kategori: `font-sans text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400`.

Tautan di dalam teks: `font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600`. Versi hijau ada di `about.blade.php`.

Daftar bernomor dengan angka serif hijau: `disclaimer.blade.php`.

Motif khas situs adalah lembar jawaban (LJK) dari CSS di beranda. Kalau butuh hiasan, kembangkan metafora kertas ujian ini, bukan ilustrasi atau foto.

## Isi teks

- Bahasa Indonesia baku dengan sapaan "Anda". Judul memakai huruf kapital hanya di awal kalimat ("Daftar tes", bukan "Daftar Tes").
- Hanya fakta yang benar. Tidak ada statistik, testimoni, jumlah pengguna, atau klaim fitur yang belum ada. Kalau isi belum diketahui, tanyakan ke pengguna atau tandai jelas sebagai placeholder.
- Hindari kata promosi kosong ("terbaik", "seamless", "solusi lengkap").
- Tes berstatus "Segera tersedia" sampai soal dan mesinnya siap. Daftar tes ada di `config/psikotes.php` (tes satu kategori harus berdampingan); soal pilihan ganda di tabel `questions`, pelat buta warna dibuat kode. Hasil tes tidak disimpan di server; hanya ringkasannya yang tersimpan di browser pengunjung (halaman Riwayat). Jangan tulis klaim yang bertentangan dengan itu.

## Yang dihindari

Ini aturan desain pemilik project:
- gradasi ungu-biru, glassmorphism, emoji di judul atau tombol;
- hero generik dengan tiga kartu fitur berikon, testimoni karangan, statistik palsu, dan foto stok;
- radius dan bayangan yang sama di semua elemen, serta animasi fade-up di setiap section.

Bangun halaman dari tipografi dan informasi asli project.

## Aksesibilitas dan ponsel

- Elemen interaktif harus `<a href>` atau `<button>` sungguhan. Tombol ikon wajib punya `aria-label`, dan SVG hiasan diberi `aria-hidden="true"`.
- Teks isi minimal `text-gray-600` di atas latar terang. `text-gray-400` hanya untuk angka atau hiasan.
- Status (benar, salah, terbaca) selalu ditulis dengan teks, bukan dibedakan dengan warna saja, karena situs ini juga dipakai orang buta warna.
- Gambar yang warnanya harus akurat, seperti pelat buta warna, tetap berada di atas latar terang miliknya sendiri di mode gelap.
- Grafik: muat skill `dataviz` dulu. Pola yang ada: `resources/views/components/kraepelin-chart.blade.php`. Garis berupa SVG dengan `preserveAspectRatio="none"`, sedangkan label, penanda, dan tooltip berupa HTML berposisi persen, supaya teks tetap terbaca di ponsel. Warna seri memakai token `chart`/`chart-dark`, dan setiap grafik disertai tabel angka.
- Halaman harus rapi di lebar 390px. Pakai `flex-wrap` atau grid dengan breakpoint `sm:`/`md:`, sembunyikan info sekunder di layar kecil (contoh: kolom kategori `hidden md:inline` di beranda), dan bungkus tabel lebar dengan `overflow-x-auto`.

## JavaScript

Halaman publik tidak memakai Alpine atau Livewire. JS kecil ditulis per fitur di `resources/js/` (vanilla, diimpor `app.js`) dan ditempelkan ke markup lewat data attribute, seperti `data-theme-toggle`. Script yang harus jalan sebelum CSS dimuat (contohnya pemasang mode gelap) ada inline di `<head>` layout.

Di produksi berlaku CSP ketat, jadi script inline wajib memakai `nonce="{{ Vite::cspNonce() }}"`, dan atribut `onclick` dan sejenisnya tidak jalan. Atribut `style` masih boleh. Di lokal CSP tidak aktif, jadi kesalahan ini tidak terlihat saat `cek-tampilan`; tes `SecurityHeadersTest` memeriksa nonce di layout.
