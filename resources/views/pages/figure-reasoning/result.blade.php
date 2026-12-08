@php
    use App\FigureReasoning\FigureRenderer;

    $typeLabels = ['deret' => 'Deret gambar', 'analogi' => 'Analogi gambar', 'beda' => 'Gambar yang berbeda'];
    $smallFigure = 'block size-12 shrink-0 rounded-field p-1 ring-1 ring-gray-950/10 dark:ring-white/15 [&>svg]:size-full';
@endphp

<x-layout :indexable="false" :title="'Hasil '.$test['name']" :description="$test['description']">
    <x-choice-result-summary :$test :$count :$minutes :total="$results->count()" :$correctCount :$wrongCount :$unansweredCount :$elapsedSeconds :$isOvertime :$attemptId>
        <x-button :href="route('figure-reasoning.take', ['jumlah' => $count])">
            Kerjakan lagi dengan soal baru
        </x-button>
        <a href="{{ route('figure-reasoning.show') }}" class="text-sm font-medium text-gray-700 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-gray-200 dark:decoration-gray-600">
            Pilih jumlah soal lain
        </a>
    </x-choice-result-summary>

    <section aria-labelledby="judul-pembahasan" class="mt-16">
        <h2 id="judul-pembahasan" class="text-3xl font-medium">Pembahasan</h2>

        <ol class="mt-6 divide-y divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
            @foreach ($results as $result)
                @php
                    $chosen = $result['chosen'];
                @endphp
                <li class="grid grid-cols-[2rem_1fr] gap-x-3 px-5 py-6 sm:grid-cols-[3rem_1fr] sm:gap-x-6 sm:px-7">
                    <span class="font-serif text-2xl leading-none text-gray-500 tabular-nums dark:text-gray-400">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ $typeLabels[$result['type']] }}</p>
                            <x-answer-badge :$chosen :answer="$result['answer']" />
                        </div>

                        <x-figure-prompt :question="$result" :id="'bahas'.$loop->iteration" class="mt-4" />

                        <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-3 text-sm">
                            <div class="flex items-center gap-3">
                                <dt class="text-gray-500 dark:text-gray-400">Jawaban Anda</dt>
                                <dd class="flex items-center gap-2 font-semibold">
                                    @if ($chosen === null)
                                        –
                                    @else
                                        {{ $chosen }}
                                        <span class="{{ $smallFigure }}">{!! FigureRenderer::svg($result['options'][$chosen], "bahas{$loop->iteration}-dipilih") !!}</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-center gap-3">
                                <dt class="text-gray-500 dark:text-gray-400">Kunci</dt>
                                <dd class="flex items-center gap-2 font-semibold">
                                    {{ $result['answer'] }}
                                    <span class="{{ $smallFigure }}">{!! FigureRenderer::svg($result['options'][$result['answer']], "bahas{$loop->iteration}-kunci") !!}</span>
                                </dd>
                            </div>
                        </dl>

                        <p class="mt-4 leading-relaxed text-gray-700 dark:text-gray-300">{{ $result['explanation'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
</x-layout>
