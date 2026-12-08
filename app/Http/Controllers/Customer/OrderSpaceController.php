<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ruangan;
use Illuminate\View\View;

class OrderSpaceController extends Controller
{
    public function index(): View
    {
        $ruangans = Ruangan::query()
            ->tersedia()
            ->with([
                'tarifPerJamAktif',
                'fasilitas',
                'menuBonus',
            ])
            ->withCount('kursiAktif')
            ->orderBy('id_ruangan')
            ->get();

        $spaces = $ruangans->map(function (Ruangan $ruangan) {
            $jumlahKursi = $ruangan->jumlahKursiEfektif();

            $bonusList = $ruangan->menuBonus
                ->pluck('nama_menu')
                ->implode(', ');

            return (object) [
                'id'             => $ruangan->id_ruangan,
                'slug'           => $ruangan->slug,
                'name'           => $ruangan->nama_ruangan,
                'button_label'   => 'Pesan ' . $ruangan->nama_ruangan,
                'category'       => $ruangan->isPrivate() ? 'private' : 'shared',
                'type_label'     => $ruangan->isPrivate() ? 'Private Room' : 'Shared Space',
                'capacity_label' => $jumlahKursi . ' kursi',
                'price'          => $ruangan->hargaPerJam(),
                'image'          => $ruangan->fotoUrl(),
                'description'    => $ruangan->deskripsi ?: 'Ruang kerja nyaman di Pangrango Space.',
                'facilities'     => $ruangan->fasilitas->pluck('nama_fasilitas')->all(),
                'bonus'          => $bonusList,
            ];
        });

        return view('customer.order-space', [
            'spaces' => $spaces,
        ]);
    }
}
