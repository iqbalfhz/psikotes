@props(['slug', 'heading', 'limit' => null])

{{-- Hidden until resources/js/history.js finds results for this test in localStorage. --}}
<section hidden aria-labelledby="riwayat-{{ $slug }}" {{ $attributes }}>
    <h2 id="riwayat-{{ $slug }}" class="text-2xl font-medium">{{ $heading }}</h2>
    <ol data-history-list="{{ $slug }}" data-limit="{{ $limit }}" class="mt-5 max-w-xl divide-y divide-gray-950/[0.06] rounded-box bg-white shadow-kertas ring-1 ring-gray-950/[0.06] dark:divide-white/[0.07] dark:bg-gray-900 dark:shadow-none dark:ring-white/[0.07]"></ol>
    <template>
        <li class="grid gap-y-1 px-5 py-4 sm:grid-cols-[1fr_auto] sm:gap-x-6 sm:px-6">
            <div>
                <p data-field="score" class="font-serif text-xl font-medium tabular-nums"></p>
                <p data-field="summary" class="mt-0.5 text-sm text-gray-600 dark:text-gray-300"></p>
            </div>
            <time data-field="date" class="text-sm text-gray-500 tabular-nums sm:pt-1 dark:text-gray-400"></time>
        </li>
    </template>
    @if ($slot->isNotEmpty())
        <p class="mt-4 text-sm">{{ $slot }}</p>
    @endif
</section>
