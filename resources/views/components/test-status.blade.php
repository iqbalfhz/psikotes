@props(['status'])

@php
    use App\Support\TestCatalog;

    $isAvailable = $status === TestCatalog::STATUS_AVAILABLE;
@endphp

<span {{ $attributes->class([
    'rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-primary-100 text-primary-800 dark:bg-primary-400/15 dark:text-primary-200' => $isAvailable,
    'bg-gray-100 text-gray-600 dark:bg-white/[0.06] dark:text-gray-300' => ! $isAvailable,
]) }}>{{ $isAvailable ? 'Tersedia' : 'Segera tersedia' }}</span>
