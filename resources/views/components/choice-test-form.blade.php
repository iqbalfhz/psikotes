@props(['action', 'token', 'test', 'questionCount', 'minutes'])

@php
    use App\Support\ChoiceResults;
@endphp

{{-- Timed multiple-choice form; the slot holds one <li> per question. resources/js/test-timer.js runs the timer and the answered count. --}}
<form method="POST" action="{{ $action }}" data-test-form>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="sticky top-0 z-10 -mx-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-1 border-b border-gray-950/[0.08] bg-ground px-5 py-3 sm:-mx-8 sm:px-8 dark:border-white/10 dark:bg-gray-950">
        <h1 class="text-xl font-medium">{{ $test['name'] }}</h1>
        <div class="flex items-center gap-5 text-sm">
            <p class="text-gray-600 dark:text-gray-300"><span data-answered class="font-semibold tabular-nums">0</span> dari {{ $questionCount }} terjawab</p>
            <p class="flex items-center gap-2">
                <span class="text-gray-500 dark:text-gray-400">Sisa waktu</span>
                <span role="timer" data-timer="{{ $minutes * ChoiceResults::SECONDS_PER_MINUTE }}" class="rounded-full bg-white px-3 py-1 font-semibold tabular-nums ring-1 ring-gray-950/[0.08] data-ending:bg-danger data-ending:text-white data-ending:ring-danger dark:bg-gray-900 dark:ring-white/10">{{ $minutes }}:00</span>
            </p>
        </div>
    </div>

    <ol class="mt-8 space-y-5">
        {{ $slot }}
    </ol>

    <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3">
        <x-button>Kirim jawaban</x-button>
        <p class="text-sm text-gray-600 dark:text-gray-400">Soal yang belum dijawab dihitung salah.</p>
    </div>
</form>
