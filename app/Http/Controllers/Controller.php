<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Ambil jumlah baris per halaman dari query string dengan whitelist aman.
     *
     * @param  array<int, int>  $allowed
     */
    protected function resolvePerPage(Request $request, array $allowed = [10, 25, 50, 100], int $default = 10): int
    {
        $perPage = (int) $request->input('per_page', $default);

        return in_array($perPage, $allowed, true) ? $perPage : $default;
    }
}
