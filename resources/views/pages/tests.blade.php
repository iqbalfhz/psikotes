@php
    use App\Support\TestCatalog;

    $testsByCategory = TestCatalog::all()->groupBy('category');
    $number = 0;
@endphp

<x-layout title="Daftar tes" description="Daftar latihan psikotes kerja dan tes buta warna yang sedang disiapkan.">
    <header class="max-w-2xl">
        <h1 class="text-4xl font-medium sm:text-5xl">Daftar tes</h1>
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">
            Tes yang berlabel Tersedia bisa langsung dikerjakan. Tes lainnya sedang disiapkan dan akan muncul tautannya di sini.
        </p>
    </header>

    @foreach ($testsByCategory as $category => $tests)
        <section aria-labelledby="kategori-{{ $loop->iteration }}" class="mt-14">
            <h2 id="kategori-{{ $loop->iteration }}" class="font-sans text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400">
                {{ $category }}
            </h2>

            <ul class="mt-4 divide-y divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                @foreach ($tests as $test)
                    <li id="{{ $test['slug'] }}" class="grid grid-cols-[2.5rem_1fr] gap-x-4 gap-y-3 px-5 py-6 sm:grid-cols-[3rem_1fr_auto] sm:items-start sm:gap-x-6 sm:px-7">
                        <span class="font-serif text-2xl leading-none text-gray-400 tabular-nums dark:text-gray-500">{{ sprintf('%02d', ++$number) }}</span>
                        <div>
                            <h3 class="text-xl leading-snug font-medium">{{ $test['name'] }}</h3>
                            <p class="mt-1.5 max-w-xl text-gray-600 dark:text-gray-300">{{ $test['description'] }}</p>
                            @if ($test['status'] === TestCatalog::STATUS_AVAILABLE)
                                <a href="{{ route('tests.show', $test['slug']) }}" class="mt-3 inline-block text-sm font-semibold text-primary-700 hover:text-primary-900 dark:text-primary-300 dark:hover:text-primary-200">
                                    Mulai latihan &rarr;
                                </a>
                            @endif
                        </div>
                        <x-test-status :status="$test['status']" class="col-start-2 w-fit sm:col-start-3" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</x-layout>
