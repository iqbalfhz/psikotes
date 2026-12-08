@props(['test', 'count', 'minutes', 'total', 'correctCount', 'wrongCount', 'unansweredCount', 'elapsedSeconds', 'isOvertime', 'attemptId'])

@php
    use App\Support\ChoiceResults;

    $duration = ChoiceResults::duration($elapsedSeconds);
@endphp

{{-- Header, score and history entry of a multiple-choice result; the slot holds the follow-up links. --}}
<header class="max-w-2xl">
    <p class="text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400">Hasil latihan · {{ $count }} soal, {{ $minutes }} menit</p>
    <h1 class="mt-3 text-4xl font-medium sm:text-5xl">{{ $test['name'] }}</h1>
</header>

<section aria-label="Ringkasan hasil" class="mt-10 grid gap-8 rounded-box bg-white px-6 py-7 shadow-kertas ring-1 ring-gray-950/[0.06] sm:grid-cols-[auto_1fr] sm:items-center sm:gap-12 sm:px-8 dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
    <p class="font-serif leading-none">
        <span class="text-7xl font-medium tabular-nums">{{ $correctCount }}</span>
        <span class="text-3xl text-gray-500 tabular-nums dark:text-gray-400">/ {{ $total }}</span>
        <span class="mt-3 block font-sans text-sm text-gray-600 dark:text-gray-300">jawaban benar</span>
    </p>

    <dl class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-4">
        @foreach (['Benar' => $correctCount, 'Salah' => $wrongCount, 'Tidak dijawab' => $unansweredCount, 'Waktu pengerjaan' => $duration] as $label => $value)
            <div>
                <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</section>

@if ($isOvertime)
    <p class="mt-4 max-w-2xl text-sm font-medium text-danger dark:text-red-300">
        Jawaban dikirim setelah batas {{ $minutes }} menit lewat.
    </p>
@endif

<div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
    {{ $slot }}
</div>
<p class="mt-4 max-w-2xl text-sm text-gray-500 dark:text-gray-400">
    <x-history-entry
        :attempt="$attemptId"
        :test="$test['slug']"
        :detail="$count.' soal, '.$minutes.' menit'"
        :score="$correctCount.' / '.$total.' benar'"
        :extra="$duration.($isOvertime ? ' · lewat batas waktu' : '')"
    />
    Pembahasan di bawah tidak ikut tersimpan.
</p>
