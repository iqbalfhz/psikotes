# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

# Aturan project

Latihan Psikotes: situs latihan psikotes kerja dan tes buta warna, gratis tanpa login. Panel admin Filament di `/admin` memakai tema Kertas.

## Tes dan verifikasi sebelum selesai

- Jangan menyatakan pekerjaan selesai sebelum terverifikasi.
- Jalankan tes yang relevan (per file atau `--filter`) dan Pint untuk file PHP yang diubah; lihat bagian Perintah.
- Untuk perubahan tampilan, jalankan skill `cek-tampilan` (mode terang dan gelap, desktop dan ponsel). Halaman publik dibuat mengikuti skill `halaman-publik`.
- Kalau ada tes yang gagal atau langkah yang dilewati, laporkan apa adanya.

## Komentar kode

- Komentar cukup 1 sampai 2 baris, dan hanya untuk hal yang tidak jelas dari kodenya.

## Versi

- Pakai versi stabil terbaru. Untuk software yang punya jalur LTS (Node.js, MySQL, Ubuntu), pakai LTS terbaru.
- Di Windows, `composer.bat` membuang karakter `^`. Periksa constraint di `composer.json` setelah `composer require`.

## Pesan commit

- Satu kalimat singkat, tanpa poin atau daftar.

# Perintah

- Aset: `npm run dev`. `composer run dev` ikut menjalankan `serve` dan `queue:listen`; queue hanya perlu kalau ada job antrean (driver `database`).
- Satu tes: `php artisan test --compact --filter="marks only the current page"` (pakai teks deskripsi `it()`).
- Pint dan Pest dipanggil lewat `php` (`php vendor/bin/pint --dirty --format agent`). Di mesin pengembang, `php` di Git Bash adalah alias ke `php.bat` milik Herd, dan shebang `vendor/bin/*` maupun `timeout php` tidak mengenal alias.
- Setelah menambah Resource, Page, atau Widget Filament: `php artisan shield:generate --resource=NamaResource --panel=admin --option=policies_and_permissions --ignore-existing-policies --no-interaction` (atau `--page=`). Tanpa `--ignore-existing-policies`, policy yang sudah ada ditulis ulang dari stub. Untuk Widget, `--widget=` error di Shield 4.3.1 (`Undefined array key "class"`), jadi pakai `--all` dengan opsi yang sama.
- Membuat admin pertama (interaktif, dijalankan pemilik project): `php artisan make:filament-user`, lalu `php artisan shield:super-admin --panel=admin`. Admin berikutnya dibuat lewat menu Pengguna di panel.

# Arsitektur

