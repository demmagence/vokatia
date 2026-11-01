<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * Menampilkan halaman login beserta panel Quick Login (bila mode demo aktif).
     */
    public function create(): View
    {
        return view('auth.login', [
            'demoMode' => config('vokatia.demo_mode'),
        ]);
    }

    /**
     * Memproses login, lalu meregenerasi session ID untuk mencegah session fixation.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();
        $this->logger->log($user, 'auth.login', $user, 'Masuk ke sistem');

        return redirect()->intended(route($user->role->homeRoute()));
    }

    /**
     * Logout: menghapus autentikasi, menginvalidasi session, dan membuat ulang CSRF token.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
