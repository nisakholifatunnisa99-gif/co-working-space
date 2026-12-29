<?php

namespace App\Http\Controllers;

use App\Models\MutasiPoin;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\TahanPoin;
use App\Services\AuditLogService;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MemberPointController extends Controller
{
    public function __construct(
        private readonly CustomerContext $customerContext,
        private readonly AuditLogService $auditLogService,
        private readonly RolePermissionService $rolePermissions,
    ) {}

    public function index(Request $request): View
    {
        $tz = AvailabilityService::OPERATIONAL_TZ;

        $members = Pengguna::query()
            ->where('peran', Pengguna::PERAN_PELANGGAN)
            ->whereRaw('LOWER(email) <> ?', [strtolower(Pengguna::WALKIN_EMAIL)])
            ->with(['poin'])
            ->orderBy('nama')
            ->get();

        $poinIds = $members->pluck('poin.id_poin')->filter()->values();

        $heldByPoin = $poinIds->isNotEmpty()
            ? TahanPoin::query()
                ->whereIn('id_poin', $poinIds)
                ->where('status_tahan', 'ditahan')
                ->where('waktu_kedaluwarsa', '>', now($tz))
                ->selectRaw('id_poin, COALESCE(SUM(jumlah_poin), 0) as total_held')
                ->groupBy('id_poin')
                ->pluck('total_held', 'id_poin')
            : collect();

        $mutationStats = $poinIds->isNotEmpty()
            ? MutasiPoin::query()
                ->whereIn('id_poin', $poinIds)
                ->selectRaw('
                    id_poin,
                    COALESCE(SUM(CASE WHEN perubahan_poin > 0 THEN perubahan_poin ELSE 0 END), 0) as total_earned,
                    COALESCE(SUM(CASE WHEN perubahan_poin < 0 THEN ABS(perubahan_poin) ELSE 0 END), 0) as total_used,
                    COUNT(*) as mutation_count,
                    MAX(waktu_kejadian) as last_activity
                ')
                ->groupBy('id_poin')
                ->get()
                ->keyBy('id_poin')
            : collect();

        $rows = [];
        $totalActivePoints = 0;
        $totalEarnedAll = 0;
        $totalUsedAll = 0;

        foreach ($members as $member) {
            $poin = $member->poin;
            $poinId = $poin?->id_poin;
            $totalPoin = (int) ($poin?->total_poin ?? 0);
            $poinHutang = (int) ($poin?->poin_hutang ?? 0);
            $heldPoin = $poinId !== null ? (int) ($heldByPoin->get($poinId) ?? 0) : 0;
            $availablePoin = max(0, $totalPoin - $heldPoin);

            $stat = $poinId !== null ? $mutationStats->get($poinId) : null;
            $earned = (int) ($stat->total_earned ?? 0);
            $used = (int) ($stat->total_used ?? 0);
            $mutCount = (int) ($stat->mutation_count ?? 0);
            $lastActivity = isset($stat->last_activity) && $stat->last_activity !== null
                ? Carbon::parse($stat->last_activity)->timezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' WIB'
                : '-';

            $totalActivePoints += $totalPoin;
            $totalEarnedAll += $earned;
            $totalUsedAll += $used;

            $rows[] = [
                'id' => (int) $member->id_pengguna,
                'name' => (string) $member->nama,
                'email' => (string) $member->email,
                'phone' => (string) ($member->no_hp ?: '-'),
                'status_aktif' => (bool) $member->status_aktif,
                'total_poin' => $totalPoin,
                'held_poin' => $heldPoin,
                'available_poin' => $availablePoin,
                'poin_hutang' => $poinHutang,
                'total_earned' => $earned,
                'total_used' => $used,
                'mutation_count' => $mutCount,
                'last_activity' => $lastActivity,
                'history_url' => route('member-points.history', $member),
                'adjust_url' => route('member-points.adjust', $member),
            ];
        }

        $aturanPoin = $this->customerContext->activeAturanPoin();
        $userRole = (string) ($request->user()?->peran ?? Pengguna::PERAN_SUPERADMIN);
        $canAdjust = $this->rolePermissions->hasPermission($userRole, 'poin_member', 'U');
        $kasirDate = Carbon::now($tz)->locale('id')->translatedFormat('l, j F Y').' · Jl. Pinus Tinggi No. 27, Bogor';

        return view('member-points.index', [
            'kasirDate' => $kasirDate,
            'members' => $rows,
            'summary' => [
                'total_members' => count($rows),
                'total_active_points' => $totalActivePoints,
                'total_earned' => $totalEarnedAll,
                'total_used' => $totalUsedAll,
            ],
            'pointRule' => [
                'rupiah_per_point' => max(1, (int) $aturanPoin->nilai_rupiah_per_poin),
                'nominal_per_point' => max(1, (int) $aturanPoin->nominal_per_poin),
                'poin_diperoleh' => max(1, (int) $aturanPoin->poin_diperoleh),
            ],
            'canAdjust' => $canAdjust,
        ]);
    }

    public function history(Pengguna $pengguna): JsonResponse
    {
        if ($pengguna->peran !== Pengguna::PERAN_PELANGGAN || $pengguna->isWalkinSystemAccount()) {
            return response()->json([
                'ok' => false,
                'message' => 'Data member pelanggan tidak ditemukan.',
            ], 404);
        }

        $tz = AvailabilityService::OPERATIONAL_TZ;
        $poin = $this->customerContext->currentPoin($pengguna);

        $mutations = MutasiPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->with(['transaksi:id_transaksi,kode_transaksi', 'pelaku:id_pengguna,nama'])
            ->orderByDesc('waktu_kejadian')
            ->orderByDesc('id_mutasi')
            ->limit(100)
            ->get()
            ->map(function (MutasiPoin $m) use ($tz): array {
                $dt = $m->waktu_kejadian?->copy()->timezone($tz)->locale('id');

                return [
                    'id' => (int) $m->id_mutasi,
                    'date_label' => $dt ? $dt->translatedFormat('d M Y, H:i').' WIB' : '-',
                    'type' => (string) $m->jenis_mutasi,
                    'type_label' => match ((string) $m->jenis_mutasi) {
                        'dapat' => 'Perolehan',
                        'tukar' => 'Penukaran',
                        'kembali_poin' => 'Pengembalian',
                        'penarikan_refund' => 'Penarikan Refund',
                        'penyesuaian' => 'Penyesuaian',
                        default => ucfirst((string) $m->jenis_mutasi),
                    },
                    'delta' => (int) $m->perubahan_poin,
                    'description' => (string) $m->keterangan,
                    'code' => (string) ($m->transaksi?->kode_transaksi ?? '-'),
                    'actor' => (string) ($m->pelaku?->nama ?? 'Sistem'),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'member' => [
                'id' => (int) $pengguna->id_pengguna,
                'name' => (string) $pengguna->nama,
                'total_poin' => (int) $poin->total_poin,
            ],
            'mutations' => $mutations,
        ]);
    }

    public function adjust(Request $request, Pengguna $pengguna): JsonResponse|RedirectResponse
    {
        if ($pengguna->peran !== Pengguna::PERAN_PELANGGAN || $pengguna->isWalkinSystemAccount()) {
            $message = 'Penyesuaian poin hanya dapat dilakukan untuk member pelanggan terdaftar.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->with('warning', $message);
        }

        $validated = $request->validate([
            'direction' => ['required', 'in:add,subtract'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000'],
            'reason' => ['required', 'string', 'min:3', 'max:200'],
        ], [
            'direction.required' => 'Pilih jenis penyesuaian poin.',
            'amount.required' => 'Jumlah poin wajib diisi.',
            'amount.min' => 'Jumlah poin minimal 1.',
            'reason.required' => 'Alasan penyesuaian wajib diisi.',
            'reason.min' => 'Alasan penyesuaian minimal 3 karakter.',
        ]);

        $actor = $request->user();
        $amount = (int) $validated['amount'];
        $delta = $validated['direction'] === 'add' ? $amount : -$amount;
        $reason = trim((string) $validated['reason']);
        $now = now(AvailabilityService::OPERATIONAL_TZ);

        try {
            $result = DB::transaction(function () use ($pengguna, $actor, $delta, $reason, $now): array {
                $aturan = $this->customerContext->activeAturanPoin();
                $poinRecord = $this->customerContext->currentPoin($pengguna);

                /** @var Poin $lockedPoin */
                $lockedPoin = Poin::query()
                    ->where('id_poin', $poinRecord->id_poin)
                    ->lockForUpdate()
                    ->firstOrFail();

                $heldPoin = (int) TahanPoin::query()
                    ->where('id_poin', $lockedPoin->id_poin)
                    ->where('status_tahan', 'ditahan')
                    ->where('waktu_kedaluwarsa', '>', $now)
                    ->sum('jumlah_poin');

                $oldTotal = (int) $lockedPoin->total_poin;
                $available = max(0, $oldTotal - $heldPoin);

                if ($delta < 0 && abs($delta) > $available) {
                    throw ValidationException::withMessages([
                        'amount' => "Saldo poin tersedia member hanya {$available} poin ({$heldPoin} sedang ditahan).",
                    ]);
                }

                $newTotal = $oldTotal + $delta;
                $lockedPoin->update(['total_poin' => $newTotal]);

                $mutasi = MutasiPoin::query()->create([
                    'id_poin' => $lockedPoin->id_poin,
                    'id_transaksi' => null,
                    'kunci_kejadian' => 'ADJ-'.Str::uuid()->toString(),
                    'perubahan_poin' => $delta,
                    'jenis_mutasi' => 'penyesuaian',
                    'versi_aturan' => (int) $aturan->versi,
                    'keterangan' => $reason,
                    'id_pelaku' => $actor?->id_pengguna,
                    'waktu_kejadian' => $now,
                ]);

                $this->auditLogService->record(
                    aksi: 'penyesuaian_poin_member',
                    modul: 'poin_member',
                    pelaku: $actor,
                    tabelTarget: 'poin',
                    idTarget: (int) $lockedPoin->id_poin,
                    nilaiLama: ['total_poin' => $oldTotal],
                    nilaiBaru: [
                        'total_poin' => $newTotal,
                        'perubahan_poin' => $delta,
                        'alasan' => $reason,
                        'id_mutasi' => (int) $mutasi->id_mutasi,
                    ]
                );

                return [
                    'total_poin' => $newTotal,
                    'held_poin' => $heldPoin,
                    'available_poin' => max(0, $newTotal - $heldPoin),
                ];
            });
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'Penyesuaian poin gagal.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message, 'errors' => $e->errors()], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }

        $sign = $delta > 0 ? "+{$delta}" : (string) $delta;
        $message = "Poin {$pengguna->nama} berhasil disesuaikan ({$sign} poin). Saldo kini {$result['total_poin']} poin.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'member_id' => (int) $pengguna->id_pengguna,
                'total_poin' => $result['total_poin'],
                'available_poin' => $result['available_poin'],
            ]);
        }

        return back()->with('success', $message);
    }
}