- **Token Kertas ada di dua sisi dan harus diubah bersamaan.** Admin: palet `gray`/`primary`/`danger` dan nama font di `app/Providers/Filament/AdminPanelProvider.php`, sedangkan radius, latar, bayangan, dan `@import` font di `resources/css/filament/admin/theme.css`. Publik: blok `@theme` dan `@import` font di `resources/css/app.css`.
- **Halaman publik** statis berupa `Route::view` ke `resources/views/pages/`. Halaman tes (`/tes/{slug}`, `/kerjakan`, `/hasil`) lewat `TestController`, kecuali tes buta warna (`color-vision.*`, `ColorVisionTestController`), tes koran (`kraepelin.*`, `KraepelinTestController`), dan penalaran gambar (`figure-reasoning.*`, `FigureReasoningTestController`) yang punya route eksplisit, didaftarkan sebelum route `{slug}`. Semuanya memakai `<x-layout title="..." description="...">`. Halaman yang perlu tampil di menu juga ditambahkan ke `$navigation` di `resources/views/components/layout.blade.php`. Halaman publik baru juga ditambahkan ke `SitemapController`.
- **SEO dan halaman error.** Layout menulis canonical, Open Graph, dan favicon; halaman kerjakan dan hasil memakai `:indexable="false"` (`noindex`). `sitemap.xml` dan `robots.txt` dibuat `SitemapController`; jangan buat `public/robots.txt`, karena file statis menang atas route. Halaman error ada di `resources/views/errors` dan memakai `x-error-page`.
- **Header keamanan** (`app/Http/Middleware/SecurityHeaders.php`, global). Halaman publik mendapat CSP ketat dengan nonce Vite; script inline baru wajib memakai `nonce="{{ Vite::cspNonce() }}"`, sedangkan atribut `style` tetap boleh (grafik koran). Route `filament.*` hanya mendapat CSP longgar, karena Filament butuh `unsafe-eval`. Di lingkungan `local` header tidak dipasang, karena Herd Studio dan Boost menyisipkan script inline. Proxy tepercaya di `bootstrap/app.php` hanya jaringan lokal dan privat (tempat `cloudflared` masuk), dan hanya untuk `X-Forwarded-For`/`Proto`; `X-Forwarded-Host` diabaikan karena Cloudflare meneruskannya dari pengunjung. Di produksi semua URL dibentuk dari `APP_URL`. Route kerjakan dan hasil memakai `throttle:tes` (60 per menit per IP, di `AppServiceProvider`); route baru jenis itu harus ikut, dan ada tes yang memeriksanya.
- **Deploy**: Coolify dengan FrankenPHP, diakses lewat Cloudflare Tunnel ke `127.0.0.1:8093` (bukan lewat Traefik); panduannya di `docs/deploy.md`. Image dibuat dari `Dockerfile` dan folder `docker/`. Workflow `docker.yml` membangun image lalu menjalankan smoke test di setiap push; perintah baru di panduan sebaiknya ikut dijalankan di workflow itu.
- **Tes dan soal.** Daftar tes ada di `config/psikotes.php`, dan `format` menentukan mesinnya. `pilihan-ganda`: soal teks A–E lewat `TestController`, dari kelas di `generator` (Deret angka, Hitung cepat, Ketelitian) atau dari tabel `questions` (kolom `test` berisi slug) yang dikelola di admin "Bank soal". Form admin hanya menawarkan tes tanpa `generator`. Pengunjung memilih jumlah soal dari `lengths` (jumlah soal => menit, lewat `?jumlah=`); tes bank hanya menawarkan jumlah yang soal aktifnya cukup, jadi untuk membuka tes bank isi soal lalu ubah status ke `tersedia`. `QuestionSeeder` memakai `firstOrCreate` per body, jadi aman dijalankan ulang di produksi tanpa menimpa soal yang diubah di admin; perbaikan soal lama dilakukan lewat admin. Widget dasbor "Ringkasan tes" (`TestOverview`) memakai `TestController::offeredLengths()` yang sama. `pelat-warna`: pelat dibuat kode (`demo_number`, `numbers`, `modes` berisi jumlah pelat uji dan batas salah untuk "ulangi", lewat `?mode=`). `koran`: lajur angka dibuat kode (`digits_per_column`, `modes` berisi jumlah lajur dan detik per lajur). `gambar`: soal gambar dibuat kode, dengan `lengths` yang sama. Urutan tes di config dipakai untuk penomoran di beranda dan `/tes`, jadi tes satu kategori harus berdampingan. Test suite mencari tes lewat slug (`testConfigKey()` di `tests/Pest.php`), bukan indeks, supaya menyisipkan tes tidak mematahkannya.
- **Hasil tes tidak disimpan di server** (situs menjanjikannya ke pengunjung). `take` menyisipkan token `Crypt` (jumlah soal, waktu mulai, dan seed atau ID soal bank; tipe, angka, dan seed setiap pelat; atau seed dan mode lajur koran); `grade` mendekripsi lalu menilai tanpa menulis ke database. Kunci, pembahasan, dan angka pelat baru dikirim setelah jawaban masuk. Menambah penyimpanan hasil butuh keputusan pemilik project.
- **Bagian bersama mesin tes** (`app/Support`). `TestCatalog` mencari tes di config dan menyimpan konstanta status dan format; `SessionToken` membuat dan membuka token `Crypt`, ID percobaan, dan seed; `ChoiceResults` menilai tes pilihan ganda dan gambar; `Chance` berisi helper acak untuk generator. Generator harus tetap memanggil `getInt` dengan urutan yang sama, supaya seed yang sama tetap menghasilkan soal yang sama. View pilihan ganda dan gambar memakai `x-choice-test-form`, `x-choice-result-summary`, dan `x-answer-badge`; tombol utama memakai `x-button`. JS publik dipecah per fitur di `resources/js/` dan diimpor `app.js`; akses `localStorage` lewat `storage.js`.
- **Riwayat di browser** (`/riwayat`, `noindex`, tidak masuk sitemap). Halaman hasil memakai `x-history-entry`, yang membawa ringkasan teks (detail, skor, keterangan) di `data-history-entry` dengan ID `hash('xxh128', token)`, jadi halaman yang dikirim ulang tidak tercatat dua kali. `resources/js/history.js` menyimpannya di `localStorage['riwayat']` (20 terakhir per tes; kalau penyimpanan penuh atau diblokir, kalimat cadangan di `x-history-entry` ditampilkan) dan mengisi `x-history-list` di `/riwayat` dan di halaman pengantar tiap tes (3 terakhir). JS hanya meng-clone `<template>` dan mengisi `textContent`, dan entri yang bentuknya tidak sesuai dibuang, karena isi storage tidak bisa dipercaya. Mesin tes baru harus ikut memanggil kedua komponen.
- **Pelat buta warna** (`app/ColorVision`). `Palette` menggeser warna angka dari warna latar hanya sepanjang satu sumbu cone (L untuk protan, M untuk deutan) memakai model Viénot 1999. Variasi terang dan kroma harus dipakai bersama oleh angka dan latar; kalau diacak terpisah, angka bisa terbaca dari perbedaan terang. `PlateGenerator` deterministik dari seed, dan SVG-nya dicetak tanpa escape karena hanya berisi angka dan kode warna. Tes unit memeriksa warna dengan matriks Machado 2009 yang independen; untuk cek visual, potret pelat dengan `Emulation.setEmulatedVisionDeficiency` dari CDP.
- **Tes koran** (`app/Kraepelin/Sheet`). Lajur angka 1–9 deterministik dari seed; `Sheet::score` menghitung per lajur dan keempat aspek (kecepatan, ketelitian, keajegan, ketahanan). Halaman kerjakan butuh JS (hitung mundur, waktu per lajur, `beforeunload` selama tes berjalan). Grafik hasil di `x-kraepelin-chart` memakai token `chart`/`chart-dark` yang lolos validator skill `dataviz`.
- **Soal angka buatan kode** (`app/NumberSeries`, `app/Arithmetic`). Keduanya deterministik dari seed dan membagikan jenis soal dari dek acak, jadi setiap jenis muncul sebelum ada yang berulang. `NumericOptions` menyusun lima pilihan urut naik dengan posisi kunci acak. Tes unit memeriksa kunci tanpa memakai generatornya: deret dengan sekumpulan aturan independen (semua aturan yang cocok harus meramalkan kunci), hitung cepat dengan evaluator notasi Indonesia.
- **Soal ketelitian** (`app/DataComparison`). Satu data (nama, alamat, telepon, rekening, kode, nominal, atau tanggal) dengan lima pilihan, dibagikan dari dek `QuestionDeck` yang sama. Empat pengecoh berbeda tepat satu suntingan dari data: ganti atau tukar huruf/angka sekelas, sedangkan hilang atau ganda hanya untuk huruf kecil di jenis teks. Label tetap (`Jl.`, `No.`, `08`, `Rp`, `pukul`) tidak pernah disunting, dan pengecoh harus tetap mungkin (tanggal nyata, nominal dan nomor rumah tanpa nol di depan), supaya bedanya tidak ketahuan tanpa membandingkan. Tes unit memeriksanya dengan jarak suntingan OSA yang ditulis ulang di tes.
- **Penalaran gambar** (`app/FigureReasoning`). `QuestionGenerator` membuat soal deret, analogi, dan `beda` (cari gambar yang berbeda, tanpa baris soal) bergiliran dari seed. Gambar berupa panah, segitiga, L, bendera, atau setengah lingkaran dengan atribut jumlah, putaran, isian, dan cermin. Hanya L dan bendera (`ASYMMETRIC_SHAPES`) yang boleh dicerminkan atau memulai analogi yang memakai putaran, karena pada bentuk simetris cermin sama dengan putaran. `FigureRenderer` mencetak SVG `currentColor` tanpa escape (isinya hanya angka dan id buatan kode); id arsir harus unik per halaman. Tes unit memeriksa kunci dengan pemeriksa independen untuk ratusan seed.
- **Mode gelap publik** memakai class `.dark` di `<html>` dan `localStorage['theme']`. Panel Filament memakai kunci sendiri, `filament:theme:mode`. Setiap warna di halaman publik butuh varian `dark:`.
- **Akses admin**: `User::canAccessPanel()` hanya mengizinkan role Shield `super_admin` atau `panel_user`. `HasPanelShield` sengaja tidak dipakai karena trait itu memberi `panel_user` ke setiap user baru. Permission Shield berformat `Aksi:Model`, misalnya `ViewAny:Question`. Super admin tidak lolos lewat Gate (`define_via_gate` false); ia mendapat permission saat `shield:generate` dijalankan, jadi tes Filament memberi permission secara eksplisit (helper `panelUserWith()` di `tests/Pest.php`). Menu Pengguna dijaga `UserPolicy` dan `UserForm`: role `super_admin` dan akun super admin hanya bisa diubah oleh super admin, role akun sendiri tidak bisa diubah, akun sendiri tidak bisa dihapus, dan tidak ada hapus massal. Opsi role yang disembunyikan tetap diperiksa ulang saat disimpan, karena Filament tidak memvalidasi ID yang dikirim terhadap query opsi.
- **Tes Feature** memakai `LazilyRefreshDatabase` dan fixture hot file Vite yang dipasang global di `tests/Pest.php`, jadi tag aset dirender ke `http://vite.test/...` dan tes tidak butuh build. CI (`.github/workflows`) tetap menjalankan build, lalu `pint --test` untuk seluruh repo.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.6. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
