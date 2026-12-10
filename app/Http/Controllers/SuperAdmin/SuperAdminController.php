<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AturanPoin;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function dashboard(): View
    {
        $baseQuery = Pengguna::query()
            ->where('email', '!=', Pengguna::WALKIN_EMAIL);

        $summary = [
            'total_users'  => (clone $baseQuery)->count(),
            'super_admins' => (clone $baseQuery)->where('peran', Pengguna::PERAN_SUPERADMIN)->count(),
            'customers'    => (clone $baseQuery)->where('peran', Pengguna::PERAN_PELANGGAN)->count(),
            'admins'       => (clone $baseQuery)->where('peran', Pengguna::PERAN_ADMIN)->count(),
        ];

        $user = auth()->user();

        return view('superadmin.dashboard', [
            'superAdmin' => (object) [
                'name'       => $user?->nama ?? 'Super Admin',
                'role_label' => 'Super Admin · Pusat',
            ],
            'summary' => $summary,
        ]);
    }

    public function accounts(): View
    {
        $roles = ['Owner', 'Super Admin', 'Admin', 'Finance', 'Kasir', 'Customer'];

        $accounts = Pengguna::query()
            ->where('email', '!=', Pengguna::WALKIN_EMAIL)
            ->orderBy('id_pengguna')
            ->get()
            ->map(function (Pengguna $pengguna): array {
                $roleLabel = match ((string) $pengguna->peran) {
                    Pengguna::PERAN_OWNER      => 'Owner',
                    Pengguna::PERAN_SUPERADMIN => 'Super Admin',
                    Pengguna::PERAN_ADMIN      => 'Admin',
                    Pengguna::PERAN_FINANCE    => 'Finance',
                    Pengguna::PERAN_KASIR      => 'Kasir',
                    default                    => 'Customer',
                };

                return [
                    'id'       => (int) $pengguna->id_pengguna,
                    'name'     => (string) $pengguna->nama,
                    'email'    => (string) $pengguna->email,
                    'phone'    => (string) ($pengguna->no_hp ?? '-'),
                    'role'     => $roleLabel,
                    'status'   => $pengguna->status_aktif ? 'Aktif' : 'Nonaktif',
                    'approval' => (string) $pengguna->status_persetujuan,
                ];
            })
            ->values()
            ->all();

        return view('superadmin.accounts', [
            'roles'    => $roles,
            'accounts' => $accounts,
        ]);
    }

    public function settings(): View
    {
        $aturan = AturanPoin::query()
            ->where('status_aktif', true)
            ->latest('versi')
            ->first()
            ?? AturanPoin::query()->latest('versi')->first();

        $defaultTaxConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);
        $defaultTax = (float) ($defaultTaxConfig['nilai'] ?? 0);

        $roomTaxConfig = PengaturanSistem::nilai('persen_pajak_ruangan', ['nilai' => $defaultTax]);
        $menuTaxConfig = PengaturanSistem::nilai('persen_pajak_menu', ['nilai' => $defaultTax]);

        $settings = [
            'ppn_room'               => (float) ($roomTaxConfig['nilai'] ?? $defaultTax),
            'ppn_menu'               => (float) ($menuTaxConfig['nilai'] ?? $defaultTax),
            'nilai_rupiah_per_poin'  => (int) ($aturan?->nilai_rupiah_per_poin ?? 100),
            'nominal_per_poin'       => (int) ($aturan?->nominal_per_poin ?? 10000),
            'poin_diperoleh'         => (int) ($aturan?->poin_diperoleh ?? 1),
            'minimal_tukar_poin'     => (int) ($aturan?->minimal_tukar_poin ?? 10),
            'maksimal_persen_potong' => (int) ($aturan?->maksimal_persen_potong ?? 30),
            'aturan_versi'           => (int) ($aturan?->versi ?? 0),
        ];

        return view('superadmin.settings', [
            'settings' => $settings,
        ]);
    }

    public function updateSettings(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ppn_room'               => ['required', 'numeric', 'min:0', 'max:100'],
            'ppn_menu'               => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_rupiah_per_poin'  => ['required', 'integer', 'min:1'],
            'nominal_per_poin'       => ['required', 'integer', 'min:1'],
            'poin_diperoleh'         => ['required', 'integer', 'min:1'],
            'minimal_tukar_poin'     => ['required', 'integer', 'min:0'],
            'maksimal_persen_potong' => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'ppn_room.required'               => 'PPN Ruangan wajib diisi.',
            'ppn_room.max'                    => 'PPN Ruangan maksimal 100%.',
            'ppn_menu.required'               => 'PPN Menu wajib diisi.',
            'ppn_menu.max'                    => 'PPN Menu maksimal 100%.',
            'nilai_rupiah_per_poin.min'       => 'Nilai tukar per 1 poin minimal Rp1.',
            'nominal_per_poin.min'            => 'Minimal nominal transaksi per poin harus lebih dari Rp0.',
            'poin_diperoleh.min'              => 'Poin diperoleh minimal 1.',
            'minimal_tukar_poin.min'          => 'Minimal tukar poin tidak boleh negatif.',
            'maksimal_persen_potong.max'      => 'Maksimal potongan poin maksimal 100%.',
        ]);

        $ppnRoom = round((float) $validated['ppn_room'], 2);
        $ppnMenu = round((float) $validated['ppn_menu'], 2);

        $activeAturan = DB::transaction(function () use ($validated, $ppnRoom, $ppnMenu): AturanPoin {
            $this->upsertTaxSetting('persen_pajak_ruangan', $ppnRoom);
            $this->upsertTaxSetting('persen_pajak_menu', $ppnMenu);
            $this->upsertTaxSetting('persen_pajak', $ppnRoom);

            $current = AturanPoin::query()
                ->where('status_aktif', true)
                ->lockForUpdate()
                ->first();

            $changed = $current === null
                || (int) $current->nominal_per_poin !== (int) $validated['nominal_per_poin']
                || (int) $current->poin_diperoleh !== (int) $validated['poin_diperoleh']
                || (int) $current->nilai_rupiah_per_poin !== (int) $validated['nilai_rupiah_per_poin']
                || (int) $current->minimal_tukar_poin !== (int) $validated['minimal_tukar_poin']
                || (int) $current->maksimal_persen_potong !== (int) $validated['maksimal_persen_potong'];

            if (! $changed && $current !== null) {
                return $current;
            }

            if ($current !== null) {
                $current->update(['status_aktif' => false]);
            }

            $nextVersion = ((int) AturanPoin::query()->max('versi')) + 1;

            return AturanPoin::create([
                'versi'                  => $nextVersion,
                'nominal_per_poin'       => (int) $validated['nominal_per_poin'],
                'poin_diperoleh'         => (int) $validated['poin_diperoleh'],
                'nilai_rupiah_per_poin'  => (int) $validated['nilai_rupiah_per_poin'],
                'minimal_tukar_poin'     => (int) $validated['minimal_tukar_poin'],
                'maksimal_persen_potong' => (int) $validated['maksimal_persen_potong'],
                'status_aktif'           => true,
            ]);
        });

        $resultSettings = [
            'ppn_room'               => $ppnRoom,
            'ppn_menu'               => $ppnMenu,
            'nilai_rupiah_per_poin'  => (int) $activeAturan->nilai_rupiah_per_poin,
            'nominal_per_poin'       => (int) $activeAturan->nominal_per_poin,
            'poin_diperoleh'         => (int) $activeAturan->poin_diperoleh,
            'minimal_tukar_poin'     => (int) $activeAturan->minimal_tukar_poin,
            'maksimal_persen_potong' => (int) $activeAturan->maksimal_persen_potong,
            'aturan_versi'           => (int) $activeAturan->versi,
        ];

        $message = "Pengaturan poin (v{$activeAturan->versi}) dan pajak berhasil disimpan ke database.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok'       => true,
                'message'  => $message,
                'settings' => $resultSettings,
            ]);
        }

        return redirect()
            ->route('superadmin.settings')
            ->with('success', $message);
    }

    private function upsertTaxSetting(string $key, float $value): void
    {
        $existing = PengaturanSistem::query()
            ->where('kunci_pengaturan', $key)
            ->first();

        if ($existing) {
            $existing->update([
                'nilai_pengaturan' => ['nilai' => $value],
                'versi'            => ((int) $existing->versi) + 1,
            ]);

            return;
        }

        PengaturanSistem::create([
            'kunci_pengaturan' => $key,
            'nilai_pengaturan' => ['nilai' => $value],
            'versi'            => 1,
        ]);
    }
}
