<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\TahanPoin;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use App\Services\RolePermissionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberPointController extends Controller
{
    public function __construct(
        private readonly CustomerContext $customerContext,
        private readonly RolePermissionService $rolePermissions,
    ) {}

    public function index(Request $request): View
    {
        $tz = AvailabilityService::OPERATIONAL_TZ;
        $aturan = $this->customerContext->activeAturanPoin();
        $nilaiPerPoin = max(1, (int) $aturan->nilai_rupiah_per_poin);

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

        $totalPointsAll = 0;
        $activeMemberCount = 0;

        $rows = $members->map(function (Pengguna $member) use ($heldByPoin, $nilaiPerPoin, &$totalPointsAll, &$activeMemberCount): array {
            $poin = $member->poin;
            $poinId = $poin?->id_poin;
            $totalPoin = (int) ($poin?->total_poin ?? 0);
            $heldPoin = $poinId !== null ? (int) ($heldByPoin->get($poinId) ?? 0) : 0;
            $availablePoin = max(0, $totalPoin - $heldPoin);

            $totalPointsAll += $totalPoin;
            if ($member->status_aktif) {
                $activeMemberCount++;
            }

            return [
                'id' => (int) $member->id_pengguna,
                'nama' => (string) $member->nama,
                'email' => (string) $member->email,
                'no_hp' => (string) ($member->no_hp ?: '-'),
                'status_aktif' => (bool) $member->status_aktif,
                'total_poin' => $totalPoin,
                'poin_ditahan' => $heldPoin,
                'poin_tersedia' => $availablePoin,
                'nilai_rupiah' => $totalPoin * $nilaiPerPoin,
            ];
        })->values()->all();

        $layout = $this->rolePermissions->layoutForUser($request->user(), 'layouts.kasir');

        return view('member-points.index', [
            'layout' => $layout,
            'members' => $rows,
            'summary' => [
                'total_members' => count($rows),
                'active_members' => $activeMemberCount,
                'total_points' => $totalPointsAll,
                'nilai_per_poin' => $nilaiPerPoin,
            ],
        ]);
    }
}
