<x-layout :indexable="false" :title="'Mengerjakan '.$test['name']" :description="$test['description']">
    <form method="POST" action="{{ route('tests.grade', $test['slug']) }}" data-test-form>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="sticky top-0 z-10 -mx-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-1 border-b border-gray-950/[0.08] bg-ground px-5 py-3 sm:-mx-8 sm:px-8 dark:border-white/10 dark:bg-gray-950">
            <h1 class="text-xl font-medium">{{ $test['name'] }}</h1>
            <div class="flex items-center gap-5 text-sm">
                <p class="text-gray-600 dark:text-gray-300"><span data-answered class="font-semibold tabular-nums">0</span> dari {{ count($questions) }} terjawab</p>
                <p class="flex items-center gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Sisa waktu</span>
                    <span role="timer" data-timer="{{ $minutes * 60 }}" class="rounded-full bg-white px-3 py-1 font-semibold tabular-nums ring-1 ring-gray-950/[0.08] data-ending:bg-danger data-ending:text-white data-ending:ring-danger dark:bg-gray-900 dark:ring-white/10">{{ $minutes }}:00</span>
                </p>
            </div>
        </div>

        <ol class="mt-8 space-y-5">
            @foreach ($questions as $index => $question)
                @php
                    $isLongBody = mb_strlen($question['body']) > 80;
                    $hasLongOptions = max(array_map(mb_strlen(...), $question['options'])) > 24;
                @endphp
                <li class="rounded-box bg-white px-5 py-6 shadow-kertas ring-1 ring-gray-950/[0.06] sm:px-7 dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                    <fieldset>
                        <legend class="flex items-baseline gap-4">
                            <span class="font-serif text-lg text-gray-500 tabular-nums dark:text-gray-400">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <span @class(['font-serif tracking-wide', 'text-2xl sm:text-3xl' => ! $isLongBody, 'text-xl leading-snug sm:text-2xl' => $isLongBody])>{{ $question['body'] }}</span>
                        </legend>

                        {{-- Flex-wrap instead of fixed columns: an option never shrinks below its longest word. Sentence options get one row each. --}}
                        <div @class(['mt-5 flex gap-2', 'flex-wrap' => ! $hasLongOptions, 'flex-col' => $hasLongOptions])>
                            @foreach ($question['options'] as $key => $value)
                                <label @class(['group flex cursor-pointer items-center gap-3 rounded-field px-3 py-2.5 ring-1 ring-gray-950/10 transition hover:bg-gray-50 has-checked:bg-primary-50 has-checked:ring-2 has-checked:ring-primary-700 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary-700 dark:ring-white/15 dark:hover:bg-white/[0.04] dark:has-checked:bg-primary-400/10 dark:has-checked:ring-primary-300', 'grow basis-32' => ! $hasLongOptions])>
                                    <input type="radio" name="answers[{{ $index }}]" value="{{ $key }}" class="sr-only">
                                    <span aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full text-xs font-medium text-gray-500 ring-1 ring-gray-300 group-has-checked:bg-gray-800 group-has-checked:text-white group-has-checked:ring-gray-800 dark:text-gray-400 dark:ring-gray-600 dark:group-has-checked:bg-gray-100 dark:group-has-checked:text-gray-900 dark:group-has-checked:ring-gray-100">{{ $key }}</span>
                                    <span @class(['font-medium tabular-nums', 'text-lg' => ! $hasLongOptions, 'leading-snug' => $hasLongOptions])><span class="sr-only">{{ $key }}. </span>{{ $value }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </li>
            @endforeach
        </ol>

        <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3">
            <button type="submit" class="rounded-full bg-primary-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
                Kirim jawaban
            </button>
            <p class="text-sm text-gray-600 dark:text-gray-400">Soal yang belum dijawab dihitung salah.</p>
        </div>
    </form>
</x-layout>
