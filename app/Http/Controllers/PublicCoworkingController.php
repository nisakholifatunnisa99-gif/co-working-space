<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Ruangan;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicCoworkingController extends Controller
{
    public function index(): View
    {
        $spaces = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with([
                'tarif' => fn ($query) => $query->whereNull('berlaku_sampai'),
            ])
            ->withCount([
                'kursi as kursi_aktif_count' => fn ($query) => $query->where('status_aktif', true),
            ])
            ->orderBy('id_ruangan')
            ->get()
            ->map(fn (Ruangan $ruangan): object => $this->formatSpaceCard($ruangan));

        return view('pages.coworking', [
            'spaces' => $spaces,
        ]);
    }

    public function show(string $identifier): View
    {
        $query = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with([
                'tarif' => fn ($q) => $q->whereNull('berlaku_sampai'),
                'fasilitas',
                'kursi' => fn ($q) => $q->orderBy('kode_kursi'),
            ])
            ->withCount([
                'kursi as kursi_aktif_count' => fn ($q) => $q->where('status_aktif', true),
            ]);

        $ruangan = (clone $query)->where('slug', $identifier)->first();

        if ($ruangan === null && ctype_digit($identifier)) {
            $ruangan = (clone $query)->where('id_ruangan', (int) $identifier)->first();
        }

        if ($ruangan === null) {
            abort(404);
        }

        $space = $this->formatSpaceDetail($ruangan);
        $seatZones = $this->buildSeatZones($ruangan);
        $fnbPackages = $this->buildFnbPackages();

        $viewData = [
            'space' => $space,
            'fnbPackages' => $fnbPackages,
        ];

        if (count($seatZones) > 0) {
            $viewData['seatZones'] = $seatZones;
        }

        return view('pages.coworking-detail', $viewData);
    }

    private function formatSpaceCard(Ruangan $ruangan): object
    {
        $hourlyRate = $this->resolveHourlyRate($ruangan);

        $capacityLabel = $ruangan->jenis_ruangan === 'shared'
            ? ($ruangan->kursi_aktif_count > 0
                ? "{$ruangan->kursi_aktif_count} Kursi (Shared)"
                : '1 Kursi (Hot Desk)')
            : "1–{$ruangan->kapasitas} Orang";

        return (object) [
            'id' => $ruangan->slug,
            'db_id' => $ruangan->id_ruangan,
            'type' => $ruangan->jenis_ruangan,
            'name' => $ruangan->nama_ruangan,
            'description' => $ruangan->deskripsi ?? '',
            'price' => $hourlyRate,
            'unit' => 'jam',
            'capacity' => $capacityLabel,
            'image' => $this->resolveImageUrl($ruangan->foto_ruangan, 'images/share.jpg'),
        ];
    }

    private function formatSpaceDetail(Ruangan $ruangan): object
    {
        $hourlyRate = $this->resolveHourlyRate($ruangan);
        $effectiveCapacity = $ruangan->jenis_ruangan === 'shared'
            ? max(1, (int) ($ruangan->kursi_aktif_count ?: $ruangan->kapasitas))
            : (int) $ruangan->kapasitas;

        $facilities = $ruangan->fasilitas
            ->map(fn ($fas): array => [
                'icon' => $this->resolveFacilityIcon($fas->nama_fasilitas),
                'label' => $fas->nama_fasilitas,
            ])
            ->values()
            ->all();

        return (object) [
            'id' => $ruangan->slug,
            'db_id' => $ruangan->id_ruangan,
            'type' => $ruangan->jenis_ruangan,
            'name' => $ruangan->nama_ruangan,
            'price' => $hourlyRate,
            'unit' => 'jam',
            'pax' => $ruangan->jenis_ruangan === 'shared'
                ? "1–{$effectiveCapacity} Kursi"
                : "1–{$effectiveCapacity} Pax",
            'max_participants' => $effectiveCapacity,
            'image' => $this->resolveImageUrl($ruangan->foto_ruangan, 'images/share.jpg'),
            'description' => $ruangan->deskripsi ?? '',
            'facilities' => $facilities,
        ];
    }

    private function buildSeatZones(Ruangan $ruangan): array
    {
        if ($ruangan->jenis_ruangan !== 'shared' || $ruangan->kursi->isEmpty()) {
            return [];
        }

        return $ruangan->kursi
            ->groupBy(fn ($kursi): string => $kursi->zona_meja ?: 'MEJA ZONA A')
            ->map(function ($seats, string $zoneTitle): array {
                $mapped = $seats->values()->map(fn ($seat): array => [
                    'code' => $seat->kode_kursi,
                    'booked' => ! (bool) $seat->status_aktif,
                ]);

                $half = (int) ceil($mapped->count() / 2);

                return [
                    'title' => $zoneTitle,
                    'desk' => Str::title(Str::lower(str_replace('MEJA ', 'Meja kerja ', $zoneTitle))),
                    'top' => $mapped->slice(0, $half)->values()->all(),
                    'bottom' => $mapped->slice($half)->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function buildFnbPackages(): array
    {
        $packages = [
            ['id' => '', 'label' => 'Tanpa paket', 'price' => 0],
        ];

        PaketMenu::query()
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_paket_menu')
            ->get()
            ->each(function (PaketMenu $paket) use (&$packages): void {
                $price = (int) ($paket->harga_promo ?? $paket->harga);
                $packages[] = [
                    'id' => 'paket-'.$paket->id_paket_menu,
                    'label' => $paket->nama_paket.' (+Rp '.number_format($price, 0, ',', '.').')',
                    'price' => $price,
                ];
            });

        Menu::query()
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->where('tampil_beranda', true)
            ->orderBy('id_menu')
            ->take(3)
            ->get()
            ->each(function (Menu $menu) use (&$packages): void {
                $price = (int) ($menu->harga_promo ?? $menu->harga);
                $packages[] = [
                    'id' => 'menu-'.$menu->id_menu,
                    'label' => $menu->nama_menu.' (+Rp '.number_format($price, 0, ',', '.').')',
                    'price' => $price,
                ];
            });

        return $packages;
    }

    private function resolveHourlyRate(Ruangan $ruangan): int
    {
        $perJam = $ruangan->tarif->firstWhere('nama_paket', 'per_jam');

        if ($perJam !== null) {
            return (int) $perJam->harga_tarif;
        }

        $fallback = $ruangan->tarif->first();

        return $fallback ? (int) $fallback->harga_tarif : (int) ($ruangan->harga_ruangan ?? 0);
    }

    private function resolveFacilityIcon(string $namaFasilitas): string
    {
        $lower = Str::lower($namaFasilitas);

        return match (true) {
            str_contains($lower, 'wifi') => 'lucide:wifi',
            str_contains($lower, 'kontak') || str_contains($lower, 'listrik') => 'lucide:plug',
            str_contains($lower, 'sofa') || str_contains($lower, 'kursi') || str_contains($lower, 'meja') => 'lucide:armchair',
            str_contains($lower, 'tv') || str_contains($lower, 'display') || str_contains($lower, 'proyektor') => 'lucide:tv',
            str_contains($lower, 'ac') || str_contains($lower, 'air conditioning') => 'lucide:wind',
            str_contains($lower, 'whiteboard') || str_contains($lower, 'papan') => 'lucide:presentation',
            str_contains($lower, 'kedap') || str_contains($lower, 'tertutup') => 'lucide:lock',
            str_contains($lower, 'lampu') => 'lucide:lamp-desk',
            str_contains($lower, 'cafe') || str_contains($lower, 'kopi') || str_contains($lower, 'air') => 'lucide:coffee',
            default => 'lucide:check-circle-2',
        };
    }

    private function resolveImageUrl(?string $path, string $fallback): string
    {
        $target = filled($path) ? $path : $fallback;

        if (Str::startsWith($target, ['http://', 'https://', '/'])) {
            return $target;
        }

        return asset($target);
    }
}
