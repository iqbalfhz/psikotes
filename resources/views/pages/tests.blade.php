@php
    $testsByCategory = collect(config('psikotes.tests'))->groupBy('category');
    $number = 0;
@endphp

<x-layout title="Daftar tes" description="Daftar latihan psikotes kerja dan tes buta warna yang sedang disiapkan.">
    <header class="max-w-2xl">
        <h1 class="text-4xl font-medium sm:text-5xl">Daftar tes</h1>
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">
            Tes di bawah ini sedang disiapkan. Begitu satu tes siap dikerjakan, tautannya muncul di halaman ini.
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
                        </div>
                        <span class="col-start-2 w-fit rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-gray-600 sm:col-start-3 dark:bg-white/[0.06] dark:text-gray-300">Segera tersedia</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</x-layout>
