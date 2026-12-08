@props(['columns'])

@php
    // One series: pairs done per column. Geometry is in percent so labels stay readable at any width.
    $counts = array_column($columns, 'attempted');
    $count = count($counts);
    $peak = max($counts);
    $step = $peak <= 10 ? 2 : ($peak <= 25 ? 5 : 10);
    $yMax = max($step * 2, (int) ceil(($peak + 1) / $step) * $step);
    $xPercent = fn (int $index): float => $count === 1 ? 50.0 : $index / ($count - 1) * 100;
    $yPercent = fn (int $value): float => 100 - $value / $yMax * 100;
    $points = collect($counts)->map(fn (int $value, int $index): string => round($xPercent($index), 3).','.round($yPercent($value), 3))->implode(' ');
    $highest = array_search($peak, $counts, true);
    $lowest = array_search(min($counts), $counts, true);
    $labelEvery = $count > 10 ? 5 : 1;
@endphp

<figure>
    <figcaption class="text-sm font-medium text-gray-700 dark:text-gray-300">Pasangan dikerjakan per lajur</figcaption>

    <div class="relative mt-8 mr-2 mb-8 ml-8 h-52">
        @foreach (range(0, $yMax, $step) as $tick)
            <div class="absolute inset-x-0 border-t border-gray-950/[0.08] dark:border-white/10" style="top: {{ $yPercent($tick) }}%"></div>
            <span class="absolute right-full mr-2 -translate-y-1/2 text-xs text-gray-500 tabular-nums dark:text-gray-400" style="top: {{ $yPercent($tick) }}%">{{ $tick }}</span>
        @endforeach

        <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" class="absolute inset-0 h-full w-full overflow-visible">
            <polyline points="{{ $points }}" fill="none" vector-effect="non-scaling-stroke" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" class="stroke-chart dark:stroke-chart-dark" />
        </svg>

        @foreach ($counts as $index => $value)
            <span aria-hidden="true" class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-chart ring-2 ring-white dark:bg-chart-dark dark:ring-gray-900" style="left: {{ $xPercent($index) }}%; top: {{ $yPercent($value) }}%"></span>

            @if ($index === $highest || ($index === $lowest && $lowest !== $highest))
                <span aria-hidden="true" @class([
                    'absolute -translate-x-1/2 text-xs font-semibold text-gray-900 dark:text-white',
                    '-translate-y-[calc(100%+0.5rem)]' => $index === $highest,
                    'translate-y-2' => $index !== $highest,
                ]) style="left: {{ $xPercent($index) }}%; top: {{ $yPercent($value) }}%">{{ $value }}</span>
            @endif

            @if ($index === 0 || ($index + 1) % $labelEvery === 0)
                <span aria-hidden="true" class="absolute top-full mt-2 -translate-x-1/2 text-xs text-gray-500 tabular-nums dark:text-gray-400" style="left: {{ $xPercent($index) }}%">{{ $index + 1 }}</span>
            @endif
        @endforeach

        {{-- Hover and keyboard layer: each column band shows a crosshair and the full readout. --}}
        @foreach ($columns as $index => $column)
            <div
                tabindex="0"
                aria-label="Lajur {{ $index + 1 }}: {{ $column['attempted'] }} dikerjakan, {{ $column['correct'] }} benar, {{ $column['wrong'] }} salah"
                class="group absolute inset-y-0 z-10 outline-none"
                style="left: {{ $xPercent($index) - 50 / $count }}%; width: {{ 100 / $count }}%"
            >
                <div class="absolute inset-y-0 left-1/2 hidden w-px bg-gray-400 group-hover:block group-focus:block dark:bg-gray-500"></div>
                <div @class([
                    'absolute bottom-full mb-3 hidden w-max rounded-field bg-gray-900 px-3 py-2 text-xs text-gray-300 shadow-kertas group-hover:block group-focus:block dark:bg-gray-100 dark:text-gray-700',
                    'left-0' => $index < $count / 4,
                    'right-0' => $index >= $count * 3 / 4,
                    'left-1/2 -translate-x-1/2' => $index >= $count / 4 && $index < $count * 3 / 4,
                ])>
                    <p class="flex items-center gap-2">
                        <span class="inline-block h-0.5 w-3 rounded-full bg-chart-dark dark:bg-chart"></span>
                        <span class="text-base font-semibold text-white dark:text-gray-900">{{ $column['attempted'] }}</span> dikerjakan
                    </p>
                    <p class="mt-0.5">{{ $column['correct'] }} benar · {{ $column['wrong'] }} salah</p>
                    <p class="mt-0.5 text-gray-400 dark:text-gray-500">Lajur {{ $index + 1 }}</p>
                </div>
            </div>
        @endforeach
    </div>
</figure>
