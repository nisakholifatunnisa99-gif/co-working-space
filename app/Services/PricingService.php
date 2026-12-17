<?php

namespace App\Services;

use App\Models\AturanPoin;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PaketMenu;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\TahanPoin;
use Illuminate\Validation\ValidationException;

class PricingService
{
    /**
     * Menghitung quote harga 100% di server (Anti Price Tampering).
     *
     * @param  array<int, array{id_menu:int, qty:int}>  $addonItems
     */
    public function calculateQuote(
        Ruangan $ruangan,
        int $durationHours,
        int $jumlahOrang,
        ?int $paketMenuId = null,
        array $addonItems = [],
        ?int $bonusId = null,
        int $poinDigunakan = 0,
        ?Pengguna $pelanggan = null
    ): array {
        $durationHours = max(1, min(8, $durationHours));
        $jumlahOrang = max(1, $jumlahOrang);

        // 1. Tarif ruangan bertingkat (per_jam / sesi_4_jam / seharian_8_jam)
        $activeRates = $ruangan->tarif()
            ->whereNull('berlaku_sampai')
            ->get()
            ->keyBy('nama_paket');

        $perJamRate = $activeRates->get('per_jam');
        $sesi4Rate = $activeRates->get('sesi_4_jam');
        $seharian8Rate = $activeRates->get('seharian_8_jam');

        $hargaPerJam = $perJamRate
            ? (int) $perJamRate->harga_tarif
            : (int) ($ruangan->harga_ruangan ?? 0);

        if ($durationHours === 4 && $sesi4Rate !== null) {
            $paketTarif = 'sesi_4_jam';
            $tarifUnit = (int) $sesi4Rate->harga_tarif;
            $baseRoomTotal = $tarifUnit;
        } elseif ($durationHours === 8 && $seharian8Rate !== null) {
            $paketTarif = 'seharian_8_jam';
            $tarifUnit = (int) $seharian8Rate->harga_tarif;
            $baseRoomTotal = $tarifUnit;
        } else {
            $paketTarif = 'per_jam';
            $tarifUnit = $hargaPerJam;
            $baseRoomTotal = $hargaPerJam * $durationHours;
        }

        // Shared dikalikan jumlah kursi dipilih; Private dihitung per ruangan penuh
        $roomMultiplier = $ruangan->jenis_ruangan === 'shared' ? $jumlahOrang : 1;
        $subtotalRuangan = $baseRoomTotal * $roomMultiplier;

        // 2. Bonus F&B bawaan ruangan (Gratis Rp0)
        $detailMenuRows = [];
        $activeBonuses = MenuBonusRuangan::query()
            ->with('menu')
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->where('status_aktif', true)
            ->get();

        $chosenBonus = null;
        if ($bonusId !== null) {
            $chosenBonus = $activeBonuses->firstWhere('id_bonus', $bonusId);
        } elseif ($activeBonuses->isNotEmpty()) {
            $chosenBonus = $activeBonuses->first();
        }

        if ($chosenBonus !== null && $chosenBonus->menu !== null && (int) $chosenBonus->jumlah_bonus > 0) {
            $freeQty = $ruangan->jenis_ruangan === 'shared'
                ? ((int) $chosenBonus->jumlah_bonus * $jumlahOrang)
                : (int) $chosenBonus->jumlah_bonus;

            $detailMenuRows[] = [
                'id_menu' => null,
                'id_paket_menu' => null,
                'id_bonus' => (int) $chosenBonus->id_bonus,
                'nama_item_saat_pesan' => $chosenBonus->menu->nama_menu.' (Bonus Ruangan)',
                'jumlah' => $freeQty,
                'jumlah_gratis' => $freeQty,
                'harga_satuan_saat_pesan' => 0,
                'subtotal' => 0,
            ];
        }

        // 3. Paket F&B Combo berbayar opsional
        $subtotalMenu = 0;
        if ($paketMenuId !== null) {
            $paket = PaketMenu::query()
                ->where('id_paket_menu', $paketMenuId)
                ->where('status_persetujuan', 'disetujui')
                ->where('status_tersedia', true)
                ->first();

            if ($paket === null) {
                throw ValidationException::withMessages([
                    'paket_menu_id' => 'Paket F&B yang dipilih tidak tersedia.',
                ]);
            }

            $paketPrice = (int) ($paket->harga_promo ?? $paket->harga);
            $subtotalMenu += $paketPrice;

            $detailMenuRows[] = [
                'id_menu' => null,
                'id_paket_menu' => (int) $paket->id_paket_menu,
                'id_bonus' => null,
                'nama_item_saat_pesan' => $paket->nama_paket,
                'jumlah' => 1,
                'jumlah_gratis' => 0,
                'harga_satuan_saat_pesan' => $paketPrice,
                'subtotal' => $paketPrice,
            ];
        }

        // 4. Add-on berbayar opsional (Menu satuan & Paket menu)
        $normalizedMenuAddons = [];
        $normalizedPaketAddons = [];
        foreach ($addonItems as $row) {
            $qty = (int) ($row['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $paketId = (int) ($row['id_paket_menu'] ?? 0);
            $menuId = (int) ($row['id_menu'] ?? 0);

            if ($paketId > 0) {
                $normalizedPaketAddons[$paketId] = ($normalizedPaketAddons[$paketId] ?? 0) + $qty;
            } elseif ($menuId > 0) {
                $normalizedMenuAddons[$menuId] = ($normalizedMenuAddons[$menuId] ?? 0) + $qty;
            }
        }

        if (count($normalizedPaketAddons) > 0) {
            $pakets = PaketMenu::query()
                ->whereIn('id_paket_menu', array_keys($normalizedPaketAddons))
                ->where('status_persetujuan', 'disetujui')
                ->where('status_tersedia', true)
                ->get()
                ->keyBy('id_paket_menu');

            foreach ($normalizedPaketAddons as $paketId => $qty) {
                $paket = $pakets->get($paketId);
                if ($paket === null) {
                    throw ValidationException::withMessages([
                        'addons' => 'Salah satu paket add-on yang dipilih sedang tidak tersedia.',
                    ]);
                }

                $unitPrice = (int) ($paket->harga_promo ?? $paket->harga);
                $lineSubtotal = $unitPrice * $qty;
                $subtotalMenu += $lineSubtotal;

                $detailMenuRows[] = [
                    'id_menu' => null,
                    'id_paket_menu' => (int) $paket->id_paket_menu,
                    'id_bonus' => null,
                    'nama_item_saat_pesan' => $paket->nama_paket,
                    'jumlah' => $qty,
                    'jumlah_gratis' => 0,
                    'harga_satuan_saat_pesan' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }
        }

        if (count($normalizedMenuAddons) > 0) {
            $menus = Menu::query()
                ->whereIn('id_menu', array_keys($normalizedMenuAddons))
                ->where('status_persetujuan', 'disetujui')
                ->where('status_tersedia', true)
                ->get()
                ->keyBy('id_menu');

            foreach ($normalizedMenuAddons as $menuId => $qty) {
                $menu = $menus->get($menuId);
                if ($menu === null) {
                    throw ValidationException::withMessages([
                        'addons' => 'Salah satu menu add-on yang dipilih sedang tidak tersedia.',
                    ]);
                }

                $unitPrice = (int) ($menu->harga_promo ?? $menu->harga);
                $lineSubtotal = $unitPrice * $qty;
                $subtotalMenu += $lineSubtotal;

                $detailMenuRows[] = [
                    'id_menu' => (int) $menu->id_menu,
                    'id_paket_menu' => null,
                    'id_bonus' => null,
                    'nama_item_saat_pesan' => $menu->nama_menu,
                    'jumlah' => $qty,
                    'jumlah_gratis' => 0,
                    'harga_satuan_saat_pesan' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }
        }

        // 5. Poin Loyalitas (aturan_poin aktif)
        $aturanPoin = AturanPoin::query()->where('status_aktif', true)->first();
        $grossSubtotal = $subtotalRuangan + $subtotalMenu;
        $appliedPoints = 0;
        $nilaiDiskonPoin = 0;

        if ($poinDigunakan > 0) {
            if ($aturanPoin === null) {
                throw ValidationException::withMessages([
                    'poin_digunakan' => 'Aturan penukaran poin belum aktif.',
                ]);
            }

            if ($pelanggan !== null) {
                $availablePoints = $this->availablePointsFor($pelanggan);
                if ($poinDigunakan > $availablePoints) {
                    throw ValidationException::withMessages([
                        'poin_digunakan' => "Saldo poin tersedia Anda hanya {$availablePoints} poin.",
                    ]);
                }
            }

            $rupiahPerPoint = max(1, (int) $aturanPoin->nilai_rupiah_per_poin);
            $maxPct = max(0, min(100, (int) $aturanPoin->maksimal_persen_potong));
            if ($maxPct >= 100) {
                $maxDiscountAmount = $grossSubtotal;
                $maxAllowedPoints = $grossSubtotal > 0 ? (int) ceil($grossSubtotal / $rupiahPerPoint) : 0;
            } else {
                $maxDiscountAmount = (int) floor($grossSubtotal * $maxPct / 100);
                $maxAllowedPoints = (int) floor($maxDiscountAmount / $rupiahPerPoint);
            }

            if ($poinDigunakan > $maxAllowedPoints) {
                throw ValidationException::withMessages([
                    'poin_digunakan' => $maxPct >= 100
                        ? "Maksimal penukaran poin untuk total transaksi ini adalah {$maxAllowedPoints} poin."
                        : "Maksimal potongan poin adalah {$maxPct}% dari subtotal (maks {$maxAllowedPoints} poin).",
                ]);
            }

            $appliedPoints = $poinDigunakan;
            $nilaiDiskonPoin = min($maxDiscountAmount, $poinDigunakan * $rupiahPerPoint);
        }

        // 6. Pajak (default 0% dari pengaturan_sistem)
        $pajakConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);
        $persenPajak = max(0, (float) ($pajakConfig['nilai'] ?? 0));
        $taxableBase = max(0, $grossSubtotal - $nilaiDiskonPoin);
        $pajak = (int) round($taxableBase * ($persenPajak / 100));

        $totalBayar = max(0, $taxableBase + $pajak);

        return [
            'id_aturan_poin' => $aturanPoin?->id_aturan_poin,
            'paket_tarif' => $paketTarif,
            'tarif_unit' => $tarifUnit,
            'room_multiplier' => $roomMultiplier,
            'subtotal_ruangan' => $subtotalRuangan,
            'subtotal_menu' => $subtotalMenu,
            'poin_digunakan' => $appliedPoints,
            'nilai_diskon_poin' => $nilaiDiskonPoin,
            'persen_pajak' => $persenPajak,
            'pajak' => $pajak,
            'total_bayar' => $totalBayar,
            'detail_menu' => $detailMenuRows,
            'snapshot_harga' => [
                'ruangan' => [
                    'id_ruangan' => $ruangan->id_ruangan,
                    'nama_ruangan' => $ruangan->nama_ruangan,
                    'jenis_ruangan' => $ruangan->jenis_ruangan,
                    'paket_tarif' => $paketTarif,
                    'tarif_unit' => $tarifUnit,
                    'durasi_jam' => $durationHours,
                    'pengali_kursi' => $roomMultiplier,
                    'subtotal_ruangan' => $subtotalRuangan,
                ],
                'menu_items' => $detailMenuRows,
                'poin' => [
                    'versi_aturan' => $aturanPoin?->versi,
                    'poin_digunakan' => $appliedPoints,
                    'nilai_rupiah_per_poin' => $aturanPoin?->nilai_rupiah_per_poin,
                    'nilai_diskon_poin' => $nilaiDiskonPoin,
                ],
                'persen_pajak' => $persenPajak,
                'pajak' => $pajak,
                'total_bayar' => $totalBayar,
            ],
        ];
    }

    public function availablePointsFor(Pengguna $pelanggan): int
    {
        $poin = Poin::query()->where('id_pengguna', $pelanggan->id_pengguna)->first();
        if ($poin === null) {
            return 0;
        }

        // Kurangi poin yang sedang ditahan pada transaksi menunggu_pembayaran aktif
        $heldPoints = (int) TahanPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->where('status_tahan', 'ditahan')
            ->where('waktu_kedaluwarsa', '>', now())
            ->sum('jumlah_poin');

        return max(0, (int) $poin->total_poin - $heldPoints);
    }
}
