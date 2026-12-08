@php
    $instructions = [
        'deret' => 'Gambar mana yang melanjutkan deret?',
        'analogi' => 'Gambar mana yang melengkapi pasangan kedua?',
        'beda' => 'Gambar mana yang berbeda dari yang lain? Gambar yang hanya diputar dianggap sama.',
    ];
@endphp

<x-layout :indexable="false" :title="'Mengerjakan '.$test['name']" :description="$test['description']">
    <x-choice-test-form :action="route('figure-reasoning.grade')" :$token :$test :question-count="count($questions)" :$minutes>
        @foreach ($questions as $index => $question)
            <li class="rounded-box bg-white px-5 py-6 shadow-kertas ring-1 ring-gray-950/[0.06] sm:px-7 dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                <fieldset>
                    <legend class="flex items-baseline gap-4">
                        <span class="font-serif text-lg text-gray-500 tabular-nums dark:text-gray-400">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <span class="font-medium">{{ $instructions[$question['type']] }}</span>
                    </legend>

                    @unless ($question['type'] === 'beda')
                        <x-figure-prompt :question="$question" :id="'soal'.$loop->iteration" class="mt-5" />
                    @endunless

                    <div class="mt-6 grid max-w-xl grid-cols-3 gap-2 sm:grid-cols-5">
                        @foreach ($question['options'] as $key => $figure)
                            <label class="group flex cursor-pointer flex-col items-center gap-2 rounded-field p-2 ring-1 ring-gray-950/10 transition hover:bg-gray-50 has-checked:bg-primary-50 has-checked:ring-2 has-checked:ring-primary-700 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary-700 dark:ring-white/15 dark:hover:bg-white/[0.04] dark:has-checked:bg-primary-400/10 dark:has-checked:ring-primary-300">
                                <input type="radio" name="answers[{{ $index }}]" value="{{ $key }}" class="sr-only">
                                <span class="aspect-square w-full [&>svg]:size-full">{!! App\FigureReasoning\FigureRenderer::svg($figure, "soal{$loop->parent->iteration}-{$key}") !!}</span>
                                <span aria-hidden="true" class="grid size-6 place-items-center rounded-full text-xs font-medium text-gray-500 ring-1 ring-gray-300 group-has-checked:bg-gray-800 group-has-checked:text-white group-has-checked:ring-gray-800 dark:text-gray-400 dark:ring-gray-600 dark:group-has-checked:bg-gray-100 dark:group-has-checked:text-gray-900 dark:group-has-checked:ring-gray-100">{{ $key }}</span>
                                <span class="sr-only">{{ $key }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </li>
        @endforeach
    </x-choice-test-form>
</x-layout>
