<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * 1-Click Demo Quick Login untuk juri/penguji.
     *
     * Hanya berfungsi bila APP_DEMO=true. Tetap melewati proteksi CSRF (method POST)
     * dan rate limiter, serta meregenerasi session seperti login biasa.
     */
    public function __invoke(Request $request, UserRole $role): RedirectResponse
    {
        abort_unless(config('vokatia.demo_mode'), 404);

        $user = User::query()
            ->where('email', config("vokatia.demo_accounts.{$role->value}"))
            ->where('role', $role)
            ->firstOrFail();

        Auth::login($user);
        $request->session()->regenerate();

        $this->logger->log($user, 'auth.demo_login', $user, 'Masuk melalui Quick Login demo');

        return redirect()->route($role->homeRoute());
    }
}
