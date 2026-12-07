<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ruangan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'booking_today'    => 18,
            'refund_pending'   => 3,
            'menu_available'   => 24,
            'spaces_available' => Ruangan::query()->tersedia()->count(),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
        ]);
    }
}
