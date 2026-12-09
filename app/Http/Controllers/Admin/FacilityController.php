<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(): View
    {
        $facilities = Fasilitas::query()
            ->with(['ruangan' => fn ($q) => $q->orderBy('nama_ruangan')])
            ->orderBy('id_fasilitas')
            ->get()
            ->map(function (Fasilitas $fasilitas): array {
                $roomNames = $fasilitas->ruangan
                    ->pluck('nama_ruangan')
                    ->filter()
                    ->values();

                $desc = $roomNames->isNotEmpty()
                    ? 'Tersedia di ' . $roomNames->count() . ' ruangan: ' . $roomNames->implode(', ') . '.'
                    : 'Belum terpasang pada ruangan mana pun.';

                return [
                    'id'          => (int) $fasilitas->id_fasilitas,
                    'name'        => (string) $fasilitas->nama_fasilitas,
                    'desc'        => $desc,
                    'rooms_count' => $roomNames->count(),
                ];
            })
            ->values()
            ->all();

        return view('admin.facilities', [
            'facilities' => $facilities,
        ]);
    }
}
