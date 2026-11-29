<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapController extends Controller
{
    /**
     * Peta sebaran penempatan PKL. Guru hanya melihat perusahaan tempat siswa bimbingannya.
     */
    public function __invoke(Request $request, DashboardAnalyticsService $dashboard): View
    {
        $user = $request->user();

        return view('map', [
            'markers' => $dashboard->placementMap($user->role === UserRole::Teacher ? $user : null),
        ]);
    }
}
