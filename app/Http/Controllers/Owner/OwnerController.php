<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\KategoriMenu;
use App\Models\LogAudit;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;
use App\Models\Refund;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function dashboard(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $rooms = Ruangan::query()->get(['id_ruangan', 'jenis_ruangan', 'status_aktif']);
        $totalRooms = $rooms->count();
        $privateCount = $rooms->filter(fn (Ruangan $r) => Str::lower((string) $r->jenis_ruangan) === 'private')->count();
        $sharedCount = $totalRooms - $privateCount;

        $paidPayments = Pembayaran::query()
            ->whereIn('status_pembayaran', ['lunas', 'refund_sebagian'])
            ->get(['jumlah_dibayar', 'waktu_bayar', 'tanggal_dibuat']);

        $totalRevenue = (int) $paidPayments->sum('jumlah_dibayar');
        $totalTransactions = (int) Transaksi::query()->count();

        $allRefunds = Refund::query()->get(['status_refund', 'total_dana_refund']);
        $completedRefunds = $allRefunds->whereIn('status_refund', ['disetujui', 'berhasil']);
        $totalRefund = (int) $allRefunds->whereNotIn('status_refund', ['ditolak', 'gagal'])->sum('total_dana_refund');
        $refundCount = $completedRefunds->count();

        $pendingApprovals = $this->pendingApprovalsCount();

        // 6 bulan terakhir
        $startMonth = $now->copy()->startOfMonth()->subMonths(5);
        $buckets = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $startMonth->copy()->addMonths($i)->locale('id');
            $buckets[$m->format('Y-m')] = [
                'month'     => $m->translatedFormat('M'),
                'amount'    => 0,
                'index'     => $i,
                'is_latest' => $i === 5,
            ];
        }

        foreach ($paidPayments as $pay) {
            $paidAt = ($pay->waktu_bayar ?? $pay->tanggal_dibuat)?->copy()->timezone($tz);
            if (! $paidAt) {
                continue;
            }
            $key = $paidAt->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['amount'] += (int) $pay->jumlah_dibayar;
            }
        }

        $monthlyRevenue = [];
        foreach ($buckets as $bucket) {
            $amount = (int) $bucket['amount'];
            $tone = match (true) {
                $bucket['is_latest'] => 'lime',
                $bucket['index'] >= 3 => 'dark',
                default => 'light',
            };

            $monthlyRevenue[] = [
                'month'  => $bucket['month'],
                'label'  => $this->formatShortRupiah($amount),
                'amount' => $amount,
                'tone'   => $tone,
            ];
        }

        $prevMonthAmount = $monthlyRevenue[4]['amount'] ?? 0;
        $currMonthAmount = $monthlyRevenue[5]['amount'] ?? 0;
        if ($prevMonthAmount > 0) {
            $pct = round((($currMonthAmount - $prevMonthAmount) / $prevMonthAmount) * 100, 1);
            $revenueGrowth = ($pct >= 0 ? '+' : '') . number_format($pct, 1, ',', '.') . '%';
        } elseif ($currMonthAmount > 0) {
            $revenueGrowth = 'Aktif Bulan Ini';
        } else {
            $revenueGrowth = '0%';
        }

        $rangeShort = $startMonth->copy()->locale('id')->translatedFormat('M') . ' – ' . $now->translatedFormat('M Y');
        $rangeLong = $startMonth->copy()->locale('id')->translatedFormat('F') . ' – ' . $now->translatedFormat('F Y');

        return view('owner.dashboard', [
            'owner' => (object) [
                'name'       => auth()->user()?->nama ?? 'Owner',
                'role_label' => 'Pemilik · Bogor',
            ],
            'periodText'            => 'Periode ' . $now->translatedFormat('F Y') . ' · Pangrango Space Coworking & Coffee House',
            'pendingApprovalsBadge' => $pendingApprovals,
            'summary'               => [
                'total_rooms'        => $totalRooms,
                'room_breakdown'     => "{$privateCount} Private · {$sharedCount} Shared",
                'total_revenue'      => $totalRevenue,
                'revenue_growth'     => $revenueGrowth,
                'total_transactions' => $totalTransactions,
                'total_refund'       => $totalRefund,
                'refund_count'       => $refundCount,
                'pending_approvals'  => $pendingApprovals,
            ],
            'monthlyRevenue'        => $monthlyRevenue,
            'chartRangeShort'       => $rangeShort,
            'chartRangeLong'        => $rangeLong,
        ]);
    }

    public function approvals(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        $rows = PermintaanPersetujuan::query()
            ->with(['pengaju', 'pemeriksa'])
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_persetujuan')
            ->get();

        $pendingApprovals = $rows->where('status_persetujuan', 'menunggu')->count();

        $kategoriMap = KategoriMenu::withTrashed()->pluck('nama_kategori', 'id_kategori');
        $ruanganIds = $rows->where('tabel_target', 'ruangan')->pluck('id_target')->filter()->unique()->values()->all();
        $menuIds = $rows->where('tabel_target', 'menu')->pluck('id_target')->filter()->unique()->values()->all();
        $paketIds = $rows->where('tabel_target', 'paket_menu')->pluck('id_target')->filter()->unique()->values()->all();

        $ruanganMap = ! empty($ruanganIds) ? Ruangan::withTrashed()->whereIn('id_ruangan', $ruanganIds)->get()->keyBy('id_ruangan') : collect();
        $menuMap = ! empty($menuIds) ? Menu::withTrashed()->whereIn('id_menu', $menuIds)->get()->keyBy('id_menu') : collect();
        $paketMap = ! empty($paketIds) ? PaketMenu::withTrashed()->whereIn('id_paket_menu', $paketIds)->get()->keyBy('id_paket_menu') : collect();

        $approvals = $rows->map(function (PermintaanPersetujuan $row) use ($tz, $kategoriMap, $ruanganMap, $menuMap, $paketMap): array {
            $usulan = is_array($row->data_usulan) ? $row->data_usulan : [];

            $dataType = match ((string) $row->tabel_target) {
                'ruangan'    => 'Ruangan',
                'menu'       => 'Menu',
                'paket_menu' => 'Paket',
                'fasilitas'  => 'Fasilitas',
                default      => ucfirst(str_replace('_', ' ', (string) $row->tabel_target)),
            };

            $isCreate = str_ends_with((string) $row->jenis_aksi, '_baru') || $row->id_target === null;
            $action = $isCreate ? 'CREATE' : 'UPDATE';

            $existingModel = match ((string) $row->tabel_target) {
                'ruangan'    => $row->id_target ? $ruanganMap->get((int) $row->id_target) : null,
                'menu'       => $row->id_target ? $menuMap->get((int) $row->id_target) : null,
                'paket_menu' => $row->id_target ? $paketMap->get((int) $row->id_target) : null,
                default      => null,
            };

            $itemName = $usulan['nama_ruangan']
                ?? $usulan['nama_menu']
                ?? $usulan['nama_paket']
                ?? $usulan['nama_fasilitas']
                ?? $usulan['nama']
                ?? ($existingModel?->nama_ruangan ?? $existingModel?->nama_menu ?? $existingModel?->nama_paket ?? null);

            $title = match ((string) $row->jenis_aksi) {
                'ruangan_baru'     => 'Penambahan ruangan baru ' . ($itemName ?? ''),
                'menu_baru'        => 'Penambahan menu baru ' . ($itemName ?? ''),
                'paket_menu_baru'  => 'Penambahan paket menu baru ' . ($itemName ?? ''),
                'ubah_tarif'       => 'Perubahan tarif ruangan ' . ($itemName ?? ''),
                'ubah_harga_menu'  => 'Perubahan harga menu ' . ($itemName ?? ''),
                'ubah_harga_paket' => 'Perubahan harga paket ' . ($itemName ?? ''),
                default            => trim((string) ($row->alasan_pengajuan ?: ucfirst(str_replace('_', ' ', (string) $row->jenis_aksi)) . ($itemName ? ' — ' . $itemName : ''))),
            };

            $statusLabel = match ((string) $row->status_persetujuan) {
                'disetujui' => 'Disetujui',
                'ditolak'   => 'Ditolak',
                default     => 'Pending',
            };

            $created = $row->tanggal_dibuat?->copy()->timezone($tz)->locale('id');

            $diffs = [];
            $existingArr = $existingModel ? $existingModel->toArray() : [];
            $skipKeys = ['password', 'kata_sandi', 'foto_menu', 'foto_paket', 'foto_ruangan'];

            foreach ($usulan as $field => $newVal) {
                if (in_array((string) $field, $skipKeys, true)) {
                    continue;
                }

                $newFormatted = $this->formatFieldValue((string) $field, $newVal, $kategoriMap);
                if ($isCreate) {
                    $oldFormatted = '-';
                    $changed = true;
                } else {
                    $oldRaw = $existingArr[$field] ?? null;
                    $oldFormatted = $oldRaw !== null ? $this->formatFieldValue((string) $field, $oldRaw, $kategoriMap) : '-';
                    $changed = $oldFormatted !== $newFormatted;
                }

                $diffs[] = [
                    'field'   => (string) $field,
                    'old'     => $oldFormatted,
                    'new'     => $newFormatted,
                    'changed' => $changed,
                ];
            }

            if (empty($diffs)) {
                $diffs[] = [
                    'field'   => 'keterangan',
                    'old'     => '-',
                    'new'     => (string) ($row->alasan_pengajuan ?: $title),
                    'changed' => true,
                ];
            }

            $requesterName = $row->pengaju?->nama ?? 'Admin';
            $requesterRole = $row->pengaju ? $this->roleLabel((string) $row->pengaju->peran) : 'Admin';

            return [
                'code'        => 'APR-' . str_pad((string) $row->id_persetujuan, 3, '0', STR_PAD_LEFT),
                'data_type'   => $dataType,
                'action'      => $action,
                'requester'   => "{$requesterName} ({$requesterRole})",
                'timestamp'   => $created ? $created->translatedFormat('d M Y, H.i') : '-',
                'date'        => $created ? $created->format('Y-m-d') : '',
                'title'       => trim($title),
                'reason'      => (string) ($row->alasan_pengajuan ?: '-'),
                'status'      => $statusLabel,
                'reject_note' => (string) ($row->catatan_keputusan ?? ''),
                'diffs'       => $diffs,
            ];
        })->values()->all();

        return view('owner.approvals', [
            'approvals'             => $approvals,
            'pendingApprovalsBadge' => $pendingApprovals,
        ]);
    }

    public function audit(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $todayYmd = Carbon::now($tz)->format('Y-m-d');

        $auditModels = LogAudit::query()
            ->with('pelaku')
            ->orderByDesc('waktu_kejadian')
            ->orderByDesc('id_log_audit')
            ->limit(250)
            ->get();

        $totalActivities = (int) LogAudit::query()->count();
        $todayActivities = (int) LogAudit::query()
            ->whereBetween('waktu_kejadian', [
                Carbon::now($tz)->startOfDay(),
                Carbon::now($tz)->endOfDay(),
            ])
            ->count();
        $activeUsers = (int) LogAudit::query()
            ->whereNotNull('id_pelaku')
            ->distinct('id_pelaku')
            ->count('id_pelaku');

        $logs = $auditModels->map(function (LogAudit $log) use ($tz): array {
            $waktu = $log->waktu_kejadian?->copy()->timezone($tz)->locale('id');
            $pelaku = $log->pelaku;
            $role = $pelaku ? $this->roleLabel((string) $pelaku->peran) : 'Sistem';
            $module = $this->formatModuleLabel((string) $log->modul);

            return [
                'id'       => (int) $log->id_log_audit,
                'datetime' => $waktu ? $waktu->translatedFormat('d M Y, H:i') : '-',
                'date'     => $waktu ? $waktu->format('Y-m-d') : '',
                'user'     => (string) ($pelaku?->nama ?? 'Sistem'),
                'role'     => $role,
                'activity' => ucfirst(str_replace('_', ' ', (string) $log->aksi)),
                'module'   => $module,
                'detail'   => $this->buildAuditDetail($log),
                'ip'       => (string) ($log->alamat_ip ?: '-'),
            ];
        })->values()->all();

        $modules = collect($logs)
            ->pluck('module')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return view('owner.audit', [
            'pendingApprovalsBadge' => $this->pendingApprovalsCount(),
            'stats'                 => [
                'total_activities' => $totalActivities,
                'today_activities' => $todayActivities,
                'active_users'     => $activeUsers,
            ],
            'modules'               => $modules,
            'logs'                  => $logs,
            'todayYmd'              => $todayYmd,
        ]);
    }

    public function operational(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        $rooms = Ruangan::query()
            ->orderBy('id_ruangan')
            ->get(['id_ruangan', 'nama_ruangan', 'jenis_ruangan', 'kapasitas']);

        $roomNames = $rooms->map(function (Ruangan $r): array {
            $suffix = Str::lower((string) $r->jenis_ruangan) === 'shared'
                ? " ({$r->kapasitas} Kursi)"
                : '';

            return [
                'id'   => (int) $r->id_ruangan,
                'name' => (string) $r->nama_ruangan . $suffix,
            ];
        })->values()->all();

        $roomLookup = collect($roomNames)->pluck('name', 'id');

        $roomTransactions = Transaksi::query()
            ->with('checkInOut')
            ->where(function ($q): void {
                $q->where('subtotal_ruangan', '>', 0)
                    ->orWhereHas('checkInOut');
            })
            ->get(['id_transaksi', 'id_ruangan', 'status_transaksi', 'waktu_mulai', 'tanggal_dibuat']);

        $events = $roomTransactions->map(function (Transaksi $trx) use ($tz, $roomLookup): array {
            $dt = ($trx->waktu_mulai ?? $trx->tanggal_dibuat)?->copy()->timezone($tz);
            $cio = $trx->checkInOut;

            $isCheckin = ($cio && $cio->waktu_check_in !== null)
                || in_array((string) $trx->status_transaksi, ['checkin', 'selesai'], true);
            $isCheckout = ($cio && $cio->waktu_check_out !== null)
                || (string) $trx->status_transaksi === 'selesai';
            $isNoShow = (string) $trx->status_transaksi === 'no_show';

            return [
                'room_id'     => (int) $trx->id_ruangan,
                'room'        => (string) ($roomLookup->get((int) $trx->id_ruangan) ?? 'Ruangan #' . $trx->id_ruangan),
                'date'        => $dt ? $dt->format('Y-m-d') : '',
                'is_checkin'  => $isCheckin,
                'is_checkout' => $isCheckout,
                'is_no_show'  => $isNoShow,
            ];
        })->values()->all();

        return view('owner.operational', [
            'pendingApprovalsBadge' => $this->pendingApprovalsCount(),
            'rooms'                 => $roomNames,
            'events'                => $events,
        ]);
    }

    public function financial(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        $paidTransaksis = Transaksi::query()
            ->with(['pelanggan', 'ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran'])
            ->where(function ($q): void {
                $q->whereHas('pembayaran', fn ($pq) => $pq->whereIn('status_pembayaran', ['lunas', 'refund_sebagian']))
                    ->orWhereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai']);
            })
            ->latest('tanggal_dibuat')
            ->get();

        $transactions = $paidTransaksis->map(function (Transaksi $trx) use ($tz): array {
            $paidPayment = $trx->pembayaran
                ->whereIn('status_pembayaran', ['lunas', 'refund_sebagian'])
                ->sortByDesc('id_pembayaran')
                ->first()
                ?? $trx->pembayaran->sortByDesc('id_pembayaran')->first();

            $paidAt = ($paidPayment?->waktu_bayar ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
            $amount = $paidPayment && in_array($paidPayment->status_pembayaran, ['lunas', 'refund_sebagian'], true)
                ? (int) $paidPayment->jumlah_dibayar
                : (int) $trx->total_bayar;

            return [
                'code'    => (string) $trx->kode_transaksi,
                'room'    => $this->formatTransactionItem($trx),
                'method'  => $this->formatPaymentMethod($paidPayment, $trx),
                'paid_at' => $paidAt ? $paidAt->translatedFormat('j M Y') . ' · ' . $paidAt->format('H:i') : '-',
                'date'    => $paidAt ? $paidAt->format('Y-m-d') : '',
                'amount'  => $amount,
            ];
        })->values()->all();

        $refundModels = Refund::query()
            ->with(['transaksi.ruangan', 'transaksi.detailMenu', 'transaksi.pelanggan', 'pengaju'])
            ->orderByDesc('waktu_diajukan')
            ->orderByDesc('id_refund')
            ->get();

        $refunds = $refundModels->map(function (Refund $refund) use ($tz): array {
            $trx = $refund->transaksi;
            $dt = ($refund->waktu_diajukan ?? $refund->tanggal_dibuat)?->copy()->timezone($tz);

            $statusLabel = match ((string) $refund->status_refund) {
                'diajukan'  => 'Menunggu',
                'disetujui' => 'Disetujui',
                'diproses'  => 'Diproses',
                'berhasil'  => 'Berhasil',
                'ditolak'   => 'Ditolak',
                'gagal'     => 'Gagal',
                default     => ucfirst((string) $refund->status_refund),
            };

            return [
                'id'       => (string) $refund->kode_refund,
                'code'     => (string) ($trx?->kode_transaksi ?: $refund->kode_refund),
                'room'     => $this->formatTransactionItem($trx),
                'customer' => (string) ($trx?->nama_tamu ?: ($refund->pengaju?->nama ?: ($trx?->pelanggan?->nama ?? 'Pelanggan'))),
                'date'     => $dt ? $dt->format('Y-m-d') : '',
                'amount'   => (int) $refund->total_dana_refund,
                'status'   => $statusLabel,
            ];
        })->values()->all();

        return view('owner.financial', [
            'pendingApprovalsBadge' => $this->pendingApprovalsCount(),
            'transactions'          => $transactions,
            'refunds'               => $refunds,
        ]);
    }

    private function pendingApprovalsCount(): int
    {
        return (int) PermintaanPersetujuan::query()
            ->where('jenis_aksi', '!=', 'refund')
            ->where('status_persetujuan', 'menunggu')
            ->count();
    }

    private function roleLabel(string $peran): string
    {
        return match ($peran) {
            Pengguna::PERAN_OWNER      => 'Owner',
            Pengguna::PERAN_SUPERADMIN => 'Super Admin',
            Pengguna::PERAN_ADMIN      => 'Admin',
            Pengguna::PERAN_FINANCE    => 'Finance',
            Pengguna::PERAN_KASIR      => 'Kasir',
            Pengguna::PERAN_PELANGGAN  => 'Customer',
            default                    => ucfirst($peran),
        };
    }

    private function formatModuleLabel(string $modul): string
    {
        $clean = trim($modul);
        if ($clean === '') {
            return 'Sistem';
        }

        return ucwords(str_replace(['_', '-'], ' ', $clean));
    }

    private function buildAuditDetail(LogAudit $log): string
    {
        $target = trim(($log->tabel_target ? $log->tabel_target : '') . ($log->id_target ? " #{$log->id_target}" : ''));
        $parts = [];

        if ($target !== '') {
            $parts[] = "Target: {$target}";
        }

        if (is_array($log->nilai_baru) && ! empty($log->nilai_baru)) {
            $summary = collect($log->nilai_baru)
                ->take(4)
                ->map(fn ($v, $k) => $k . ': ' . (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)))
                ->implode(', ');
            $parts[] = 'Perubahan: ' . $summary;
        } elseif (is_array($log->nilai_lama) && ! empty($log->nilai_lama)) {
            $summary = collect($log->nilai_lama)
                ->take(4)
                ->map(fn ($v, $k) => $k . ': ' . (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)))
                ->implode(', ');
            $parts[] = 'Data sebelumnya: ' . $summary;
        }

        if (empty($parts)) {
            return ucfirst(str_replace('_', ' ', (string) $log->aksi)) . ' pada modul ' . $this->formatModuleLabel((string) $log->modul) . '.';
        }

        return implode(' · ', $parts);
    }

    private function formatFieldValue(string $field, mixed $value, $kategoriMap): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        if ($field === 'id_kategori' && is_numeric($value)) {
            return (string) ($kategoriMap->get((int) $value) ?? $value);
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if (is_numeric($value) && Str::contains($field, ['harga', 'tarif', 'nominal'])) {
            return 'Rp' . number_format((int) $value, 0, ',', '.');
        }

        return (string) $value;
    }

    private function formatTransactionItem(?Transaksi $trx): string
    {
        if (! $trx) {
            return '-';
        }

        $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
        $isMenuOnly = ($snapshot['tipe_pesanan'] ?? null) === 'menu'
            || ((int) $trx->subtotal_ruangan === 0 && (int) $trx->subtotal_menu > 0);

        $seatCodes = $trx->detailKursi
            ->map(fn ($dk) => $dk->kursi?->kode_kursi)
            ->filter()
            ->values()
            ->all();

        if (empty($seatCodes) && ! empty($snapshot['kode_kursi'])) {
            $seatCodes = (array) $snapshot['kode_kursi'];
        }

        $seatSuffix = ! empty($seatCodes) ? ' (Kursi ' . implode(', ', $seatCodes) . ')' : '';
        $roomName = $trx->ruangan?->nama_ruangan ?? ($isMenuOnly ? 'Area Cafe' : 'Ruangan Coworking');

        if ($isMenuOnly) {
            $menuSummary = $trx->detailMenu
                ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan)
                ->implode(', ');

            return $menuSummary !== ''
                ? "Pesanan Menu — {$roomName}{$seatSuffix} ({$menuSummary})"
                : "Pesanan Menu — {$roomName}{$seatSuffix}";
        }

        return "{$roomName}{$seatSuffix}";
    }

    private function formatPaymentMethod(?Pembayaran $pay, ?Transaksi $trx): string
    {
        if (! $pay) {
            return 'Belum Dibayar';
        }

        $rawMethod = (string) ($pay->metode_pembayaran ?? '');
        $methodLabel = match ($rawMethod) {
            'kartu_bank' => 'Kartu Bank',
            'e_wallet'   => 'E-Wallet',
            'qris'       => 'QRIS',
            'tunai'      => 'Tunai',
            ''           => ucfirst((string) $pay->penyedia_pembayaran),
            default      => strtoupper(str_replace('_', ' ', $rawMethod)),
        };

        $snapshot = is_array($trx?->snapshot_harga) ? $trx->snapshot_harga : [];
        $channel = $snapshot['channel_pembayaran'] ?? null;

        return $channel ? "{$methodLabel} ({$channel})" : $methodLabel;
    }

    private function formatShortRupiah(int $amount): string
    {
        if ($amount <= 0) {
            return 'Rp0';
        }
        if ($amount >= 1_000_000) {
            return 'Rp' . number_format($amount / 1_000_000, 1, ',', '.') . ' jt';
        }
        if ($amount >= 1_000) {
            return 'Rp' . number_format($amount / 1_000, 0, ',', '.') . ' rb';
        }

        return 'Rp' . number_format($amount, 0, ',', '.');
    }
}
