@php
    $modeLabels = ['singkat' => 'Singkat', 'sedang' => 'Sedang'];
@endphp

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

    <div class="mt-12 grid max-w-4xl gap-10 md:grid-cols-[1fr_auto] md:items-start">
        <section aria-labelledby="judul-cara">
            <h2 id="judul-cara" class="text-2xl font-medium">Cara mengerjakan</h2>
            <ol class="mt-4 list-decimal space-y-2 pl-5 leading-relaxed text-gray-700 marker:font-serif marker:text-primary-700 dark:text-gray-300 dark:marker:text-primary-300">
                <li>Jumlahkan dua angka yang berdekatan, dari atas ke bawah.</li>
                <li>Ketik hanya digit terakhir hasilnya. Misalnya 7 + 8 = 15, ketik 5.</li>
                <li>Saat waktu satu lajur habis, lajur berikutnya muncul otomatis. Lanjutkan dari atas lajur baru.</li>
                <li>Kerjakan secepat dan seteliti mungkin. Lajur memang tidak dirancang untuk bisa diselesaikan.</li>
            </ol>
            <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">Pakai tombol angka di layar atau keyboard. Jawaban terakhir di lajur yang sedang berjalan bisa dihapus.</p>
        </section>

        <figure aria-label="Contoh satu pasangan" class="w-fit rounded-box bg-white px-7 py-5 shadow-kertas ring-1 ring-gray-950/[0.06] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
            <div aria-hidden="true" class="grid grid-cols-[auto_auto] items-center gap-x-5 font-serif text-3xl tabular-nums">
                <span>7</span><span></span>
                <span></span><span class="text-primary-700 dark:text-primary-300">5</span>
                <span>8</span><span></span>
            </div>
            <figcaption class="mt-3 text-sm text-gray-600 dark:text-gray-400">7 + 8 = 15, tulis 5</figcaption>
        </figure>
    </div>

    <section aria-labelledby="judul-pilih" class="mt-12">
        <h2 id="judul-pilih" class="text-2xl font-medium">Pilih lama latihan</h2>
        <ul class="mt-5 grid max-w-2xl gap-4 sm:grid-cols-2">
            @foreach ($test['modes'] as $modeName => $mode)
                <li class="flex flex-col rounded-box bg-white px-6 py-5 shadow-kertas ring-1 ring-gray-950/[0.06] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                    <p class="font-serif text-2xl font-medium">{{ $modeLabels[$modeName] ?? ucfirst($modeName) }}</p>
                    <p class="mt-1 text-gray-600 dark:text-gray-300">
                        {{ $mode['columns'] }} lajur × {{ $mode['seconds'] }} detik,
                        sekitar {{ (int) ceil($mode['columns'] * $mode['seconds'] / 60) }} menit
                    </p>
                    <a href="{{ route('kraepelin.take', ['mode' => $modeName]) }}" class="mt-5 w-fit rounded-full bg-primary-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
                        Mulai {{ strtolower($modeLabels[$modeName] ?? $modeName) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <x-history-list :slug="$test['slug']" heading="Hasil sebelumnya" :limit="3" class="mt-14">
        <a href="{{ route('history') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Lihat semua riwayat</a>
    </x-history-list>

    <p class="mt-10 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">
        Hasilnya berupa gambaran kecepatan, ketelitian, keajegan, dan ketahanan kerja Anda pada latihan ini, bukan skor resmi. Setiap lembaga memakai norma penilaiannya sendiri.
        <a href="{{ route('disclaimer') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Baca disclaimer</a>
    </p>
</x-layout>
