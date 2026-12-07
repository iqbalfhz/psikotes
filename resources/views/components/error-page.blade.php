@props(['code', 'title'])

<x-layout :title="$title" description="{{ $title }}.">
    <header class="max-w-2xl">
        <p class="text-xs font-semibold tracking-[0.14em] text-gray-500 uppercase dark:text-gray-400">Kode {{ $code }}</p>
        <h1 class="mt-3 text-4xl font-medium sm:text-5xl">{{ $title }}</h1>
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ $slot }}</p>
    </header>

    <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-4">
        <a href="{{ route('home') }}" class="rounded-full bg-primary-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-800 dark:bg-primary-300 dark:text-primary-950 dark:hover:bg-primary-200">Ke beranda</a>
        <a href="{{ route('tests.index') }}" class="text-sm font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Lihat daftar tes</a>
    </div>
</x-layout>
