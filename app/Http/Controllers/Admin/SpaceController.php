<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ruangan;
use Illuminate\View\View;

class SpaceController extends Controller
{
    public function index(): View
    {
        $ruangans = Ruangan::query()
            ->with([
                'tarifPerJamAktif',
                'fasilitas',
            ])
            ->withCount('kursiAktif')
            ->orderBy('id_ruangan')
            ->get();

        $spaces = $ruangans->map(function (Ruangan $ruangan) {
            $jumlahKursi = $ruangan->kursi_aktif_count > 0
                ? $ruangan->kursi_aktif_count
                : $ruangan->kapasitas;

            $fasilitasText = $ruangan->fasilitas
                ->pluck('nama_fasilitas')
                ->implode(', ');

            $deskripsi = filled($ruangan->deskripsi)
                ? $ruangan->deskripsi
                : ($fasilitasText ?: 'Ruang kerja nyaman di Pangrango Space.');

            return [
                'id'       => $ruangan->id_ruangan,
                'name'     => $ruangan->nama_ruangan,
                'category' => $ruangan->jenis_ruangan === 'private' ? 'Private' : 'Shared',
                'seats'    => $jumlahKursi,
                'price'    => (int) ($ruangan->tarifPerJamAktif?->harga_tarif ?? 0),
                'desc'     => $deskripsi,
                'image'    => $ruangan->fotoUrl(),
            ];
        })->values()->all();

        return view('admin.spaces', [
            'spaces' => $spaces,
        ]);
    }
}
