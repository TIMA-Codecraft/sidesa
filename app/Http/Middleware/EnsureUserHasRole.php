<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->is_active) {
            auth()->logout();

            return to_route('login')->withErrors([
                'email' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        // Cek apakah user memiliki salah satu dari role yang diizinkan
        if ($roles !== [] && ! $user->hasRole($roles)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses yang memadai untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
