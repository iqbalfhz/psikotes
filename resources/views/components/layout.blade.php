@props([
    'title' => null,
    'description' => 'Latihan psikotes kerja dan tes buta warna. Gratis dan tanpa login.',
    'indexable' => true,
])

@php
    $pageTitle = $title ? $title.' · '.config('app.name') : config('app.name');

    $navigation = [
        'home' => 'Beranda',
        'tests.index' => 'Daftar tes',
        'history' => 'Riwayat',
        'about' => 'Tentang',
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ $description }}">
        @unless ($indexable)
            <meta name="robots" content="noindex">
        @endunless
        <meta name="color-scheme" content="light dark">

        <title>{{ $pageTitle }}</title>
        <link rel="canonical" href="{{ url()->current() }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:locale" content="id_ID">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta name="twitter:card" content="summary">

        {{-- Dipasang sebelum CSS supaya halaman tidak berkedip saat mode gelap aktif. Nonce wajib karena CSP. --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (() => {
                let choice = null;
                try {
                    choice = localStorage.getItem('theme');
                } catch (error) {
                    // Storage diblokir browser: ikut perangkat.
                    if (!(error instanceof DOMException)) {
                        throw error;
                    }
                }
                const isDark = choice === 'dark' || (choice !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', isDark);
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-ground font-sans text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
        <a href="#konten" class="sr-only rounded-full bg-gray-900 px-4 py-2 text-sm text-white focus:not-sr-only focus:absolute focus:top-3 focus:left-3 dark:bg-white dark:text-gray-900">
            Langsung ke konten
        </a>

        <header class="mx-auto flex w-full max-w-5xl flex-wrap items-center gap-x-6 gap-y-3 px-5 pt-6 sm:px-8 sm:pt-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-serif text-xl font-medium tracking-tight">
                <span aria-hidden="true" class="size-3.5 rounded-full bg-primary-600 ring-4 ring-primary-600/15 dark:bg-primary-400 dark:ring-primary-400/20"></span>
                {{ config('app.name') }}
            </a>

            <button
                type="button"
                data-theme-toggle
                aria-pressed="false"
                aria-label="Mode gelap"
                title="Ganti mode terang/gelap"
                class="ml-auto grid size-9 place-items-center rounded-full text-gray-600 ring-1 ring-gray-950/10 transition hover:bg-white hover:text-gray-900 sm:order-last sm:ml-0 dark:text-gray-300 dark:ring-white/15 dark:hover:bg-white/10 dark:hover:text-white"
            >
                <svg class="size-[18px] dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.5 14.1A8.5 8.5 0 0 1 9.9 3.5a8.5 8.5 0 1 0 10.6 10.6Z" />
                </svg>
                <svg class="hidden size-[18px] dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4" />
                </svg>
            </button>

            <nav aria-label="Navigasi utama" class="-mx-2 w-full overflow-x-auto sm:mx-0 sm:ml-auto sm:w-auto">
                <ul class="flex gap-1 text-sm font-medium">
                    @foreach ($navigation as $routeName => $label)
                        <li>
                            <a
                                href="{{ route($routeName) }}"
                                @if (request()->routeIs(...($routeName === 'tests.index' ? ['tests.*', 'color-vision.*', 'kraepelin.*', 'figure-reasoning.*'] : [$routeName]))) aria-current="page" @endif
                                class="block rounded-full px-2 py-1.5 whitespace-nowrap sm:px-3 text-gray-600 transition hover:text-gray-950 aria-[current=page]:bg-primary-100/70 aria-[current=page]:text-primary-800 dark:text-gray-400 dark:hover:text-white dark:aria-[current=page]:bg-primary-400/15 dark:aria-[current=page]:text-primary-200"
                            >
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </header>

        <main id="konten" class="mx-auto w-full max-w-5xl flex-1 px-5 py-14 sm:px-8 sm:py-20">
            {{ $slot }}
        </main>

        <footer class="border-t border-gray-950/[0.06] dark:border-white/[0.07]">
            <div class="mx-auto flex max-w-5xl flex-col gap-3 px-5 py-8 text-sm text-gray-500 sm:flex-row sm:items-center sm:justify-between sm:px-8 dark:text-gray-400">
                <p>
                    Latihan mandiri, bukan tes psikologi resmi.
                    <a href="{{ route('disclaimer') }}" class="font-medium text-gray-700 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-gray-200 dark:decoration-gray-600">Baca disclaimer</a>
                </p>
                <a href="https://github.com/iqbalfhz/psikotes" class="hover:text-gray-800 dark:hover:text-gray-200">Kode sumber di GitHub</a>
            </div>
        </footer>
    </body>
</html>
