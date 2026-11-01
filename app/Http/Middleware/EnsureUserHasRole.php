<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-Based Access Control: membatasi akses route berdasarkan peran pengguna.
 *
 * Contoh pemakaian: Route::middleware('role:admin,teacher').
 */
class EnsureUserHasRole
{
    /**
     * Menolak request (HTTP 403) bila peran pengguna tidak termasuk daftar yang diizinkan.
     *
     * @param  string  ...$roles  Daftar nilai App\Enums\UserRole yang diizinkan
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->role->value, $roles, true)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
