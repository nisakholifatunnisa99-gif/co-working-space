<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\PermintaanPersetujuan;
use App\Models\Ruangan;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $tz = AvailabilityService::OPERATIONAL_TZ;

        $allowedStatuses = ['all', 'menunggu', 'disetujui', 'ditolak'];
        $selectedStatus = (string) $request->query('status', 'all');
        if (! in_array($selectedStatus, $allowedStatuses, true)) {
            $selectedStatus = 'all';
        }
        $search = trim((string) $request->query('search', ''));

        $query = PermintaanPersetujuan::query()
            ->with(['pengaju', 'pemeriksa'])
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_persetujuan');

        if ($selectedStatus !== 'all') {
            $query->where('status_persetujuan', $selectedStatus);
        }

        if ($search !== '') {
            $like = '%'.Str::lower($search).'%';
            $query->where(function ($q) use ($like): void {
                $q->whereRaw('LOWER(alasan_pengajuan) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(jenis_aksi) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(catatan_keputusan, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(CAST(data_usulan AS TEXT)) LIKE ?', [$like]);
            });
        }

        $paginated = $query->paginate(10)->withQueryString();

        // Batch-load target thumbnails (termasuk yang sudah soft-deleted agar riwayat tetap utuh)
        $ruanganIds = [];
        $menuIds = [];
        $paketIds = [];

        foreach ($paginated->items() as $row) {
            if (! $row->id_target) {
                continue;
            }
            if ($row->tabel_target === 'ruangan') {
                $ruanganIds[] = (int) $row->id_target;
            } elseif ($row->tabel_target === 'menu') {
                $menuIds[] = (int) $row->id_target;
            } elseif ($row->tabel_target === 'paket_menu') {
                $paketIds[] = (int) $row->id_target;
            }
        }

        $ruanganMap = ! empty($ruanganIds)
            ? Ruangan::withTrashed()->whereIn('id_ruangan', $ruanganIds)->get()->keyBy('id_ruangan')
            : collect();
        $menuMap = ! empty($menuIds)
            ? Menu::withTrashed()->whereIn('id_menu', $menuIds)->get()->keyBy('id_menu')
            : collect();
        $paketMap = ! empty($paketIds)
            ? PaketMenu::withTrashed()->whereIn('id_paket_menu', $paketIds)->get()->keyBy('id_paket_menu')
            : collect();

        $submissions = $paginated->through(function (PermintaanPersetujuan $row) use ($tz, $ruanganMap, $menuMap, $paketMap): object {
            $usulan = is_array($row->data_usulan) ? $row->data_usulan : [];

            $typeLabel = match ($row->jenis_aksi) {
                'ruangan_baru' => 'Ruangan Baru',
                'menu_baru' => 'Menu Baru',
                'paket_menu_baru' => 'Paket Baru',
                'ubah_tarif' => 'Ubah Tarif Ruangan',
                'ubah_harga_menu' => 'Ubah Harga Menu',
                'ubah_harga_paket' => 'Ubah Harga Paket',
                'akun_baru' => 'Akun Baru',
                'ubah_peran' => 'Ubah Peran',
                'ubah_pengaturan' => 'Ubah Pengaturan',
                'ubah_aturan_poin' => 'Ubah Aturan Poin',
                'penyesuaian_poin' => 'Penyesuaian Poin',
                'refund' => 'Refund',
                default => ucfirst(str_replace('_', ' ', (string) $row->jenis_aksi)),
            };

            $targetPhoto = null;
            $fallbackPhoto = 'images/private.jpg';
            $itemName = $usulan['nama_ruangan']
                ?? $usulan['nama_menu']
                ?? $usulan['nama_paket']
                ?? $usulan['nama']
                ?? null;

            if ($row->tabel_target === 'ruangan') {
                $r = $row->id_target ? $ruanganMap->get((int) $row->id_target) : null;
                $targetPhoto = $r?->foto_ruangan;
                $fallbackPhoto = ($r?->jenis_ruangan ?? ($usulan['jenis_ruangan'] ?? 'private')) === 'private'
                    ? 'images/private.jpg'
                    : 'images/share.jpg';
                $itemName = $itemName ?? $r?->nama_ruangan;
                $jenisTag = $r?->jenis_ruangan ?? ($usulan['jenis_ruangan'] ?? null);
                if ($itemName && $jenisTag) {
                    $itemName .= ' ('.ucfirst((string) $jenisTag).')';
                }
            } elseif ($row->tabel_target === 'menu') {
                $m = $row->id_target ? $menuMap->get((int) $row->id_target) : null;
                $targetPhoto = $m?->foto_menu;
                $fallbackPhoto = 'images/latte.jpg';
                $itemName = $itemName ?? $m?->nama_menu;
            } elseif ($row->tabel_target === 'paket_menu') {
                $p = $row->id_target ? $paketMap->get((int) $row->id_target) : null;
                $targetPhoto = $p?->foto_paket;
                $fallbackPhoto = 'images/sandwich.jpg';
                $itemName = $itemName ?? $p?->nama_paket;
            }

            $statusLabel = match ($row->status_persetujuan) {
                'disetujui' => 'Disetujui',
                'ditolak' => 'Ditolak',
                default => 'Menunggu',
            };

            $dateFormatted = $row->tanggal_dibuat
                ? $row->tanggal_dibuat->copy()->timezone($tz)->locale('id')->translatedFormat('j M Y, H:i').' WIB'
                : '-';

            return (object) [
                'id' => 'CHG-'.str_pad((string) $row->id_persetujuan, 3, '0', STR_PAD_LEFT),
                'date' => $dateFormatted,
                'type' => $typeLabel,
                'item' => $itemName ?: ($row->alasan_pengajuan ?: $typeLabel),
                'reason' => $row->alasan_pengajuan,
                'requester' => $row->pengaju?->nama ?? 'Admin',
                'reviewer' => $row->pemeriksa?->nama,
                'status' => $statusLabel,
                'status_raw' => $row->status_persetujuan,
                'note' => filled($row->catatan_keputusan) ? $row->catatan_keputusan : '-',
                'image' => $this->resolveImageUrl($targetPhoto, $fallbackPhoto),
            ];
        });

        $counts = [
            'all' => PermintaanPersetujuan::query()->count(),
            'menunggu' => PermintaanPersetujuan::query()->where('status_persetujuan', 'menunggu')->count(),
            'disetujui' => PermintaanPersetujuan::query()->where('status_persetujuan', 'disetujui')->count(),
            'ditolak' => PermintaanPersetujuan::query()->where('status_persetujuan', 'ditolak')->count(),
        ];

        return view('admin.submissions', [
            'submissions' => $submissions,
            'counts' => $counts,
            'filters' => [
                'status' => $selectedStatus,
                'search' => $search,
            ],
        ]);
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
