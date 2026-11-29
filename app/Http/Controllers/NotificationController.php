<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Daftar notifikasi milik pengguna yang sedang login.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => $user->notifications()->paginate(15),
            'layout' => $user->role === UserRole::Student ? 'layouts.student' : 'layouts.dashboard',
        ]);
    }

    /**
     * Menandai notifikasi sebagai dibaca lalu mengarahkan ke halaman terkait.
     * Query dibatasi ke notifikasi milik pengguna sendiri (anti-IDOR).
     */
    public function show(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        return redirect($item->data['url'] ?? route('home'));
    }

    /**
     * Menandai seluruh notifikasi sebagai dibaca.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
