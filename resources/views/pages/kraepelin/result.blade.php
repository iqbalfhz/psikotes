@php
    $decimal = fn (float $value): string => number_format($value, 1, ',', '.');
    $trend = $score['trend'];
    $trendLabel = $trend > 0 ? '+'.$decimal($trend) : ($trend < 0 ? '−'.$decimal(abs($trend)) : '0');
    $trendText = $trend > 0
        ? 'Paruh akhir rata-rata lebih banyak daripada paruh awal: daya tahan Anda terjaga.'
        : ($trend < 0 ? 'Paruh akhir rata-rata lebih sedikit daripada paruh awal: kecepatan menurun menjelang akhir.' : 'Paruh awal dan paruh akhir sama banyak.');
    $otherMode = collect($test['modes'])->keys()->first(fn (string $name): bool => $name !== $modeName);
    $aspects = [
        ['label' => 'Kecepatan', 'value' => $decimal($score['speed']), 'text' => 'pasangan rata-rata per lajur.'],
        ['label' => 'Ketelitian', 'value' => $decimal($score['accuracy']).'%', 'text' => "jawaban benar dari semua yang dikerjakan ({$score['errors']} salah)."],
        ['label' => 'Keajegan', 'value' => (string) $score['range'], 'text' => 'selisih lajur terbanyak dan tersedikit. Makin kecil, makin stabil.'],
        ['label' => 'Ketahanan', 'value' => $trendLabel, 'text' => $trendText],
    ];
@endphp

<x-layout :indexable="false" :title="'Hasil '.$test['name']" :description="$test['description']">
    <header class="max-w-2xl">
        <p class="text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400">Hasil latihan · {{ $mode['columns'] }} lajur × {{ $mode['seconds'] }} detik</p>
        <h1 class="mt-3 text-4xl font-medium sm:text-5xl">{{ $test['name'] }}</h1>
    </header>

    <dl class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($aspects as $aspect)
            <div class="rounded-box bg-white px-5 py-5 shadow-kertas ring-1 ring-gray-950/[0.06] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $aspect['label'] }}</dt>
                <dd class="mt-2">
                    <span class="font-serif text-4xl font-medium">{{ $aspect['value'] }}</span>
                    <span class="mt-2 block text-sm leading-relaxed text-gray-600 dark:text-gray-300">{{ $aspect['text'] }}</span>
                </dd>
            </div>
        @endforeach
    </dl>

    <section aria-label="Grafik per lajur" class="mt-6 rounded-box bg-white px-5 py-6 shadow-kertas ring-1 ring-gray-950/[0.06] sm:px-7 dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
        <x-kraepelin-chart :columns="$score['columns']" />

        <details class="mt-2 text-sm">
            <summary class="cursor-pointer font-medium text-gray-700 dark:text-gray-300">Lihat angka per lajur</summary>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full max-w-md text-left tabular-nums">
                    <thead class="text-gray-500 dark:text-gray-400">
                        <tr>
                            <th scope="col" class="py-1.5 pr-4 font-medium">Lajur</th>
                            <th scope="col" class="py-1.5 pr-4 font-medium">Dikerjakan</th>
                            <th scope="col" class="py-1.5 pr-4 font-medium">Benar</th>
                            <th scope="col" class="py-1.5 font-medium">Salah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-950/[0.06] dark:divide-white/[0.07]">
                        @foreach ($score['columns'] as $index => $column)
                            <tr>
                                <th scope="row" class="py-1.5 pr-4 font-medium">{{ $index + 1 }}</th>
                                <td class="py-1.5 pr-4">{{ $column['attempted'] }}</td>
                                <td class="py-1.5 pr-4">{{ $column['correct'] }}</td>
                                <td class="py-1.5">{{ $column['wrong'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    <p class="mt-6 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">
        Ini gambaran latihan, bukan skor resmi. Setiap lembaga memakai norma penilaiannya sendiri.
        <x-history-entry
            :attempt="$attemptId"
            :test="$test['slug']"
            :detail="$mode['columns'].' lajur × '.$mode['seconds'].' detik'"
            :score="'Kecepatan '.$aspects[0]['value'].' · Ketelitian '.$aspects[1]['value']"
            :extra="'Keajegan '.$aspects[2]['value'].' · Ketahanan '.$aspects[3]['value']"
        />
    </p>

    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
        <a href="{{ route('kraepelin.take', ['mode' => $modeName]) }}" class="rounded-full bg-primary-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
            Ulangi dengan lajur baru
        </a>
        @if ($otherMode)
            <a href="{{ route('kraepelin.take', ['mode' => $otherMode]) }}" class="text-sm font-medium text-gray-700 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-gray-200 dark:decoration-gray-600">
                Coba versi {{ $otherMode }}
            </a>
        @endif
        <a href="{{ route('tests.index') }}" class="text-sm font-medium text-gray-700 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-gray-200 dark:decoration-gray-600">
            Kembali ke daftar tes
        </a>
    </div>
</x-layout>
