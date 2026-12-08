@props(['attempt', 'test', 'detail', 'score', 'extra' => ''])

{{-- resources/js/app.js stores this summary in localStorage; Blade escapes the JSON, so no inline script is needed. --}}
<span data-history-entry="{{ json_encode(['id' => $attempt, 'test' => $test, 'detail' => $detail, 'score' => $score, 'extra' => $extra], JSON_UNESCAPED_UNICODE) }}">
    Ringkasan hasil ini tersimpan di <a href="{{ route('history') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Riwayat</a> pada browser ini dan tidak dikirim ke server.
</span>
