<x-layout title="Riwayat" description="Ringkasan hasil latihan yang tersimpan di browser ini." :indexable="false">
    <header class="max-w-2xl">
        <h1 class="text-4xl font-medium sm:text-5xl">Riwayat latihan</h1>
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">
            Ringkasan hasil latihan disimpan di browser ini saja, tidak di server. Riwayat tidak ikut pindah ke browser atau perangkat lain, dan hilang kalau data situs di browser dihapus. Setiap tes menyimpan 20 hasil terakhir.
        </p>
    </header>

    <noscript>
        <p class="mt-12 max-w-xl font-medium text-gray-700 dark:text-gray-300">Riwayat dibaca dari penyimpanan browser, jadi halaman ini butuh JavaScript.</p>
    </noscript>

    <div data-history-empty hidden class="mt-12 max-w-xl rounded-box border border-dashed border-gray-950/15 px-6 py-8 dark:border-white/15">
        <p class="font-serif text-2xl font-medium">Belum ada hasil di browser ini.</p>
        <p class="mt-2 text-gray-600 dark:text-gray-300">Ringkasan hasil muncul di sini setelah Anda menyelesaikan sebuah tes.</p>
        <a href="{{ route('tests.index') }}" class="mt-6 inline-block rounded-full bg-primary-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
            Pilih tes
        </a>
    </div>

    <div class="mt-12 flex flex-col gap-12">
        @foreach (config('psikotes.tests') as $test)
            <x-history-list :slug="$test['slug']" :heading="$test['name']">
                @if ($test['status'] === 'tersedia')
                    <a href="{{ route('tests.show', $test['slug']) }}" class="font-medium text-primary-700 underline decoration-primary-300 underline-offset-4 hover:decoration-primary-700 dark:text-primary-300 dark:decoration-primary-700">Latihan lagi</a>
                @endif
            </x-history-list>
        @endforeach
    </div>

    <div data-history-actions hidden class="mt-14 flex max-w-xl flex-wrap items-center gap-x-5 gap-y-3 border-t border-gray-950/[0.08] pt-6 dark:border-white/10">
        <button type="button" data-history-clear class="rounded-full px-5 py-2.5 text-sm font-semibold text-danger ring-1 ring-danger/30 transition hover:bg-danger/10 dark:text-red-300 dark:ring-red-300/30 dark:hover:bg-red-300/10">
            Hapus riwayat
        </button>
        <p class="text-sm text-gray-500 dark:text-gray-400">Menghapus semua hasil di browser ini.</p>
    </div>
</x-layout>
