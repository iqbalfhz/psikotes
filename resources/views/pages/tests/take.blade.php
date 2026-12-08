@php
    use App\Models\Question;
@endphp

<x-layout :indexable="false" :title="'Mengerjakan '.$test['name']" :description="$test['description']">
    <x-choice-test-form :action="route('tests.grade', $test['slug'])" :$token :$test :question-count="count($questions)" :$minutes>
        @foreach ($questions as $index => $question)
            @php
                $isLongBody = mb_strlen($question['body']) > Question::LONG_BODY_LENGTH;
                $stacksOptions = ($test['stacked_options'] ?? false) || max(array_map(mb_strlen(...), $question['options'])) > Question::LONG_OPTION_LENGTH;
            @endphp
            <li class="rounded-box bg-white px-5 py-6 shadow-kertas ring-1 ring-gray-950/[0.06] sm:px-7 dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                <fieldset>
                    <legend class="flex items-baseline gap-4">
                        <span class="font-serif text-lg text-gray-500 tabular-nums dark:text-gray-400">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <span @class(['font-serif tracking-wide', 'text-2xl sm:text-3xl' => ! $isLongBody, 'text-xl leading-snug sm:text-2xl' => $isLongBody])>{{ $question['body'] }}</span>
                    </legend>

                    {{-- Flex-wrap instead of fixed columns: an option never shrinks below its longest word. Sentence options, and every option of a test with stacked_options, get one row each. --}}
                    <div @class(['mt-5 flex gap-2', 'flex-wrap' => ! $stacksOptions, 'flex-col' => $stacksOptions])>
                        @foreach ($question['options'] as $key => $value)
                            <label @class(['group flex cursor-pointer items-center gap-3 rounded-field px-3 py-2.5 ring-1 ring-gray-950/10 transition hover:bg-gray-50 has-checked:bg-primary-50 has-checked:ring-2 has-checked:ring-primary-700 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary-700 dark:ring-white/15 dark:hover:bg-white/[0.04] dark:has-checked:bg-primary-400/10 dark:has-checked:ring-primary-300', 'grow basis-32' => ! $stacksOptions])>
                                <input type="radio" name="answers[{{ $index }}]" value="{{ $key }}" class="sr-only">
                                <span aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full text-xs font-medium text-gray-500 ring-1 ring-gray-300 group-has-checked:bg-gray-800 group-has-checked:text-white group-has-checked:ring-gray-800 dark:text-gray-400 dark:ring-gray-600 dark:group-has-checked:bg-gray-100 dark:group-has-checked:text-gray-900 dark:group-has-checked:ring-gray-100">{{ $key }}</span>
                                <span @class(['font-medium tabular-nums', 'text-lg' => ! $stacksOptions, 'leading-snug' => $stacksOptions])><span class="sr-only">{{ $key }}. </span>{{ $value }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </li>
        @endforeach
    </x-choice-test-form>
</x-layout>
