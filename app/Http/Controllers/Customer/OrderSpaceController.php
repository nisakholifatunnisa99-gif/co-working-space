<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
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
            $jumlahKursi = $ruangan->kursi_aktif_count > 0
                ? $ruangan->kursi_aktif_count
                : $ruangan->kapasitas;

            $bonusList = $ruangan->menuBonus
                ->pluck('nama_menu')
                ->implode(', ');

            $facilities = $ruangan->fasilitas->map(fn (Fasilitas $f) => (object) [
                'id'          => $f->id_fasilitas,
                'name'        => $f->nama_fasilitas,
                'description' => $f->deskripsi,
            ])->all();

            return (object) [
                'id'             => $ruangan->id_ruangan,
                'slug'           => $ruangan->slug,
                'name'           => $ruangan->nama_ruangan,
                'button_label'   => 'Pesan ' . $ruangan->nama_ruangan,
                'category'       => $ruangan->jenis_ruangan,
                'type_label'     => $ruangan->jenis_ruangan === 'private' ? 'Private Room' : 'Shared Space',
                'capacity_label' => $jumlahKursi . ' kursi',
                'price'          => (int) ($ruangan->tarifPerJamAktif?->harga_tarif ?? 0),
                'image'          => $ruangan->fotoUrl(),
                'description'    => $ruangan->deskripsi ?: 'Ruang kerja nyaman di Pangrango Space.',
                'facilities'     => $facilities,
                'bonus'          => $bonusList,
            ];
        });

        return view('customer.order-space', [
            'spaces' => $spaces,
        ]);
    }
}