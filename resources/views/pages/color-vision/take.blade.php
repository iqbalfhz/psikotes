<x-layout :indexable="false" title="Mengerjakan tes buta warna" :description="$test['description']">
    <form method="POST" action="{{ route('color-vision.grade') }}" data-plate-stepper class="mx-auto max-w-xl">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <h1 class="sr-only">Mengerjakan tes buta warna</h1>

        @if ($errors->any())
            <p role="alert" class="mb-6 rounded-field bg-danger/10 px-4 py-3 text-sm font-medium text-danger dark:bg-danger/20 dark:text-red-200">
                Jawaban hanya boleh berupa angka 1–2 digit. Silakan ulangi tesnya.
            </p>
        @endif

        <ol class="space-y-8">
            @foreach ($plates as $index => $svg)
                <li data-plate-step class="rounded-box bg-white px-5 py-6 shadow-kertas ring-1 ring-gray-950/[0.06] sm:px-8 sm:py-8 dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                    <div class="flex items-baseline justify-between gap-4">
                        <h2 class="text-2xl font-medium">Pelat {{ $loop->iteration }} <span class="font-sans text-base text-gray-500 dark:text-gray-400">dari {{ count($plates) }}</span></h2>
                        @if ($loop->first)
                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-white/[0.06] dark:text-gray-300">Pelat contoh</span>
                        @endif
                    </div>

                    {{-- The SVG is built by PlateGenerator from numbers and hex colours only, never from user input. --}}
                    <div role="img" aria-label="Pelat {{ $loop->iteration }} dari {{ count($plates) }}" class="mx-auto mt-6 w-full max-w-sm">
                        {!! $svg !!}
                    </div>

                    <div class="mt-6">
                        <label for="jawaban-{{ $index }}" class="text-sm font-medium text-gray-700 dark:text-gray-300">Angka yang Anda lihat</label>
                        <input
                            id="jawaban-{{ $index }}"
                            name="answers[{{ $index }}]"
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]{1,2}"
                            maxlength="2"
                            autocomplete="off"
                            aria-describedby="petunjuk-{{ $index }}"
                            class="mt-2 block w-32 rounded-field bg-gray-100 px-4 py-3 text-center font-serif text-3xl tabular-nums outline-none focus-visible:ring-2 focus-visible:ring-primary-700 dark:bg-white/[0.06] dark:focus-visible:ring-primary-300"
                        >
                        <p id="petunjuk-{{ $index }}" class="mt-2 text-sm text-gray-600 dark:text-gray-400">Kosongkan kalau tidak ada angka yang terlihat.</p>
                    </div>

                    <div data-step-controls hidden class="mt-6 flex flex-wrap items-center gap-3">
                        @unless ($loop->first)
                            <button type="button" data-step-prev class="rounded-full px-4 py-2.5 text-sm font-medium text-gray-600 ring-1 ring-gray-950/10 hover:bg-gray-50 dark:text-gray-300 dark:ring-white/15 dark:hover:bg-white/[0.04]">Kembali</button>
                        @endunless
                        <button type="button" data-step-unseen class="rounded-full px-4 py-2.5 text-sm font-medium text-gray-800 ring-1 ring-gray-950/15 hover:bg-gray-50 dark:text-gray-100 dark:ring-white/20 dark:hover:bg-white/[0.04]">Tidak terlihat</button>
                        @if ($loop->last)
                            <button type="submit" class="ml-auto rounded-full bg-primary-700 px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">Kirim jawaban</button>
                        @else
                            <button type="button" data-step-next class="ml-auto rounded-full bg-primary-700 px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">Berikutnya</button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        {{-- Without JavaScript every plate is listed and this single button submits the form. --}}
        <div data-no-script-submit class="mt-8">
            <button type="submit" class="rounded-full bg-primary-700 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">Kirim jawaban</button>
        </div>
    </form>
</x-layout>
