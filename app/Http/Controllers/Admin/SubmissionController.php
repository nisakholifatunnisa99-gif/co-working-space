<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriMenu;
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
        $selectedStatus = Str::lower((string) $request->query('status', 'all'));
        if ($selectedStatus === 'pending') {
            $selectedStatus = 'menunggu';
        }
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

        $rows = $query->get();

        $kategoriMap = KategoriMenu::withTrashed()->pluck('nama_kategori', 'id_kategori');
        $ruanganIds = $rows->where('tabel_target', 'ruangan')->pluck('id_target')->filter()->unique()->values()->all();
        $menuIds = $rows->where('tabel_target', 'menu')->pluck('id_target')->filter()->unique()->values()->all();
        $paketIds = $rows->where('tabel_target', 'paket_menu')->pluck('id_target')->filter()->unique()->values()->all();

        $ruanganMap = ! empty($ruanganIds) ? Ruangan::withTrashed()->whereIn('id_ruangan', $ruanganIds)->get()->keyBy('id_ruangan') : collect();
        $menuMap = ! empty($menuIds) ? Menu::withTrashed()->whereIn('id_menu', $menuIds)->get()->keyBy('id_menu') : collect();
        $paketMap = ! empty($paketIds) ? PaketMenu::withTrashed()->whereIn('id_paket_menu', $paketIds)->get()->keyBy('id_paket_menu') : collect();

        $submissions = $rows->map(function (PermintaanPersetujuan $row) use ($tz, $kategoriMap, $ruanganMap, $menuMap, $paketMap): array {
            $usulan = is_array($row->data_usulan) ? $row->data_usulan : [];

            $dataType = match ($row->tabel_target) {
                'ruangan' => 'Ruangan',
                'menu' => 'Menu',
                'paket_menu' => 'Paket',
                'fasilitas' => 'Fasilitas',
                default => ucfirst(str_replace('_', ' ', (string) $row->tabel_target)),
            };

            $isCreate = str_ends_with((string) $row->jenis_aksi, '_baru');
            $isDelete = str_starts_with((string) $row->jenis_aksi, 'hapus_');
            $action = $isCreate ? 'CREATE' : ($isDelete ? 'DELETE' : 'UPDATE');

            $itemName = $usulan['nama_ruangan']
                ?? $usulan['nama_menu']
                ?? $usulan['nama_paket']
                ?? $usulan['nama']
                ?? null;

            if ($itemName === null && $row->id_target) {
                if ($row->tabel_target === 'ruangan') {
                    $itemName = $ruanganMap->get((int) $row->id_target)?->nama_ruangan;
                } elseif ($row->tabel_target === 'menu') {
                    $itemName = $menuMap->get((int) $row->id_target)?->nama_menu;
                } elseif ($row->tabel_target === 'paket_menu') {
                    $itemName = $paketMap->get((int) $row->id_target)?->nama_paket;
                }
            }

            $title = match ($row->jenis_aksi) {
                'ruangan_baru' => 'Penambahan ruangan baru '.($itemName ?? ''),
                'ubah_ruangan' => 'Perubahan data ruangan '.($itemName ?? ''),
                'hapus_ruangan' => 'Penghapusan ruangan '.($itemName ?? ''),
                'menu_baru' => 'Penambahan menu baru '.($itemName ?? ''),
                'ubah_menu' => 'Perubahan data menu '.($itemName ?? ''),
                'hapus_menu' => 'Penghapusan menu '.($itemName ?? ''),
                'paket_menu_baru' => 'Penambahan paket menu baru '.($itemName ?? ''),
                'ubah_paket_menu' => 'Perubahan data paket menu '.($itemName ?? ''),
                'hapus_paket_menu' => 'Penghapusan paket menu '.($itemName ?? ''),
                'ubah_tarif' => 'Perubahan tarif ruangan '.($itemName ?? ''),
                'ubah_harga_menu' => 'Perubahan harga menu '.($itemName ?? ''),
                'ubah_harga_paket' => 'Perubahan harga paket '.($itemName ?? ''),
                default => $row->alasan_pengajuan ?: ucfirst(str_replace('_', ' ', (string) $row->jenis_aksi)),
            };

            $statusLabel = match ($row->status_persetujuan) {
                'disetujui' => 'Disetujui',
                'ditolak' => 'Ditolak',
                default => 'Pending',
            };

            $diffs = $this->buildDiffs($usulan, $isCreate, $kategoriMap);

            $createdWib = $row->tanggal_dibuat?->copy()->timezone($tz)->locale('id');
            $requesterName = $row->pengaju?->nama ?? 'Admin';
            $requesterRole = $row->pengaju ? $row->pengaju->roleLabel() : 'Admin';

            return [
                'code' => 'CHG-'.str_pad((string) $row->id_persetujuan, 3, '0', STR_PAD_LEFT),
                'data_type' => $dataType,
                'action' => $action,
                'requester' => "{$requesterName} ({$requesterRole})",
                'timestamp' => $createdWib ? $createdWib->translatedFormat('d M Y, H:i').' WIB' : '-',
                'date' => $createdWib ? $createdWib->format('Y-m-d') : '',
                'title' => trim($title),
                'reason' => (string) ($row->alasan_pengajuan ?: '-'),
                'status' => $statusLabel,
                'owner_note' => (string) ($row->catatan_keputusan ?? ''),
                'diffs' => $diffs,
            ];
        })->values()->all();

        return view('admin.submissions', [
            'submissions' => $submissions,
        ]);
    }

    /**
     * @param  array<string, mixed>  $usulan
     * @param  \Illuminate\Support\Collection<int, string>  $kategoriMap
     * @return array<int, array{field:string, old:string, new:string, changed:bool}>
     */
    private function buildDiffs(array $usulan, bool $isCreate, $kategoriMap): array
    {
        $labels = [
            'nama_ruangan' => 'nama ruangan',
            'nama_menu' => 'nama menu',
            'nama_paket' => 'nama paket',
            'jenis_ruangan' => 'jenis ruangan',
            'kapasitas' => 'kapasitas',
            'jumlah_kursi' => 'jumlah kursi',
            'harga_ruangan' => 'harga per jam',
            'harga_sesi_4_jam' => 'tarif sesi 4 jam',
            'harga_seharian_8_jam' => 'tarif seharian 8 jam',
            'harga' => 'harga normal',
            'harga_promo' => 'harga promo',
            'id_kategori' => 'kategori',
            'deskripsi' => 'deskripsi',
        ];

        $priceFields = ['harga_ruangan', 'harga_sesi_4_jam', 'harga_seharian_8_jam', 'harga', 'harga_promo'];
        $diffs = [];

        foreach ($labels as $key => $label) {
            if (! array_key_exists($key, $usulan) || $usulan[$key] === null || $usulan[$key] === '') {
                continue;
            }

            $val = $usulan[$key];
            if ($key === 'id_kategori') {
                $formatted = (string) ($kategoriMap->get((int) $val) ?? "Kategori #{$val}");
            } elseif (in_array($key, $priceFields, true)) {
                $formatted = 'Rp'.number_format((int) $val, 0, ',', '.');
            } elseif (is_array($val)) {
                $formatted = count($val).' item';
            } else {
                $formatted = (string) $val;
            }

            $diffs[] = [
                'field' => $label,
                'old' => $isCreate ? '—' : '-',
                'new' => $formatted,
                'changed' => true,
            ];
        }

        if (isset($usulan['items']) && is_array($usulan['items'])) {
            $diffs[] = [
                'field' => 'isi paket',
                'old' => $isCreate ? '—' : '-',
                'new' => count($usulan['items']).' item menu',
                'changed' => true,
            ];
        }

        if (empty($diffs)) {
            $diffs[] = [
                'field' => 'data usulan',
                'old' => '—',
                'new' => 'Tercatat pada sistem',
                'changed' => true,
            ];
        }

        return $diffs;
    }
}
