<x-layout :indexable="false" title="Mengerjakan tes koran" :description="$test['description']">
    <form method="POST" action="{{ route('kraepelin.grade') }}" data-kraepelin data-seconds="{{ $mode['seconds'] }}" class="mx-auto max-w-3xl">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @foreach ($columns as $index => $column)
            <input type="hidden" name="answers[{{ $index }}]" value="" data-answer-input>
        @endforeach

        <h1 class="sr-only">Mengerjakan tes koran</h1>

        <noscript>
            <p class="rounded-field bg-danger/10 px-4 py-3 font-medium text-danger dark:bg-danger/20 dark:text-red-200">
                Tes koran membutuhkan JavaScript untuk mengatur waktu setiap lajur. Aktifkan JavaScript, lalu muat ulang halaman ini.
            </p>
        </noscript>

        <section data-kraepelin-intro hidden class="rounded-box bg-white px-6 py-10 text-center shadow-kertas ring-1 ring-gray-950/[0.06] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
            <p class="font-serif text-3xl font-medium">{{ count($columns) }} lajur × {{ $mode['seconds'] }} detik</p>
            <p class="mx-auto mt-3 max-w-md leading-relaxed text-gray-600 dark:text-gray-300">
                Jumlahkan dua angka yang berdekatan dari atas ke bawah, lalu ketik digit terakhirnya. Lajur berganti sendiri saat waktunya habis.
            </p>
            <p data-countdown aria-live="assertive" hidden class="mt-8 font-serif text-8xl leading-none tabular-nums"></p>
            <button type="button" data-kraepelin-start class="mt-8 rounded-full bg-primary-700 px-8 py-3 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
                Mulai
            </button>
        </section>

        <section data-kraepelin-stage hidden>
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <p aria-live="polite" class="font-serif text-2xl font-medium">
                    Lajur <span data-column-number>1</span> <span class="font-sans text-base font-normal text-gray-500 dark:text-gray-400">dari {{ count($columns) }}</span>
                </p>
                <p class="text-sm text-gray-600 dark:text-gray-300">Sisa <span data-column-timer class="text-base font-semibold text-gray-900 tabular-nums dark:text-white">{{ $mode['seconds'] }}</span> detik</p>
            </div>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
                <div data-column-progress class="h-full w-full rounded-full bg-primary-700 dark:bg-primary-300"></div>
            </div>

            <div class="mt-6 grid gap-6 sm:grid-cols-[1fr_16rem] sm:items-start">
                <div data-column-window aria-hidden="true" class="relative h-64 overflow-hidden rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] sm:h-[26rem] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                    @foreach ($columns as $column)
                        <ol data-column hidden class="mx-auto w-40 py-32 sm:py-48">
                            @foreach ($column as $digit)
                                <li data-digit class="flex h-10 items-center pl-10 font-serif text-3xl tabular-nums">{{ $digit }}</li>
                                @unless ($loop->last)
                                    <li class="flex h-9 items-center pl-24">
                                        <span data-slot class="grid h-9 w-11 place-items-center rounded-field font-serif text-2xl text-primary-700 tabular-nums data-active:bg-primary-50 data-active:ring-2 data-active:ring-primary-700 dark:text-primary-300 dark:data-active:bg-primary-400/10 dark:data-active:ring-primary-300"></span>
                                    </li>
                                @endunless
                            @endforeach
                        </ol>
                    @endforeach
                </div>

                <div class="grid grid-cols-3 gap-2" aria-label="Papan angka">
                    @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $key)
                        <button type="button" data-key="{{ $key }}" class="h-14 rounded-field bg-gray-100 font-serif text-2xl tabular-nums transition hover:bg-gray-200 active:bg-primary-100 dark:bg-white/[0.06] dark:hover:bg-white/10 dark:active:bg-primary-400/20">{{ $key }}</button>
                    @endforeach
                    <button type="button" data-key="Backspace" class="h-14 rounded-field text-sm font-medium text-gray-700 ring-1 ring-gray-950/10 transition hover:bg-gray-50 dark:text-gray-200 dark:ring-white/15 dark:hover:bg-white/[0.04]">Hapus</button>
                    <button type="button" data-key="0" class="h-14 rounded-field bg-gray-100 font-serif text-2xl tabular-nums transition hover:bg-gray-200 active:bg-primary-100 dark:bg-white/[0.06] dark:hover:bg-white/10 dark:active:bg-primary-400/20">0</button>
                </div>
            </div>
            <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">Bisa juga memakai angka dan Backspace di keyboard.</p>
        </section>
    </form>
</x-layout>
