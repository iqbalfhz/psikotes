@props(['question', 'id'])

@php
    $isAnalogy = $question['type'] === 'analogi';
    $cell = 'aspect-square min-w-0 max-w-24 flex-1 rounded-field';
@endphp

{{-- Series: four figures then the blank. Analogy: A : B = C : ? --}}
<div {{ $attributes->class('flex items-center gap-1.5 sm:gap-3') }}>
    @foreach ($question['prompt'] as $figure)
        @if ($isAnalogy && ! $loop->first)
            <span aria-hidden="true" class="shrink-0 font-serif text-xl text-gray-500 dark:text-gray-400">{{ $loop->index === 1 ? ':' : '=' }}</span>
        @endif
        <span class="{{ $cell }} p-1 ring-1 ring-gray-950/10 dark:ring-white/15 [&>svg]:size-full">{!! App\FigureReasoning\FigureRenderer::svg($figure, "{$id}-{$loop->index}") !!}</span>
    @endforeach

    @if ($isAnalogy)
        <span aria-hidden="true" class="shrink-0 font-serif text-xl text-gray-500 dark:text-gray-400">:</span>
    @endif
    <span aria-hidden="true" class="{{ $cell }} grid place-items-center border border-dashed border-gray-400 font-serif text-3xl text-gray-500 dark:border-gray-600 dark:text-gray-400">?</span>
</div>
