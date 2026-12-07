{{-- Mirrors a question on the public take page, with the key and explanation from the result page. --}}
<div class="space-y-6">
    @unless ($question->is_active)
        <p class="w-fit rounded-full bg-gray-100 px-3 py-1 text-sm text-gray-700 dark:bg-white/[0.06] dark:text-gray-300">
            Soal ini nonaktif, jadi belum muncul di tes.
        </p>
    @endunless

    <p class="font-serif text-2xl tracking-wide text-gray-950 sm:text-3xl dark:text-white">{{ $question->body }}</p>

    <ul class="flex flex-wrap gap-2">
        @foreach ($question->options as $key => $value)
            @php($isKey = $key === $question->answer)
            <li @class([
                'flex grow basis-32 items-center gap-3 rounded-[var(--kertas-radius-field)] px-3 py-2.5',
                'bg-primary-50 ring-2 ring-primary-700 dark:bg-primary-400/10 dark:ring-primary-300' => $isKey,
                'ring-1 ring-gray-950/10 dark:ring-white/15' => ! $isKey,
            ])>
                <span @class([
                    'grid size-7 shrink-0 place-items-center rounded-full text-xs font-medium',
                    'bg-primary-700 text-white dark:bg-primary-300 dark:text-primary-950' => $isKey,
                    'text-gray-500 ring-1 ring-gray-300 dark:text-gray-400 dark:ring-gray-600' => ! $isKey,
                ])>{{ $key }}</span>
                <span class="text-lg font-medium text-gray-950 tabular-nums dark:text-white">{{ $value }}</span>
            </li>
        @endforeach
    </ul>

    <dl class="flex gap-2 text-sm">
        <dt class="text-gray-500 dark:text-gray-400">Kunci</dt>
        <dd class="font-semibold text-gray-950 dark:text-white">{{ $question->answer }}. {{ $question->options[$question->answer] }}</dd>
    </dl>

    <div>
        <h3 class="font-serif text-lg font-medium text-gray-950 dark:text-white">Pembahasan</h3>
        <p class="mt-1 leading-relaxed text-gray-700 dark:text-gray-300">{{ $question->explanation }}</p>
    </div>
</div>
