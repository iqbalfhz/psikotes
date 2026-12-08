@php
    $verdicts = [
        'tidak-dinilai' => [
            'title' => 'Hasil tidak bisa dinilai',
            'body' => 'Angka pada pelat contoh seharusnya terbaca oleh semua orang. Periksa kecerahan layar, matikan mode malam atau filter cahaya biru, lalu ulangi tesnya.',
        ],
        'tidak-ada-tanda' => [
            'title' => 'Tidak ada tanda kesulitan membedakan merah dan hijau',
            'body' => 'Semua pelat uji terbaca pada latihan ini. Ingat, warna layar berbeda-beda antarperangkat dan latihan ini bukan pemeriksaan resmi.',
        ],
        'ulangi' => [
            'title' => 'Ada pelat yang terlewat',
            'body' => 'Ulangi dengan layar yang terang dan tanpa filter cahaya biru. Kalau hasilnya tetap sama, pertimbangkan memeriksakan mata.',
        ],
        'periksakan' => [
            'title' => 'Ada tanda kesulitan membedakan merah dan hijau',
            'body' => 'Periksakan ke dokter mata untuk pemeriksaan penglihatan warna yang sah. Hasil latihan ini bukan diagnosis.',
        ],
    ];
    $readCount = $testPlateCount - $errorCount;
@endphp

<x-layout :indexable="false" :title="'Hasil '.$test['name']" :description="$test['description']">
    <header class="max-w-2xl">
        <p class="text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400">Hasil latihan · {{ ucfirst($modeName) }}, {{ $testPlateCount }} pelat uji</p>
        <h1 class="mt-3 text-4xl font-medium sm:text-5xl">{{ $test['name'] }}</h1>
    </header>

    <section aria-label="Ringkasan hasil" class="mt-10 grid gap-8 rounded-box bg-white px-6 py-7 shadow-kertas ring-1 ring-gray-950/[0.06] sm:grid-cols-[auto_1fr] sm:items-center sm:gap-12 sm:px-8 dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
        <p class="font-serif leading-none">
            <span class="text-7xl font-medium tabular-nums">{{ $readCount }}</span>
            <span class="text-3xl text-gray-500 tabular-nums dark:text-gray-400">/ {{ $testPlateCount }}</span>
            <span class="mt-3 block font-sans text-sm text-gray-600 dark:text-gray-300">pelat uji terbaca</span>
        </p>
        <div>
            <h2 class="text-2xl font-medium">{{ $verdicts[$verdict]['title'] }}</h2>
            <p class="mt-2 leading-relaxed text-gray-700 dark:text-gray-300">{{ $verdicts[$verdict]['body'] }}</p>
        </div>
    </section>

    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
        <a href="{{ route('color-vision.take', ['mode' => $modeName]) }}" class="rounded-full bg-primary-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
            Ulangi dengan pelat baru
        </a>
        <a href="{{ route('tests.index') }}" class="text-sm font-medium text-gray-700 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-gray-200 dark:decoration-gray-600">
            Kembali ke daftar tes
        </a>
    </div>
    <p class="mt-4 max-w-2xl text-sm text-gray-500 dark:text-gray-400">
        Latihan ini hanya menyaring kesulitan merah-hijau dan tidak menggantikan pemeriksaan dokter mata.
        <x-history-entry
            :attempt="$attemptId"
            :test="$test['slug']"
            :detail="$testPlateCount.' pelat uji'"
            :score="$readCount.' / '.$testPlateCount.' pelat terbaca'"
            :extra="$verdicts[$verdict]['title']"
        />
    </p>

    <section aria-labelledby="judul-rincian" class="mt-16">
        <h2 id="judul-rincian" class="text-3xl font-medium">Rincian per pelat</h2>

        <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($results as $result)
                <li class="flex items-center gap-4 rounded-box bg-white p-4 shadow-kertas ring-1 ring-gray-950/[0.06] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
                    {{-- Re-drawn from the seed in the token; built from numbers and hex colours only. --}}
                    <div role="img" aria-label="Pelat {{ $loop->iteration }}" class="w-24 shrink-0">{!! $result['svg'] !!}</div>
                    <div class="min-w-0 text-sm">
                        <p class="font-medium">Pelat {{ $loop->iteration }}@if ($loop->first) <span class="font-normal text-gray-500 dark:text-gray-400">(contoh)</span>@endif</p>
                        <dl class="mt-1.5 space-y-0.5">
                            <div class="flex gap-2">
                                <dt class="whitespace-nowrap text-gray-500 dark:text-gray-400">Angka</dt>
                                <dd class="font-semibold tabular-nums">{{ $result['number'] }}</dd>
                            </div>
                            <div class="flex gap-2">
                                <dt class="whitespace-nowrap text-gray-500 dark:text-gray-400">Jawaban</dt>
                                <dd class="font-semibold tabular-nums">{{ $result['answer'] ?? 'Tidak terlihat' }}</dd>
                            </div>
                        </dl>
                        <span @class([
                            'mt-2 inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold',
                            'bg-primary-100 text-primary-800 dark:bg-primary-400/15 dark:text-primary-200' => $result['correct'],
                            'bg-danger/10 text-danger dark:bg-danger/20 dark:text-red-200' => ! $result['correct'],
                        ])>{{ $result['correct'] ? 'Terbaca' : 'Tidak terbaca' }}</span>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
</x-layout>
