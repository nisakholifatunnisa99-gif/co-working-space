<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ruangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SpaceController extends Controller
{
    public function index(): View
    {
        $ruangans = Ruangan::query()
            ->with([
                'tarif' => fn ($q) => $q->whereNull('berlaku_sampai'),
                'fasilitas',
            ])
            ->withCount([
                'kursi as kursi_aktif_count' => fn ($q) => $q->where('status_aktif', true),
            ])
            ->orderBy('id_ruangan')
            ->get();

        $spaces = $ruangans->map(function (Ruangan $ruangan): array {
            $perJam = $ruangan->tarif->firstWhere('nama_paket', 'per_jam') ?? $ruangan->tarif->first();
            $hourlyPrice = $perJam ? (int) $perJam->harga_tarif : 0;

            $isPrivate = Str::lower((string) $ruangan->jenis_ruangan) === 'private';
            $seatCount = $isPrivate
                ? (int) $ruangan->kapasitas
                : max(1, (int) ($ruangan->kursi_aktif_count ?: $ruangan->kapasitas));

            $facilitiesText = $ruangan->fasilitas->pluck('nama_fasilitas')->implode(', ');
            $desc = filled($ruangan->deskripsi)
                ? (string) $ruangan->deskripsi
                : ($facilitiesText !== '' ? $facilitiesText : 'Belum ada deskripsi ruangan.');

            return [
                'id'                 => (int) $ruangan->id_ruangan,
                'name'               => (string) $ruangan->nama_ruangan,
                'category'           => $isPrivate ? 'Private' : 'Shared',
                'seats'              => $seatCount,
                'price'              => $hourlyPrice,
                'desc'               => $desc,
                'image'              => $this->resolveImage($ruangan->foto_ruangan, $isPrivate ? 'images/private.jpg' : 'images/share.jpg'),
                'status_aktif'       => (bool) $ruangan->status_aktif,
                'status_persetujuan' => (string) $ruangan->status_persetujuan,
                'deactivate_url'     => route('admin.spaces.deactivate', $ruangan->id_ruangan),
                'activate_url'       => route('admin.spaces.activate', $ruangan->id_ruangan),
            ];
        })->values()->all();

        return view('admin.spaces', [
            'spaces' => $spaces,
        ]);
    }

    public function deactivate(Request $request, Ruangan $ruangan): JsonResponse|RedirectResponse
    {
        if (! $ruangan->status_aktif) {
            $message = "Ruangan {$ruangan->nama_ruangan} sudah dalam status nonaktif.";

            if ($request->expectsJson()) {
                return response()->json([
                    'ok'           => true,
                    'id'           => (int) $ruangan->id_ruangan,
                    'status_aktif' => false,
                    'message'      => $message,
                ]);
            }

            return redirect()->route('admin.spaces')->with('success', $message);
        }

        $ruangan->update([
            'status_aktif' => false,
        ]);

        $message = "Ruangan {$ruangan->nama_ruangan} berhasil dinonaktifkan.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok'           => true,
                'id'           => (int) $ruangan->id_ruangan,
                'status_aktif' => false,
                'message'      => $message,
            ]);
        }

        return redirect()->route('admin.spaces')->with('success', $message);
    }

    public function activate(Request $request, Ruangan $ruangan): JsonResponse|RedirectResponse
    {
        if ($ruangan->status_persetujuan !== 'disetujui') {
            $message = "Ruangan {$ruangan->nama_ruangan} belum disetujui Owner sehingga belum dapat diaktifkan.";

            if ($request->expectsJson()) {
                return response()->json([
                    'ok'      => false,
                    'message' => $message,
                ], 422);
            }

            return redirect()->route('admin.spaces')->with('error', $message);
        }

        $ruangan->update([
            'status_aktif' => true,
        ]);

        $message = "Ruangan {$ruangan->nama_ruangan} berhasil diaktifkan kembali.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok'           => true,
                'id'           => (int) $ruangan->id_ruangan,
                'status_aktif' => true,
                'message'      => $message,
            ]);
        }

        return redirect()->route('admin.spaces')->with('success', $message);
    }

    private function resolveImage(?string $path, string $fallback): string
    {
        if (blank($path)) {
            return asset($fallback);
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        if (Str::startsWith($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
