@props(['code', 'title'])

<x-layout :title="$title" description="{{ $title }}.">
    <header class="max-w-2xl">
        <p class="text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400">Kode {{ $code }}</p>
        <h1 class="mt-3 text-4xl font-medium sm:text-5xl">{{ $title }}</h1>
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ $slot }}</p>
    </header>

    <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-4">
        <x-button :href="route('home')">Ke beranda</x-button>
        <a href="{{ route('tests.index') }}" class="text-sm font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Lihat daftar tes</a>
    </div>
</x-layout>
