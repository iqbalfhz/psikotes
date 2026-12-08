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
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">
            Baca angka di setiap pelat titik berwarna. Latihan ini menyaring kesulitan membedakan warna merah dan hijau, jenis buta warna yang paling umum.
        </p>
    </header>

    <dl class="mt-10 grid max-w-md grid-cols-2 divide-x divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
        <div class="px-6 py-5">
            <dt class="text-sm text-gray-500 dark:text-gray-400">Pelat uji</dt>
            <dd class="mt-1 font-serif text-2xl tabular-nums sm:text-3xl">{{ implode(' atau ', array_column($test['modes'], 'plates')) }}</dd>
        </div>
        <div class="px-6 py-5">
            <dt class="text-sm text-gray-500 dark:text-gray-400">Waktu</dt>
            <dd class="mt-1 font-serif text-2xl sm:text-3xl">Bebas</dd>
        </div>
    </dl>

    <div class="mt-12 grid max-w-4xl gap-10 md:grid-cols-2">
        <section aria-labelledby="judul-siapkan">
            <h2 id="judul-siapkan" class="text-2xl font-medium">Siapkan layar dulu</h2>
            <ul class="mt-4 list-disc space-y-2 pl-5 leading-relaxed text-gray-700 marker:text-primary-700 dark:text-gray-300 dark:marker:text-primary-300">
                <li>Naikkan kecerahan layar.</li>
                <li>Matikan mode malam, filter cahaya biru, atau penyesuaian warna otomatis.</li>
                <li>Kerjakan di ruangan yang terang, dengan layar sejauh kira-kira satu lengan.</li>
            </ul>
        </section>

        <section aria-labelledby="judul-cara">
            <h2 id="judul-cara" class="text-2xl font-medium">Cara mengerjakan</h2>
            <ol class="mt-4 list-decimal space-y-2 pl-5 leading-relaxed text-gray-700 marker:font-serif marker:text-primary-700 dark:text-gray-300 dark:marker:text-primary-300">
                <li>Pelat pertama adalah contoh. Angkanya seharusnya terbaca oleh semua orang.</li>
                <li>Ketik angka yang Anda lihat. Kalau tidak ada angka yang terlihat, tekan Tidak terlihat.</li>
                <li>Jawab apa adanya, tanpa menebak. Hasil tidak disimpan di server.</li>
            </ol>
        </section>
    </div>

    <p class="mt-10 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">
        Warna di layar berbeda-beda antarperangkat, jadi hasil latihan ini bukan diagnosis. Untuk kepastian, periksakan mata ke dokter.
        <a href="{{ route('disclaimer') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Baca disclaimer</a>
    </p>

    <section aria-labelledby="judul-pilih" class="mt-12">
        <h2 id="judul-pilih" class="text-2xl font-medium">Pilih panjang tes</h2>
        <ul class="mt-5 grid max-w-2xl gap-4 sm:grid-cols-2">
            @foreach ($test['modes'] as $modeName => $mode)
                <li class="flex flex-col rounded-box bg-white px-6 py-5 shadow-kertas ring-1 ring-gray-950/[0.06] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                    <p class="font-serif text-2xl font-medium">{{ ucfirst($modeName) }}</p>
                    <p class="mt-1 flex-1 text-gray-600 dark:text-gray-300">
                        {{ $mode['plates'] }} pelat uji dan 1 pelat contoh{{ $modeName === 'lengkap' ? '. Hasilnya lebih bisa diandalkan.' : '.' }}
                    </p>
                    <a href="{{ route('color-vision.take', ['mode' => $modeName]) }}" class="mt-5 w-fit rounded-full bg-primary-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
                        Mulai {{ $modeName }}
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <x-history-list :slug="$test['slug']" heading="Hasil sebelumnya" :limit="3" class="mt-14">
        <a href="{{ route('history') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Lihat semua riwayat</a>
    </x-history-list>
</x-layout>
