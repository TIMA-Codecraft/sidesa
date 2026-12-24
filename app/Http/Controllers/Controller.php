<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\View;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Resolusi jumlah item per halaman dari query string `per_page` secara aman (whitelisted)
     * sekaligus membagikan daftar opsi limit ke view pagination.
     *
     * @param  array<int, int>|null  $allowed
     */
    protected function resolvePerPage(Request $request, int $default = 15, ?array $allowed = null): int
    {
        $options = $allowed ?? [10, 15, 25, 50, 100];

        if (! in_array($default, $options, true)) {
            $options[] = $default;
            sort($options);
        }

        View::share('paginationPerPageOptions', $options);

        $requested = (int) $request->query('per_page', $default);

        return in_array($requested, $options, true) ? $requested : $default;
    }
}
