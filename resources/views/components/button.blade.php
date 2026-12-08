@props(['href' => null, 'small' => false])

@php
    $classes = [
        'rounded-full bg-primary-700 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200',
        'px-5 py-2.5' => $small,
        'px-6 py-3' => ! $small,
    ];
@endphp

{{-- The primary action: a link when href is given, otherwise a submit button. --}}
@if ($href === null)
    <button {{ $attributes->class($classes)->merge(['type' => 'submit']) }}>{{ $slot }}</button>
@else
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@endif
