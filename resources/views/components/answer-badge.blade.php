@props(['chosen', 'answer'])

@php
    $isCorrect = $chosen === $answer;
@endphp

<span @class([
    'rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap',
    'bg-primary-100 text-primary-800 dark:bg-primary-400/15 dark:text-primary-200' => $isCorrect,
    'bg-danger/10 text-danger dark:bg-danger/20 dark:text-red-200' => ! $isCorrect && $chosen !== null,
    'bg-gray-100 text-gray-600 dark:bg-white/[0.06] dark:text-gray-300' => $chosen === null,
])>{{ $isCorrect ? 'Benar' : ($chosen === null ? 'Tidak dijawab' : 'Salah') }}</span>
