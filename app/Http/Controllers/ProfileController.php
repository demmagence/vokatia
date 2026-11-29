<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Halaman profil: memakai layout mobile untuk Siswa dan layout dashboard untuk peran lain.
     */
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['studentProfile.department', 'company']);

        return view('profile.edit', [
            'user' => $user,
            'layout' => $user->role === UserRole::Student ? 'layouts.student' : 'layouts.dashboard',
        ]);
    }

    /**
     * Memperbarui nomor telepon, foto profil, dan/atau kata sandi.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $attributes = ['phone' => $request->validated('phone')];

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $attributes['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        if ($request->filled('password')) {
            $attributes['password'] = $request->validated('password');
        }

        $user->update($attributes);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
