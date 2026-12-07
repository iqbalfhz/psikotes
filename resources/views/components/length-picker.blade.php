@props(['lengths', 'route', 'parameters' => []])

{{-- One row per length: question count => minutes. --}}
<section aria-labelledby="judul-jumlah" {{ $attributes }}>
    <h2 id="judul-jumlah" class="text-2xl font-medium">Pilih jumlah soal</h2>
    <ul class="mt-5 max-w-xl divide-y divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]">
        @foreach ($lengths as $count => $minutes)
            <li class="flex items-center gap-4 px-5 py-4 sm:px-6">
                <p class="flex-1">
                    <span class="font-serif text-2xl font-medium tabular-nums">{{ $count }}</span> soal
                    <span class="block text-sm text-gray-600 sm:inline dark:text-gray-300"><span class="hidden sm:inline">· </span>{{ $minutes }} menit</span>
                </p>
                <a href="{{ route($route, [...$parameters, 'jumlah' => $count]) }}" class="shrink-0 rounded-full bg-primary-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">
                    Mulai {{ $count }} soal
                </a>
            </li>
        @endforeach
    </ul>
</section>
