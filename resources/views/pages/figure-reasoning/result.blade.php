@php
    use App\FigureReasoning\FigureRenderer;

    $wrongCount = $results->count() - $correctCount - $unansweredCount;
    $typeLabels = ['deret' => 'Deret gambar', 'analogi' => 'Analogi gambar', 'beda' => 'Gambar yang berbeda'];
    $smallFigure = 'block size-12 shrink-0 rounded-field p-1 ring-1 ring-gray-950/10 dark:ring-white/15 [&>svg]:size-full';
@endphp

<x-layout :indexable="false" :title="'Hasil '.$test['name']" :description="$test['description']">
    <header class="max-w-2xl">
        <p class="text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400">Hasil latihan · {{ $count }} soal, {{ $minutes }} menit</p>
        <h1 class="mt-3 text-4xl font-medium sm:text-5xl">{{ $test['name'] }}</h1>
    </header>

    <section aria-label="Ringkasan hasil" class="mt-10 grid gap-8 rounded-box bg-white px-6 py-7 shadow-kertas ring-1 ring-gray-950/[0.06] sm:grid-cols-[auto_1fr] sm:items-center sm:gap-12 sm:px-8 dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
        <p class="font-serif leading-none">
            <span class="text-7xl font-medium tabular-nums">{{ $correctCount }}</span>
            <span class="text-3xl text-gray-500 tabular-nums dark:text-gray-400">/ {{ $results->count() }}</span>
            <span class="mt-3 block font-sans text-sm text-gray-600 dark:text-gray-300">jawaban benar</span>
        </p>

        <dl class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-4">
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Benar</dt>
                <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ $correctCount }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Salah</dt>
                <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ $wrongCount }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Tidak dijawab</dt>
                <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ $unansweredCount }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Waktu pengerjaan</dt>
                <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ intdiv($elapsedSeconds, 60) }} menit {{ $elapsedSeconds % 60 }} detik</dd>
            </div>
        </dl>
    </section>

    @if ($isOvertime)
        <p class="mt-4 max-w-2xl text-sm font-medium text-danger dark:text-red-300">
            Jawaban dikirim setelah batas {{ $minutes }} menit lewat.
        </p>
    @endif

    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
        <a href="{{ route('figure-reasoning.take', ['jumlah' => $count]) }}" class="rounded-full bg-primary-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
            Kerjakan lagi dengan soal baru
        </a>
        <a href="{{ route('figure-reasoning.show') }}" class="text-sm font-medium text-gray-700 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-gray-200 dark:decoration-gray-600">
            Pilih jumlah soal lain
        </a>
    </div>
    <p class="mt-4 max-w-2xl text-sm text-gray-500 dark:text-gray-400">
        <x-history-entry
            :attempt="$attemptId"
            :test="$test['slug']"
            :detail="$count.' soal, '.$minutes.' menit'"
            :score="$correctCount.' / '.$results->count().' benar'"
            :extra="intdiv($elapsedSeconds, 60).' menit '.($elapsedSeconds % 60).' detik'.($isOvertime ? ' · lewat batas waktu' : '')"
        />
        Pembahasan di bawah tidak ikut tersimpan.
    </p>

    <section aria-labelledby="judul-pembahasan" class="mt-16">
        <h2 id="judul-pembahasan" class="text-3xl font-medium">Pembahasan</h2>

        <ol class="mt-6 divide-y divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
            @foreach ($results as $result)
                @php
                    $chosen = $result['chosen'];
                    $isCorrect = $chosen === $result['answer'];
                @endphp
                <li class="grid grid-cols-[2rem_1fr] gap-x-3 px-5 py-6 sm:grid-cols-[3rem_1fr] sm:gap-x-6 sm:px-7">
                    <span class="font-serif text-2xl leading-none text-gray-500 tabular-nums dark:text-gray-400">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ $typeLabels[$result['type']] }}</p>
                            <span @class([
                                'rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap',
                                'bg-primary-100 text-primary-800 dark:bg-primary-400/15 dark:text-primary-200' => $isCorrect,
                                'bg-danger/10 text-danger dark:bg-danger/20 dark:text-red-200' => ! $isCorrect && $chosen !== null,
                                'bg-gray-100 text-gray-600 dark:bg-white/[0.06] dark:text-gray-300' => $chosen === null,
                            ])>{{ $isCorrect ? 'Benar' : ($chosen === null ? 'Tidak dijawab' : 'Salah') }}</span>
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
