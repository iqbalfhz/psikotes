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

    <dl class="mt-10 grid max-w-md grid-cols-2 divide-x divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
        <div class="px-6 py-5">
            <dt class="text-sm text-gray-500 dark:text-gray-400">Jumlah soal</dt>
            <dd class="mt-1 font-serif text-3xl tabular-nums">{{ $test['question_count'] }}</dd>
        </div>
        <div class="px-6 py-5">
            <dt class="text-sm text-gray-500 dark:text-gray-400">Waktu</dt>
            <dd class="mt-1 font-serif text-3xl tabular-nums">{{ $test['duration_minutes'] }} <span class="font-sans text-base text-gray-500 dark:text-gray-400">menit</span></dd>
        </div>
    </dl>

    <section aria-labelledby="judul-cara" class="mt-12 max-w-2xl">
        <h2 id="judul-cara" class="text-2xl font-medium">Cara mengerjakan</h2>
        <ol class="mt-4 list-decimal space-y-2 pl-5 leading-relaxed text-gray-700 marker:font-serif marker:text-primary-700 dark:text-gray-300 dark:marker:text-primary-300">
            <li>Pilih satu jawaban dari A sampai E untuk setiap soal. Soal yang tidak dijawab dihitung salah.</li>
            <li>Waktu mulai berjalan saat halaman soal dibuka. Kalau waktu habis, jawaban dikirim otomatis.</li>
            <li>Setelah jawaban dikirim, Anda langsung melihat skor dan pembahasan tiap soal.</li>
            <li>Hasil tidak disimpan di server. Kalau halaman hasil ditutup, hasilnya hilang.</li>
        </ol>
    </section>

    <div class="mt-10">
        @if ($hasQuestions)
            <a href="{{ route('tests.take', $test['slug']) }}" class="inline-block rounded-full bg-primary-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
                Mulai mengerjakan
            </a>
        @else
            <p class="font-medium text-gray-700 dark:text-gray-300">Soal untuk tes ini belum tersedia. Silakan kembali lagi nanti.</p>
        @endif
    </div>
</x-layout>
