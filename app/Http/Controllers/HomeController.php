<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Mengarahkan pengunjung: tamu ke halaman login, pengguna ke beranda sesuai perannya.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        return $user
            ? redirect()->route($user->role->homeRoute())
            : redirect()->route('login');
    }
}
