<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /**
     * Back to the test introduction when a session token cannot be used.
     *
     * @param  array<string, mixed>|string  $parameters
     */
    protected function invalidSession(string $route, array|string $parameters = []): RedirectResponse
    {
        return to_route($route, $parameters)
            ->with('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
    }
}
