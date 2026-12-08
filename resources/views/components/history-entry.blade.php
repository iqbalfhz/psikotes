@props(['attempt', 'test', 'detail', 'score', 'extra' => ''])

{{-- resources/js/history.js stores this summary in localStorage and swaps in the second sentence when storage fails. Blade escapes the JSON, so no inline script is needed. --}}
<span data-history-entry="{{ json_encode(['id' => $attempt, 'test' => $test, 'detail' => $detail, 'score' => $score, 'extra' => $extra], JSON_UNESCAPED_UNICODE) }}">
    <span data-history-saved>Ringkasan hasil ini tersimpan di <a href="{{ route('history') }}" class="font-medium text-gray-900 underline decoration-gray-300 underline-offset-4 hover:decoration-gray-700 dark:text-white dark:decoration-gray-600">Riwayat</a> pada browser ini dan tidak dikirim ke server.</span>
    <span data-history-failed hidden>Ringkasan hasil ini tidak bisa disimpan karena penyimpanan browser penuh atau diblokir.</span>
</span>
