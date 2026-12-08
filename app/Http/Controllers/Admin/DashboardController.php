<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Ruangan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $menuCount = Menu::query()->tersedia()->count()
            + PaketMenu::query()->tersedia()->count();

        $stats = [
            'booking_today'    => 18,
            'refund_pending'   => 3,
            'menu_available'   => $menuCount,
            'spaces_available' => Ruangan::query()->tersedia()->count(),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
        ]);
    }
}
