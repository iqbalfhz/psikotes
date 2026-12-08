<x-layout :title="$test['name']" :description="$test['description']">
    <a href="{{ route('tests.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">&larr; Daftar tes</a>

    @if (session('status'))
        <p role="status" class="mt-6 max-w-2xl rounded-field bg-danger/10 px-4 py-3 text-sm font-medium text-danger dark:bg-danger/20 dark:text-red-200">
            {{ session('status') }}
        </p>
    @endif

    <header class="mt-8 max-w-2xl">
        <p class="text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400">{{ $test['category'] }}</p>
        <h1 class="mt-3 text-4xl font-medium sm:text-5xl">{{ $test['name'] }}</h1>
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ $test['description'] }}</p>
    </header>

    <section aria-labelledby="judul-cara" class="mt-12 max-w-2xl">
        <h2 id="judul-cara" class="text-2xl font-medium">Cara mengerjakan</h2>
        <ol class="mt-4 list-decimal space-y-2 pl-5 leading-relaxed text-gray-700 marker:font-serif marker:text-primary-700 dark:text-gray-300 dark:marker:text-primary-300">
            <li>Soal deret menampilkan empat gambar berurutan. Pilih gambar kelima yang melanjutkan polanya.</li>
            <li>Pada soal analogi (A : B = C : ?), cari perubahan dari gambar pertama ke gambar kedua, lalu terapkan perubahan yang sama ke gambar ketiga.</li>
            <li>Pada soal mencari yang berbeda, empat gambar punya kesamaan dan satu tidak. Gambar yang hanya diputar dianggap sama, tetapi bayangan cermin dianggap berbeda.</li>
            <li>Perhatikan arah putar, jumlah bangun, dan isiannya (kosong, arsir, atau penuh).</li>
            <li>Waktu mulai berjalan saat halaman soal dibuka. Kalau waktu habis, jawaban dikirim otomatis. Soal yang tidak dijawab dihitung salah.</li>
        </ol>
    </section>

    <x-length-picker :lengths="$test['lengths']" route="figure-reasoning.take" class="mt-12" />

    <x-history-list :slug="$test['slug']" heading="Hasil sebelumnya" :limit="3" class="mt-14">
        <a href="{{ route('history') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Lihat semua riwayat</a>
    </x-history-list>

    <p class="mt-10 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">
        Soal dibuat acak setiap kali latihan dimulai, dan hasilnya tidak disimpan di server. Bentuk soal di tes sungguhan bisa berbeda.
        <a href="{{ route('disclaimer') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Baca disclaimer</a>
    </p>
</x-layout>
