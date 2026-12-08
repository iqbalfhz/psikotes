@php
    use App\Models\Question;
@endphp

<x-layout :indexable="false" :title="'Hasil '.$test['name']" :description="$test['description']">
    <x-choice-result-summary :$test :$count :$minutes :total="$results->count()" :$correctCount :$wrongCount :$unansweredCount :$elapsedSeconds :$isOvertime :$attemptId>
        <x-button :href="route('tests.take', ['slug' => $test['slug'], 'jumlah' => $count])">
            Kerjakan lagi dengan soal lain
        </x-button>
        <a href="{{ route('tests.index') }}" class="text-sm font-medium text-gray-700 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-gray-200 dark:decoration-gray-600">
            Kembali ke daftar tes
        </a>
    </x-choice-result-summary>

    <section aria-labelledby="judul-pembahasan" class="mt-16">
        <h2 id="judul-pembahasan" class="text-3xl font-medium">Pembahasan</h2>

        <ol class="mt-6 divide-y divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
            @foreach ($results as $result)
                @php
                    $chosen = $result['chosen'];
                    $isLongBody = mb_strlen($result['body']) > Question::LONG_BODY_LENGTH;
                @endphp
                <li class="grid grid-cols-[2.5rem_1fr] gap-x-4 px-5 py-6 sm:grid-cols-[3rem_1fr] sm:gap-x-6 sm:px-7">
                    <span class="font-serif text-2xl leading-none text-gray-500 tabular-nums dark:text-gray-400">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2">
                            <p @class(['font-serif tracking-wide', 'text-2xl' => ! $isLongBody, 'text-xl leading-snug' => $isLongBody])>{{ $result['body'] }}</p>
                            <x-answer-badge :$chosen :answer="$result['answer']" />
                        </div>

                        <dl class="mt-3 flex flex-wrap gap-x-8 gap-y-1 text-sm">
                            <div class="flex gap-2">
                                <dt class="text-gray-500 dark:text-gray-400">Jawaban Anda</dt>
                                <dd class="font-semibold">{{ $chosen === null ? '–' : $chosen.'. '.$result['options'][$chosen] }}</dd>
                            </div>
                            <div class="flex gap-2">
                                <dt class="text-gray-500 dark:text-gray-400">Kunci</dt>
                                <dd class="font-semibold">{{ $result['answer'] }}. {{ $result['options'][$result['answer']] }}</dd>
                            </div>
                        </dl>

                        <p class="mt-3 leading-relaxed text-gray-700 dark:text-gray-300">{{ $result['explanation'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
</x-layout>
