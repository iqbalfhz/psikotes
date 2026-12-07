@php
    $tests = config('psikotes.tests');

    // Pola isian lembar jawaban untuk hiasan; null berarti baris belum dijawab.
    $answerSheet = [1 => 'C', 2 => 'A', 3 => 'D', 4 => 'B', 5 => null];
@endphp

<x-layout>
    <section class="grid gap-14 lg:grid-cols-[1fr_auto] lg:items-end">
        <div class="max-w-2xl">
            <h1 class="text-5xl leading-[1.04] font-medium text-balance sm:text-6xl">
                Latihan psikotes kerja dan tes buta warna.
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-gray-600 dark:text-gray-300">
                Gratis dan tanpa login. Tes dibuka satu per satu; Deret angka sudah bisa dikerjakan, tes lainnya menyusul.
            </p>
            <div class="mt-9 flex flex-wrap items-center gap-x-6 gap-y-4">
                <a href="{{ route('tests.index') }}" class="rounded-full bg-primary-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
                    Lihat daftar tes
                </a>
                <a href="{{ route('disclaimer') }}" class="text-sm font-medium text-gray-700 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-gray-200 dark:decoration-gray-600 dark:hover:decoration-gray-300">
                    Baca penafian dulu
                </a>
            </div>
        </div>

        <div aria-hidden="true" class="hidden w-fit -rotate-2 rounded-field bg-white px-5 py-4 shadow-kertas ring-1 ring-gray-950/[0.06] sm:block dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
            <p class="mb-3 text-[11px] font-semibold tracking-[0.14em] text-gray-400 uppercase">Lembar jawaban</p>
            <div class="grid gap-2.5">
                @foreach ($answerSheet as $number => $answer)
                    <div class="flex items-center gap-2">
                        <span class="w-4 text-right font-serif text-sm text-gray-400 tabular-nums">{{ $number }}</span>
                        @foreach (['A', 'B', 'C', 'D', 'E'] as $option)
                            <span @class([
                                'grid size-7 place-items-center rounded-full text-[11px] font-medium',
                                'bg-gray-800 text-gray-800 dark:bg-gray-200 dark:text-gray-200' => $option === $answer,
                                'text-gray-400 ring-1 ring-gray-300 dark:text-gray-500 dark:ring-gray-700' => $option !== $answer,
                            ])>{{ $option }}</span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section aria-labelledby="judul-daftar-tes" class="mt-24 sm:mt-32">
        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
            <h2 id="judul-daftar-tes" class="text-3xl font-medium">Daftar tes</h2>
            <a href="{{ route('tests.index') }}" class="text-sm font-medium text-primary-700 hover:text-primary-900 dark:text-primary-300 dark:hover:text-primary-200">
                Keterangan tiap tes &rarr;
            </a>
        </div>

        <ol class="mt-6 divide-y divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
            @foreach ($tests as $test)
                <li class="flex items-center gap-4 px-5 py-4 sm:gap-6 sm:px-6">
                    <span class="w-7 font-serif text-lg text-gray-400 tabular-nums dark:text-gray-500">{{ sprintf('%02d', $loop->iteration) }}</span>
                    @if ($test['status'] === 'tersedia')
                        <a href="{{ route('tests.show', $test['slug']) }}" class="flex-1 font-medium underline decoration-primary-300 underline-offset-4 hover:decoration-primary-700 dark:decoration-primary-700 dark:hover:decoration-primary-300">{{ $test['name'] }}</a>
                    @else
                        <span class="flex-1 font-medium">{{ $test['name'] }}</span>
                    @endif
                    <span class="hidden text-sm text-gray-500 md:inline dark:text-gray-400">{{ $test['category'] }}</span>
                    <x-test-status :status="$test['status']" />
                </li>
            @endforeach
        </ol>
    </section>

    <section aria-labelledby="judul-sebelum-mulai" class="mt-24 grid gap-6 border-t border-gray-950/[0.08] pt-10 sm:mt-32 md:grid-cols-[14rem_1fr] dark:border-white/10">
        <h2 id="judul-sebelum-mulai" class="text-3xl font-medium">Sebelum mulai</h2>
        <div class="max-w-2xl space-y-4 leading-relaxed text-gray-600 dark:text-gray-300">
            <p>
                Soal di sini dibuat supaya Anda terbiasa dengan bentuk soal psikotes kerja. Hasilnya tidak sama dengan penilaian psikolog dan tidak menentukan lolos atau tidaknya Anda dalam seleksi.
            </p>
            <p>
                Tes buta warna di layar dipengaruhi jenis dan kecerahan layar, jadi hasilnya bukan diagnosis. Untuk kepastian, periksakan mata ke dokter.
                <a href="{{ route('disclaimer') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Penafian lengkap</a>
            </p>
        </div>
    </section>
</x-layout>
