@props(['status'])

<span {{ $attributes->class([
    'rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-primary-100 text-primary-800 dark:bg-primary-400/15 dark:text-primary-200' => $status === 'tersedia',
    'bg-gray-100 text-gray-600 dark:bg-white/[0.06] dark:text-gray-300' => $status !== 'tersedia',
]) }}>{{ $status === 'tersedia' ? 'Tersedia' : 'Segera tersedia' }}</span>
