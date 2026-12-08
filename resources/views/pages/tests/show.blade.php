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

    <section aria-labelledby="judul-cara" class="mt-10 max-w-2xl">
        <h2 id="judul-cara" class="text-2xl font-medium">Cara mengerjakan</h2>
        <ol class="mt-4 list-decimal space-y-2 pl-5 leading-relaxed text-gray-700 marker:font-serif marker:text-primary-700 dark:text-gray-300 dark:marker:text-primary-300">
            <li>Pilih satu jawaban dari A sampai E untuk setiap soal. Soal yang tidak dijawab dihitung salah.</li>
            <li>Waktu mulai berjalan saat halaman soal dibuka. Kalau waktu habis, jawaban dikirim otomatis.</li>
            <li>Setelah jawaban dikirim, Anda langsung melihat skor dan pembahasan tiap soal.</li>
            <li>Hasil tidak disimpan di server. Ringkasan skor tersimpan di Riwayat pada browser ini, sedangkan pembahasan hilang kalau halaman hasil ditutup.</li>
        </ol>
    </section>

    @if ($lengths === [])
        <p class="mt-10 font-medium text-gray-700 dark:text-gray-300">Soal untuk tes ini belum tersedia. Silakan kembali lagi nanti.</p>
    @else
        <x-length-picker :lengths="$lengths" route="tests.take" :parameters="['slug' => $test['slug']]" class="mt-12" />
    @endif

    <x-history-list :slug="$test['slug']" heading="Hasil sebelumnya" :limit="3" class="mt-14">
        <a href="{{ route('history') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Lihat semua riwayat</a>
    </x-history-list>
</x-layout>
