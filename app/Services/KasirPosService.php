<?php

namespace App\Services;

use App\Models\AturanPoin;
use App\Models\CheckInOut;
use App\Models\DetailTransaksiKursi;
use App\Models\DetailTransaksiMenu;
use App\Models\Menu;
use App\Models\MutasiPoin;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KasirPosService
{
    public const PAYMENT_METHODS = ['tunai', 'midtrans', 'qris', 'qris_dinamis', 'kartu_bank', 'e_wallet'];

    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly PricingService $pricingService,
        private readonly CustomerContext $customerContext,
        private readonly AuditLogService $auditLogService,
        private readonly MidtransPaymentService $midtransPaymentService,
        private readonly OrderNumberService $orderNumberService,
    ) {}

    /**
     * Memastikan akun sistem Walk-in selalu tersedia di tabel pengguna.
     */
    public function resolveWalkinAccount(): Pengguna
    {
        $walkin = Pengguna::query()
            ->whereRaw('LOWER(email) = ?', [strtolower(Pengguna::WALKIN_EMAIL)])
            ->first();

        if ($walkin !== null) {
            return $walkin;
        }

        return Pengguna::query()->create([
            'nama' => 'Tamu Walk-in',
            'email' => Pengguna::WALKIN_EMAIL,
            'no_hp' => null,
            'kata_sandi' => Hash::make(Str::random(32)),
            'peran' => Pengguna::PERAN_PELANGGAN,
            'status_aktif' => false,
            'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
        ]);
    }

    /**
     * Mencari member pelanggan aktif untuk integrasi poin di Kasir POS.
     * Memerlukan minimal 2 karakter, meng-escape wildcard LIKE, dan menyamarkan PII (email & no. HP).
     *
     * @return array<int, array{id:int, nama:string, email_masked:string, no_hp_masked:string, available_points:int}>
     */
    public function searchMembers(string $query): array
    {
        $trimmed = trim($query);
        if (mb_strlen($trimmed) < 2) {
            return [];
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], Str::lower($trimmed));
        $pattern = '%'.$escaped.'%';

        return Pengguna::query()
            ->where('peran', Pengguna::PERAN_PELANGGAN)
            ->where('status_aktif', true)
            ->where('status_persetujuan', Pengguna::PERSETUJUAN_DISETUJUI)
            ->whereRaw('LOWER(email) <> ?', [strtolower(Pengguna::WALKIN_EMAIL)])
            ->where(function ($q) use ($pattern): void {
                $q->whereRaw("LOWER(nama) LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(no_hp, '')) LIKE ? ESCAPE '\\'", [$pattern]);
            })
            ->orderBy('nama')
            ->limit(10)
            ->get()
            ->map(fn (Pengguna $member): array => [
                'id' => (int) $member->id_pengguna,
                'nama' => (string) $member->nama,
                'email_masked' => self::maskEmail((string) $member->email),
                'no_hp_masked' => self::maskPhone($member->no_hp),
                'available_points' => $this->pricingService->availablePointsFor($member),
            ])
            ->values()
            ->all();
    }

    public static function maskEmail(string $email): string
    {
        $trimmed = trim($email);
        if ($trimmed === '' || ! str_contains($trimmed, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $trimmed, 2);
        $len = mb_strlen($local);
        if ($len <= 2) {
            $maskedLocal = mb_substr($local, 0, 1).'***';
        } else {
            $maskedLocal = mb_substr($local, 0, 2).str_repeat('*', min(5, $len - 2));
        }

        return $maskedLocal.'@'.$domain;
    }

    public static function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\s+/', '', trim((string) $phone)) ?? '';
        if ($digits === '') {
            return '';
        }

        $len = mb_strlen($digits);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return mb_substr($digits, 0, 4).str_repeat('*', max(3, $len - 6)).mb_substr($digits, -2);
    }

    /**
     * Menghitung ringkasan keranjang menu (harga 100% dari database).
     *
     * @param  array<int, array{id:string, qty:int}>  $rawItems
     * @return array{items:array<int, array<string, mixed>>, subtotal_menu:int}
     */
    public function resolveMenuCartItems(array $rawItems): array
    {
        $mergedMenuQty = [];
        $mergedPaketQty = [];

        foreach ($rawItems as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $rawId = is_string($entry['id'] ?? null) || is_int($entry['id'] ?? null)
                ? trim((string) $entry['id'])
                : '';
            $qty = (int) ($entry['qty'] ?? 0);

            if ($rawId === '' || $qty <= 0) {
                continue;
            }

            $qty = min($qty, 99);

            if (Str::startsWith($rawId, 'paket-')) {
                $paketId = (int) Str::after($rawId, 'paket-');
                if ($paketId > 0) {
                    $mergedPaketQty[$paketId] = min(99, ($mergedPaketQty[$paketId] ?? 0) + $qty);
                }
            } elseif (Str::startsWith($rawId, 'menu-')) {
                $menuId = (int) Str::after($rawId, 'menu-');
                if ($menuId > 0) {
                    $mergedMenuQty[$menuId] = min(99, ($mergedMenuQty[$menuId] ?? 0) + $qty);
                }
            } elseif (ctype_digit($rawId)) {
                $menuId = (int) $rawId;
                if ($menuId > 0) {
                    $mergedMenuQty[$menuId] = min(99, ($mergedMenuQty[$menuId] ?? 0) + $qty);
                }
            }
        }

        $resolved = [];
        $subtotalMenu = 0;

        if (! empty($mergedMenuQty)) {
            $menus = Menu::query()
                ->whereIn('id_menu', array_keys($mergedMenuQty))
                ->where('status_tersedia', true)
                ->where('status_persetujuan', 'disetujui')
                ->get()
                ->keyBy('id_menu');

            foreach ($mergedMenuQty as $menuId => $qty) {
                $menu = $menus->get($menuId);
                if ($menu === null) {
                    continue;
                }
                $harga = ($menu->harga_promo && $menu->harga_promo > 0 && $menu->harga_promo < $menu->harga)
                    ? (int) $menu->harga_promo
                    : (int) ($menu->harga ?? 0);
                $lineSubtotal = $harga * $qty;
                $subtotalMenu += $lineSubtotal;

                $resolved[] = [
                    'key' => 'menu-'.$menu->id_menu,
                    'item_type' => 'menu',
                    'id_menu' => (int) $menu->id_menu,
                    'id_paket_menu' => null,
                    'nama_item_saat_pesan' => (string) $menu->nama_menu,
                    'jumlah' => $qty,
                    'harga_satuan_saat_pesan' => $harga,
                    'subtotal' => $lineSubtotal,
                    'image' => $this->customerContext->resolveImage($menu->foto_menu, 'images/latte.jpg'),
                ];
            }
        }

        if (! empty($mergedPaketQty)) {
            $pakets = PaketMenu::query()
                ->whereIn('id_paket_menu', array_keys($mergedPaketQty))
                ->where('status_tersedia', true)
                ->where('status_persetujuan', 'disetujui')
                ->get()
                ->keyBy('id_paket_menu');

            foreach ($mergedPaketQty as $paketId => $qty) {
                $paket = $pakets->get($paketId);
                if ($paket === null) {
                    continue;
                }
                $harga = ($paket->harga_promo && $paket->harga_promo > 0 && $paket->harga_promo < $paket->harga)
                    ? (int) $paket->harga_promo
                    : (int) ($paket->harga ?? 0);
                $lineSubtotal = $harga * $qty;
                $subtotalMenu += $lineSubtotal;

                $resolved[] = [
                    'key' => 'paket-'.$paket->id_paket_menu,
                    'item_type' => 'paket',
                    'id_menu' => null,
                    'id_paket_menu' => (int) $paket->id_paket_menu,
                    'nama_item_saat_pesan' => (string) $paket->nama_paket,
                    'jumlah' => $qty,
                    'harga_satuan_saat_pesan' => $harga,
                    'subtotal' => $lineSubtotal,
                    'image' => $this->customerContext->resolveImage($paket->foto_paket, 'images/sandwich.jpg'),
                ];
            }
        }

        return [
            'items' => $resolved,
            'subtotal_menu' => $subtotalMenu,
        ];
    }

    /**
     * Membuat transaksi pemesanan menu di Kasir POS secara atomik (mendukung Idempotency-Key).
     *
     * @param  array<string, mixed>  $data
     */
    public function createMenuOrder(Pengguna $kasir, array $data, ?string $idempotencyKey = null): Transaksi
    {
        $resolvedIdempotencyKey = $this->resolveIdempotencyKey('ksr-menu', $kasir, $idempotencyKey);

        if ($resolvedIdempotencyKey !== null) {
            $existing = $this->findExistingIdempotentTransaction($resolvedIdempotencyKey, $kasir);
            if ($existing !== null) {
                return $existing->load(['pelanggan', 'kasirPencatat', 'ruangan', 'detailMenu', 'pembayaran']);
            }
        }

        $cart = $this->resolveMenuCartItems($data['items'] ?? []);

        if (empty($cart['items'])) {
            throw ValidationException::withMessages([
                'items' => 'Silakan pilih minimal 1 item menu atau paket yang tersedia.',
            ]);
        }

        $serviceType = (string) ($data['service_type'] ?? 'cafe');
        if (! in_array($serviceType, ['cafe', 'cowork', 'takeaway'], true)) {
            $serviceType = 'cafe';
        }

        $ruangan = $this->resolveRuanganForMenuOrder(
            $serviceType,
            isset($data['room_id']) && $data['room_id'] !== '' ? (int) $data['room_id'] : null
        );

        $memberId = isset($data['member_id']) && $data['member_id'] !== '' ? (int) $data['member_id'] : null;
        $requestedPoints = max(0, (int) ($data['poin_digunakan'] ?? 0));
        $paymentMethod = $this->normalizePaymentMethod((string) ($data['payment_method'] ?? 'qris'));
        $cashReceived = isset($data['uang_diterima']) && $data['uang_diterima'] !== '' && $data['uang_diterima'] !== null
            ? (int) $data['uang_diterima']
            : null;
        $notes = is_string($data['catatan'] ?? null) ? trim($data['catatan']) : '';

        $transaksi = DB::transaction(function () use (
            $kasir,
            $data,
            $cart,
            $serviceType,
            $ruangan,
            $memberId,
            $requestedPoints,
            $paymentMethod,
            $cashReceived,
            $notes,
            $resolvedIdempotencyKey
        ): Transaksi {
            // Lock baris kasir agar request retry bersamaan dengan Idempotency-Key sama tidak pernah menggandakan transaksi
            if ($resolvedIdempotencyKey !== null) {
                Pengguna::query()
                    ->where('id_pengguna', $kasir->id_pengguna)
                    ->lockForUpdate()
                    ->first();

                $existing = $this->findExistingIdempotentTransaction($resolvedIdempotencyKey, $kasir);
                if ($existing !== null) {
                    return $existing->load(['pelanggan', 'kasirPencatat', 'ruangan', 'detailMenu', 'pembayaran']);
                }
            }

            $now = now(AvailabilityService::OPERATIONAL_TZ);
            [$pelanggan, $isRegisteredMember] = $this->resolveCustomerForPos($memberId);
            $aturan = $this->customerContext->activeAturanPoin();

            $subtotalMenu = $cart['subtotal_menu'];
            [$poinDigunakan, $nilaiDiskonPoin, $lockedPoin] = $this->applyMemberPointsIfRequested(
                pelanggan: $pelanggan,
                isRegisteredMember: $isRegisteredMember,
                aturan: $aturan,
                grossSubtotal: $subtotalMenu,
                requestedPoints: $requestedPoints
            );

            $pajakConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);
            $persenPajak = max(0, (float) ($pajakConfig['nilai'] ?? 0));
            $taxableBase = max(0, $subtotalMenu - $nilaiDiskonPoin);
            $pajak = (int) round($taxableBase * ($persenPajak / 100));
            $totalBayar = max(0, $taxableBase + $pajak);

            $kembalian = 0;
            $effectiveCash = null;
            if ($paymentMethod === 'tunai' && $totalBayar > 0) {
                $effectiveCash = $cashReceived ?? $totalBayar;
                if ($effectiveCash < $totalBayar) {
                    throw ValidationException::withMessages([
                        'uang_diterima' => 'Nominal uang diterima kurang dari total tagihan (Rp '.number_format($totalBayar, 0, ',', '.').').',
                    ]);
                }
                $kembalian = $effectiveCash - $totalBayar;
            }

            $namaTamu = is_string($data['nama_tamu'] ?? null) && trim($data['nama_tamu']) !== ''
                ? trim($data['nama_tamu'])
                : ($isRegisteredMember ? (string) $pelanggan->nama : 'Tamu Walk-in');
            $noHpTamu = is_string($data['no_hp_tamu'] ?? null) && trim($data['no_hp_tamu']) !== ''
                ? trim($data['no_hp_tamu'])
                : ($isRegisteredMember ? $pelanggan->no_hp : null);
            $emailTamu = is_string($data['email_tamu'] ?? null) && trim($data['email_tamu']) !== ''
                ? trim($data['email_tamu'])
                : ($isRegisteredMember ? $pelanggan->email : null);

            $cafeZone = strtolower(trim((string) ($data['cafe_zone'] ?? '')));
            $nomorMeja = is_string($data['nomor_meja'] ?? null) ? trim($data['nomor_meja']) : '';
            $kodeKursi = is_string($data['seat_code'] ?? null) ? trim($data['seat_code']) : '';

            $lokasiAntar = match ($serviceType) {
                'cowork' => $ruangan->nama_ruangan.($kodeKursi !== '' ? " · Kursi {$kodeKursi}" : ''),
                'takeaway' => 'Takeaway Kasir',
                default => match (true) {
                    $nomorMeja !== '' && str_starts_with(strtoupper($nomorMeja), 'IN-') => "Area Cafe Indoor · Meja {$nomorMeja}",
                    $nomorMeja !== '' && str_starts_with(strtoupper($nomorMeja), 'OUT-') => "Area Cafe Outdoor · Meja {$nomorMeja}",
                    $nomorMeja !== '' => "Area Cafe · Meja {$nomorMeja}",
                    $cafeZone === 'outdoor' => 'Area Cafe Outdoor',
                    default => 'Area Cafe Indoor',
                },
            };

            // Seluruh metode non-tunai diproses melalui Midtrans agar pembayaran tercatat & tervalidasi otomatis.
            $usesMidtrans = $paymentMethod !== 'tunai' && $totalBayar > 0;
            $holdExpiresAt = null; // Kasir: tanpa hold 15 menit.
            $initialStatus = $usesMidtrans ? 'menunggu_pembayaran' : 'terkonfirmasi';

            $kodeTransaksi = $this->generateUniqueKodeTransaksi('KSR');
            $nomorInvoice = $usesMidtrans ? null : $this->generateUniqueInvoiceNumber();

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => $kodeTransaksi,
                'nomor_invoice' => $nomorInvoice,
                'id_pelanggan' => $pelanggan->id_pengguna,
                'id_kasir_pencatat' => $kasir->id_pengguna,
                'id_ruangan' => $ruangan->id_ruangan,
                'id_aturan_poin' => $aturan->id_aturan_poin,
                'sumber_transaksi' => 'walkin',
                'nama_tamu' => $namaTamu,
                'no_hp_tamu' => $noHpTamu,
                'email_tamu' => $emailTamu,
                'waktu_mulai' => $now,
                'waktu_selesai' => $now->copy()->addHour(),
                'jumlah_orang' => 1,
                'subtotal_ruangan' => 0,
                'subtotal_menu' => $subtotalMenu,
                'poin_digunakan' => $poinDigunakan,
                'nilai_diskon_poin' => $nilaiDiskonPoin,
                'pajak' => $pajak,
                'poin_didapatkan' => 0,
                'total_bayar' => $totalBayar,
                'snapshot_harga' => [
                    'tipe_pesanan' => 'menu',
                    'service_type' => $serviceType,
                    'lokasi_antar' => $lokasiAntar,
                    'lokasi_layanan' => $lokasiAntar,
                    'nomor_meja' => $nomorMeja !== '' ? $nomorMeja : null,
                    'kode_kursi' => $kodeKursi !== '' ? $kodeKursi : null,
                    'metode_pembayaran' => $totalBayar === 0 ? 'internal_zero' : $paymentMethod,
                    'uang_diterima' => $effectiveCash,
                    'kembalian' => $kembalian,
                    'catatan' => $notes !== '' ? $notes : null,
                    'persen_pajak' => $persenPajak,
                    'pajak' => $pajak,
                    'poin' => [
                        'versi_aturan' => (int) $aturan->versi,
                        'poin_digunakan' => $poinDigunakan,
                        'nilai_rupiah_per_poin' => (int) $aturan->nilai_rupiah_per_poin,
                        'nilai_diskon_poin' => $nilaiDiskonPoin,
                    ],
                    'items' => $cart['items'],
                ],
                'status_transaksi' => $initialStatus,
                'batas_waktu_bayar' => $holdExpiresAt,
                'jumlah_reschedule' => 0,
                'waktu_setuju_snk' => $now,
            ]);

            foreach ($cart['items'] as $item) {
                DetailTransaksiMenu::query()->create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_menu' => $item['id_menu'],
                    'id_paket_menu' => $item['id_paket_menu'],
                    'id_bonus' => null,
                    'nama_item_saat_pesan' => $item['nama_item_saat_pesan'],
                    'jumlah' => $item['jumlah'],
                    'jumlah_gratis' => 0,
                    'harga_satuan_saat_pesan' => $item['harga_satuan_saat_pesan'],
                    'subtotal' => $item['subtotal'],
                    'status_penyajian' => $usesMidtrans ? 'menunggu' : 'diproses',
                ]);
            }

            Pembayaran::query()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'kode_order' => $this->orderNumberService->generatePaymentOrderId($kodeTransaksi, 'PAY'),
                'penyedia_pembayaran' => $totalBayar === 0 ? 'internal' : ($usesMidtrans ? 'midtrans' : 'offline'),
                'metode_pembayaran' => $totalBayar === 0 ? 'internal_zero' : $paymentMethod,
                'jumlah_dibayar' => $totalBayar,
                'mata_uang' => 'IDR',
                'status_pembayaran' => $usesMidtrans ? 'menunggu' : 'lunas',
                'waktu_bayar' => $usesMidtrans ? null : $now,
                'batas_waktu_bayar' => $holdExpiresAt,
                'kunci_idempoten' => $resolvedIdempotencyKey ?? ('ksr-menu-'.$kodeTransaksi.'-'.Str::random(8)),
                'id_pencatat' => $kasir->id_pengguna,
            ]);

            if ($poinDigunakan > 0 && $lockedPoin !== null) {
                if ($usesMidtrans) {
                    TahanPoin::query()->create([
                        'id_poin' => $lockedPoin->id_poin,
                        'id_transaksi' => $transaksi->id_transaksi,
                        'jumlah_poin' => $poinDigunakan,
                        'status_tahan' => 'ditahan',
                        'waktu_kedaluwarsa' => $holdExpiresAt ?? $now->copy()->addDay(),
                    ]);
                } else {
                    $lockedPoin->decrement('total_poin', $poinDigunakan);

                    MutasiPoin::query()->create([
                        'id_poin' => $lockedPoin->id_poin,
                        'id_transaksi' => $transaksi->id_transaksi,
                        'kunci_kejadian' => "TUKAR-{$transaksi->id_transaksi}",
                        'perubahan_poin' => -1 * $poinDigunakan,
                        'jenis_mutasi' => 'tukar',
                        'versi_aturan' => (int) $aturan->versi,
                        'keterangan' => "Penukaran poin transaksi menu kasir {$kodeTransaksi}",
                        'id_pelaku' => $kasir->id_pengguna,
                        'waktu_kejadian' => $now,
                    ]);
                }
            }

            if ($isRegisteredMember && ! $usesMidtrans) {
                $this->customerContext->awardPointsForTransaction($transaksi, $pelanggan, $aturan);
            }

            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_sebelumnya' => null,
                'status_sesudahnya' => $initialStatus,
                'id_pelaku' => $kasir->id_pengguna,
                'alasan' => 'Transaksi menu walk-in dicatat kasir ('.strtoupper(str_replace('_', ' ', $paymentMethod)).')',
                'waktu_kejadian' => $now,
            ]);

            $this->auditLogService->record(
                aksi: 'kasir_create_menu_order',
                modul: 'kasir_pos',
                pelaku: $kasir,
                tabelTarget: 'transaksi',
                idTarget: (int) $transaksi->id_transaksi,
                nilaiBaru: [
                    'kode_transaksi' => $kodeTransaksi,
                    'subtotal_menu' => $subtotalMenu,
                    'poin_digunakan' => $poinDigunakan,
                    'total_bayar' => $totalBayar,
                    'status_transaksi' => $initialStatus,
                    'metode_pembayaran' => $paymentMethod,
                    'lokasi_antar' => $lokasiAntar,
                ]
            );

            return $transaksi->load(['pelanggan', 'kasirPencatat', 'ruangan', 'detailMenu', 'pembayaran']);
        });

        return $this->finalizeDynamicQrisCharge($transaksi, $kasir);
    }

    /**
     * Membuat transaksi pemesanan ruangan walk-in di Kasir POS secara atomik (mendukung Idempotency-Key).
     *
     * @param  array<string, mixed>  $data
     */
    public function createRoomOrder(Pengguna $kasir, array $data, ?string $idempotencyKey = null): Transaksi
    {
        $resolvedIdempotencyKey = $this->resolveIdempotencyKey('ksr-room', $kasir, $idempotencyKey);

        if ($resolvedIdempotencyKey !== null) {
            $existing = $this->findExistingIdempotentTransaction($resolvedIdempotencyKey, $kasir);
            if ($existing !== null) {
                return $existing->load([
                    'pelanggan',
                    'kasirPencatat',
                    'ruangan',
                    'detailKursi.kursi',
                    'detailMenu',
                    'pembayaran',
                    'checkInOut',
                ]);
            }
        }

        $ruanganId = (int) ($data['ruangan_id'] ?? 0);
        $dateYmd = is_string($data['date'] ?? null) ? trim($data['date']) : '';
        $startHour = (int) ($data['start_hour'] ?? -1);
        $durationHours = (int) ($data['duration'] ?? 1);
        $participants = max(1, (int) ($data['participants'] ?? 1));
        $seatIds = is_array($data['seat_ids'] ?? null)
            ? array_values(array_unique(array_filter(array_map('intval', $data['seat_ids']), fn (int $id) => $id > 0)))
            : [];
        $paketMenuId = isset($data['paket_menu_id']) && $data['paket_menu_id'] !== '' ? (int) $data['paket_menu_id'] : null;
        $bonusId = isset($data['bonus_id']) && $data['bonus_id'] !== '' ? (int) $data['bonus_id'] : null;
        $addonItems = is_array($data['addons'] ?? null) ? $data['addons'] : [];
        $memberId = isset($data['member_id']) && $data['member_id'] !== '' ? (int) $data['member_id'] : null;
        $requestedPoints = max(0, (int) ($data['poin_digunakan'] ?? 0));
        $paymentMethod = $this->normalizePaymentMethod((string) ($data['payment_method'] ?? 'qris'));
        $cashReceived = isset($data['uang_diterima']) && $data['uang_diterima'] !== '' && $data['uang_diterima'] !== null
            ? (int) $data['uang_diterima']
            : null;
        $directCheckin = filter_var($data['direct_checkin'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $notes = is_string($data['catatan'] ?? null) ? trim($data['catatan']) : '';

        try {
            $waktuMulaiWib = Carbon::createFromFormat('Y-m-d', $dateYmd, AvailabilityService::OPERATIONAL_TZ)
                ->setTime($startHour, 0, 0);
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'date' => 'Format tanggal atau jam mulai tidak valid.',
            ]);
        }

        if ($startHour < 0 || $startHour > 23) {
            throw ValidationException::withMessages([
                'start_hour' => 'Jam mulai tidak valid.',
            ]);
        }

        $waktuSelesaiWib = $waktuMulaiWib->copy()->addHours($durationHours);

        $transaksi = DB::transaction(function () use (
            $kasir,
            $data,
            $ruanganId,
            $waktuMulaiWib,
            $waktuSelesaiWib,
            $durationHours,
            $participants,
            $seatIds,
            $paketMenuId,
            $bonusId,
            $addonItems,
            $memberId,
            $requestedPoints,
            $paymentMethod,
            $cashReceived,
            $directCheckin,
            $notes,
            $resolvedIdempotencyKey
        ): Transaksi {
            if ($resolvedIdempotencyKey !== null) {
                Pengguna::query()
                    ->where('id_pengguna', $kasir->id_pengguna)
                    ->lockForUpdate()
                    ->first();

                $existing = $this->findExistingIdempotentTransaction($resolvedIdempotencyKey, $kasir);
                if ($existing !== null) {
                    return $existing->load([
                        'pelanggan',
                        'kasirPencatat',
                        'ruangan',
                        'detailKursi.kursi',
                        'detailMenu',
                        'pembayaran',
                        'checkInOut',
                    ]);
                }
            }

            $now = now(AvailabilityService::OPERATIONAL_TZ);

            /** @var Ruangan|null $lockedRuangan */
            $lockedRuangan = Ruangan::query()
                ->where('id_ruangan', $ruanganId)
                ->where('status_aktif', true)
                ->where('status_persetujuan', 'disetujui')
                ->lockForUpdate()
                ->first();

            if ($lockedRuangan === null) {
                throw ValidationException::withMessages([
                    'ruangan_id' => 'Ruangan tidak ditemukan atau sedang tidak aktif.',
                ]);
            }

            $effectiveParticipants = $lockedRuangan->jenis_ruangan === 'shared'
                ? count($seatIds)
                : $participants;

            // Validasi ketat jadwal, jam operasional, maintenance, dan anti double-booking
            $this->availabilityService->assertSlotAndSeatsAvailable(
                ruangan: $lockedRuangan,
                waktuMulaiWib: $waktuMulaiWib,
                waktuSelesaiWib: $waktuSelesaiWib,
                kursiIds: $seatIds,
                jumlahOrang: $effectiveParticipants,
                allowCurrentHour: true
            );

            [$pelanggan, $isRegisteredMember] = $this->resolveCustomerForPos($memberId);
            $aturan = $this->customerContext->activeAturanPoin();

            if ($requestedPoints > 0 && ! $isRegisteredMember) {
                throw ValidationException::withMessages([
                    'poin_digunakan' => 'Penukaran poin hanya tersedia untuk member pelanggan terdaftar.',
                ]);
            }

            $lockedPoin = null;
            if ($requestedPoints > 0 && $isRegisteredMember) {
                $poinRecord = $this->customerContext->currentPoin($pelanggan);
                $lockedPoin = Poin::query()
                    ->where('id_poin', $poinRecord->id_poin)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            // Hitung quote 100% di server (tarif bertingkat + bonus + paket + add-on + poin + pajak)
            $quote = $this->pricingService->calculateQuote(
                ruangan: $lockedRuangan,
                durationHours: $durationHours,
                jumlahOrang: $effectiveParticipants,
                paketMenuId: $paketMenuId,
                addonItems: $addonItems,
                bonusId: $bonusId,
                poinDigunakan: $requestedPoints,
                pelanggan: $isRegisteredMember ? $pelanggan : null
            );

            $totalBayar = (int) $quote['total_bayar'];
            $kembalian = 0;
            $effectiveCash = null;

            if ($paymentMethod === 'tunai' && $totalBayar > 0) {
                $effectiveCash = $cashReceived ?? $totalBayar;
                if ($effectiveCash < $totalBayar) {
                    throw ValidationException::withMessages([
                        'uang_diterima' => 'Nominal uang diterima kurang dari total tagihan (Rp '.number_format($totalBayar, 0, ',', '.').').',
                    ]);
                }
                $kembalian = $effectiveCash - $totalBayar;
            }

            $namaTamu = is_string($data['nama_tamu'] ?? null) && trim($data['nama_tamu']) !== ''
                ? trim($data['nama_tamu'])
                : ($isRegisteredMember ? (string) $pelanggan->nama : 'Tamu Walk-in');
            $noHpTamu = is_string($data['no_hp_tamu'] ?? null) && trim($data['no_hp_tamu']) !== ''
                ? trim($data['no_hp_tamu'])
                : ($isRegisteredMember ? $pelanggan->no_hp : null);
            $emailTamu = is_string($data['email_tamu'] ?? null) && trim($data['email_tamu']) !== ''
                ? trim($data['email_tamu'])
                : ($isRegisteredMember ? $pelanggan->email : null);

            // Check-in langsung hanya relevan jika booking hari ini dan waktu mulai sudah tiba (belum lewat waktu selesai)
            $canCheckinNow = $directCheckin
                && $waktuMulaiWib->isSameDay($now)
                && $now->greaterThanOrEqualTo($waktuMulaiWib)
                && $now->lessThan($waktuSelesaiWib);
            // Seluruh metode non-tunai diproses melalui Midtrans agar pembayaran tercatat & tervalidasi otomatis.
            $usesMidtrans = $paymentMethod !== 'tunai' && $totalBayar > 0;
            $holdExpiresAt = null; // Kasir: tanpa hold 15 menit.
            $initialStatus = $usesMidtrans ? 'menunggu_pembayaran' : ($canCheckinNow ? 'checkin' : 'terkonfirmasi');

            $kodeTransaksi = $this->generateUniqueKodeTransaksi('KSR-R');
            $nomorInvoice = $usesMidtrans ? null : $this->generateUniqueInvoiceNumber();

            $snapshotHarga = $quote['snapshot_harga'];
            $snapshotHarga['tipe_pesanan'] = 'ruangan';
            $snapshotHarga['metode_pembayaran'] = $totalBayar === 0 ? 'internal_zero' : $paymentMethod;
            $snapshotHarga['uang_diterima'] = $effectiveCash;
            $snapshotHarga['kembalian'] = $kembalian;
            $snapshotHarga['direct_checkin_on_pay'] = $canCheckinNow;
            $snapshotHarga['catatan'] = $notes !== '' ? $notes : null;

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => $kodeTransaksi,
                'nomor_invoice' => $nomorInvoice,
                'id_pelanggan' => $pelanggan->id_pengguna,
                'id_kasir_pencatat' => $kasir->id_pengguna,
                'id_ruangan' => $lockedRuangan->id_ruangan,
                'id_aturan_poin' => $quote['id_aturan_poin'] ?? $aturan->id_aturan_poin,
                'sumber_transaksi' => 'walkin',
                'nama_tamu' => $namaTamu,
                'no_hp_tamu' => $noHpTamu,
                'email_tamu' => $emailTamu,
                'waktu_mulai' => $waktuMulaiWib,
                'waktu_selesai' => $waktuSelesaiWib,
                'jumlah_orang' => $effectiveParticipants,
                'subtotal_ruangan' => (int) $quote['subtotal_ruangan'],
                'subtotal_menu' => (int) $quote['subtotal_menu'],
                'poin_digunakan' => (int) $quote['poin_digunakan'],
                'nilai_diskon_poin' => (int) $quote['nilai_diskon_poin'],
                'pajak' => (int) $quote['pajak'],
                'poin_didapatkan' => 0,
                'total_bayar' => $totalBayar,
                'snapshot_harga' => $snapshotHarga,
                'status_transaksi' => $initialStatus,
                'batas_waktu_bayar' => $holdExpiresAt,
                'jumlah_reschedule' => 0,
                'waktu_setuju_snk' => $now,
            ]);

            if ($lockedRuangan->jenis_ruangan === 'shared') {
                foreach ($seatIds as $seatId) {
                    DetailTransaksiKursi::query()->create([
                        'id_transaksi' => $transaksi->id_transaksi,
                        'id_ruangan' => $lockedRuangan->id_ruangan,
                        'id_kursi' => $seatId,
                    ]);
                }
            }

            foreach ($quote['detail_menu'] as $menuRow) {
                DetailTransaksiMenu::query()->create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_menu' => $menuRow['id_menu'],
                    'id_paket_menu' => $menuRow['id_paket_menu'],
                    'id_bonus' => $menuRow['id_bonus'],
                    'nama_item_saat_pesan' => $menuRow['nama_item_saat_pesan'],
                    'jumlah' => $menuRow['jumlah'],
                    'jumlah_gratis' => $menuRow['jumlah_gratis'],
                    'harga_satuan_saat_pesan' => $menuRow['harga_satuan_saat_pesan'],
                    'subtotal' => $menuRow['subtotal'],
                    'status_penyajian' => $usesMidtrans ? 'menunggu' : 'diproses',
                ]);
            }

            Pembayaran::query()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'kode_order' => $this->orderNumberService->generatePaymentOrderId($kodeTransaksi, 'PAY'),
                'penyedia_pembayaran' => $totalBayar === 0 ? 'internal' : ($usesMidtrans ? 'midtrans' : 'offline'),
                'metode_pembayaran' => $totalBayar === 0 ? 'internal_zero' : $paymentMethod,
                'jumlah_dibayar' => $totalBayar,
                'mata_uang' => 'IDR',
                'status_pembayaran' => $usesMidtrans ? 'menunggu' : 'lunas',
                'waktu_bayar' => $usesMidtrans ? null : $now,
                'batas_waktu_bayar' => $holdExpiresAt,
                'kunci_idempoten' => $resolvedIdempotencyKey ?? ('ksr-room-'.$kodeTransaksi.'-'.Str::random(8)),
                'id_pencatat' => $kasir->id_pengguna,
            ]);

            if ($canCheckinNow && ! $usesMidtrans) {
                CheckInOut::query()->create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'waktu_check_in' => $now,
                    'waktu_check_out' => null,
                    'id_kasir_check_in' => $kasir->id_pengguna,
                    'id_kasir_check_out' => null,
                ]);
            }

            if ((int) $quote['poin_digunakan'] > 0 && $lockedPoin !== null) {
                if ($usesMidtrans) {
                    TahanPoin::query()->create([
                        'id_poin' => $lockedPoin->id_poin,
                        'id_transaksi' => $transaksi->id_transaksi,
                        'jumlah_poin' => (int) $quote['poin_digunakan'],
                        'status_tahan' => 'ditahan',
                        'waktu_kedaluwarsa' => $holdExpiresAt ?? $now->copy()->addDay(),
                    ]);
                } else {
                    $lockedPoin->decrement('total_poin', (int) $quote['poin_digunakan']);

                    MutasiPoin::query()->create([
                        'id_poin' => $lockedPoin->id_poin,
                        'id_transaksi' => $transaksi->id_transaksi,
                        'kunci_kejadian' => "TUKAR-{$transaksi->id_transaksi}",
                        'perubahan_poin' => -1 * (int) $quote['poin_digunakan'],
                        'jenis_mutasi' => 'tukar',
                        'versi_aturan' => (int) ($quote['snapshot_harga']['poin']['versi_aturan'] ?? $aturan->versi),
                        'keterangan' => "Penukaran poin booking ruangan kasir {$kodeTransaksi}",
                        'id_pelaku' => $kasir->id_pengguna,
                        'waktu_kejadian' => $now,
                    ]);
                }
            }

            if ($isRegisteredMember && ! $usesMidtrans) {
                $this->customerContext->awardPointsForTransaction($transaksi, $pelanggan, $aturan);
            }

            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_sebelumnya' => null,
                'status_sesudahnya' => $initialStatus,
                'jadwal_lama' => null,
                'jadwal_baru' => $waktuMulaiWib->format('Y-m-d H:i').' - '.$waktuSelesaiWib->format('H:i').' WIB',
                'id_pelaku' => $kasir->id_pengguna,
                'alasan' => $usesMidtrans
                    ? 'Pemesanan ruangan walk-in kasir menunggu QRIS Dinamis'
                    : ($canCheckinNow
                        ? 'Pemesanan ruangan walk-in kasir + check-in langsung ('.strtoupper(str_replace('_', ' ', $paymentMethod)).')'
                        : 'Pemesanan ruangan walk-in dicatat kasir ('.strtoupper(str_replace('_', ' ', $paymentMethod)).')'),
                'waktu_kejadian' => $now,
            ]);

            $this->auditLogService->record(
                aksi: 'kasir_create_room_order',
                modul: 'kasir_pos',
                pelaku: $kasir,
                tabelTarget: 'transaksi',
                idTarget: (int) $transaksi->id_transaksi,
                nilaiBaru: [
                    'kode_transaksi' => $kodeTransaksi,
                    'id_ruangan' => (int) $lockedRuangan->id_ruangan,
                    'nama_ruangan' => $lockedRuangan->nama_ruangan,
                    'jadwal' => $waktuMulaiWib->format('Y-m-d H:i').' - '.$waktuSelesaiWib->format('H:i').' WIB',
                    'seat_ids' => $seatIds,
                    'subtotal_ruangan' => (int) $quote['subtotal_ruangan'],
                    'subtotal_menu' => (int) $quote['subtotal_menu'],
                    'total_bayar' => $totalBayar,
                    'status_transaksi' => $initialStatus,
                    'metode_pembayaran' => $paymentMethod,
                ]
            );

            return $transaksi->load([
                'pelanggan',
                'kasirPencatat',
                'ruangan',
                'detailKursi.kursi',
                'detailMenu',
                'pembayaran',
                'checkInOut',
            ]);
        });

        return $this->finalizeDynamicQrisCharge($transaksi, $kasir);
    }

    /**
     * Memperbarui status penyajian pesanan menu pada transaksi.
     */
    public function updateMenuOrderStatus(Pengguna $kasir, Transaksi $transaksi, string $targetStatus): Transaksi
    {
        if (! in_array($targetStatus, ['diproses', 'disajikan'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status penyajian tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($kasir, $transaksi, $targetStatus): Transaksi {
            $now = now(AvailabilityService::OPERATIONAL_TZ);

            /** @var Transaksi $locked */
            $locked = Transaksi::query()
                ->where('id_transaksi', $transaksi->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array((string) $locked->status_transaksi, ['dibatalkan', 'kedaluwarsa', 'no_show'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi yang sudah dibatalkan, kedaluwarsa, atau no-show tidak dapat diubah status penyajiannya.',
                ]);
            }

            $menuItems = DetailTransaksiMenu::query()
                ->where('id_transaksi', $locked->id_transaksi)
                ->where('status_penyajian', '!=', 'dibatalkan')
                ->lockForUpdate()
                ->get();

            if ($menuItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi ini tidak memiliki item menu yang dapat diperbarui.',
                ]);
            }

            $oldServingStatuses = $menuItems->pluck('status_penyajian')->unique()->values()->all();
            $oldTrxStatus = (string) $locked->status_transaksi;

            DetailTransaksiMenu::query()
                ->where('id_transaksi', $locked->id_transaksi)
                ->where('status_penyajian', '!=', 'dibatalkan')
                ->update([
                    'status_penyajian' => $targetStatus,
                    'tanggal_diubah' => $now,
                ]);

            $newTrxStatus = $oldTrxStatus;
            $isMenuOnly = (int) $locked->subtotal_ruangan === 0;
            if ($isMenuOnly) {
                if ($targetStatus === 'disajikan' && $oldTrxStatus === 'terkonfirmasi') {
                    $newTrxStatus = 'selesai';
                    $locked->forceFill(['status_transaksi' => 'selesai'])->save();
                } elseif ($targetStatus === 'diproses' && $oldTrxStatus === 'selesai') {
                    $newTrxStatus = 'terkonfirmasi';
                    $locked->forceFill(['status_transaksi' => 'terkonfirmasi'])->save();
                }
            }

            $label = $targetStatus === 'disajikan'
                ? \App\Support\TransactionStatus::LABEL_SERVED
                : \App\Support\TransactionStatus::LABEL_PREPARING;

            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $locked->id_transaksi,
                'status_sebelumnya' => $oldTrxStatus,
                'status_sesudahnya' => $newTrxStatus,
                'id_pelaku' => $kasir->id_pengguna,
                'alasan' => "Status penyajian menu diubah kasir menjadi {$label}",
                'waktu_kejadian' => $now,
            ]);

            $this->auditLogService->record(
                aksi: 'kasir_update_menu_status',
                modul: 'kasir_status',
                pelaku: $kasir,
                tabelTarget: 'transaksi',
                idTarget: (int) $locked->id_transaksi,
                nilaiLama: [
                    'status_transaksi' => $oldTrxStatus,
                    'status_penyajian' => $oldServingStatuses,
                ],
                nilaiBaru: [
                    'status_transaksi' => $newTrxStatus,
                    'status_penyajian' => $targetStatus,
                ]
            );

            return $locked->fresh(['detailMenu', 'ruangan', 'pelanggan']);
        });
    }

    /**
     * Memperbarui status kedatangan tamu ruangan (Check-in, Check-out, No Show).
     */
    public function updateRoomOrderStatus(Pengguna $kasir, Transaksi $transaksi, string $action): Transaksi
    {
        if (! in_array($action, ['checkin', 'checkout', 'no_show'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Aksi perubahan status ruangan tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($kasir, $transaksi, $action): Transaksi {
            $now = now(AvailabilityService::OPERATIONAL_TZ);

            /** @var Transaksi $locked */
            $locked = Transaksi::query()
                ->where('id_transaksi', $transaksi->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->subtotal_ruangan <= 0) {
                throw ValidationException::withMessages([
                    'action' => 'Transaksi ini bukan transaksi pemesanan ruangan.',
                ]);
            }

            if (in_array((string) $locked->status_transaksi, ['menunggu_pembayaran', 'dibatalkan', 'kedaluwarsa'], true)) {
                throw ValidationException::withMessages([
                    'action' => 'Status ruangan hanya dapat diperbarui untuk booking yang sudah terkonfirmasi.',
                ]);
            }

            $checkInOut = CheckInOut::query()
                ->where('id_transaksi', $locked->id_transaksi)
                ->lockForUpdate()
                ->first();

            $oldStatus = (string) $locked->status_transaksi;
            $hasCheckedIn = $checkInOut?->waktu_check_in !== null || $oldStatus === 'checkin';
            $hasCheckedOut = $checkInOut?->waktu_check_out !== null || $oldStatus === 'selesai';

            if ($action === 'checkin') {
                if ($oldStatus === 'no_show' || $hasCheckedOut) {
                    throw ValidationException::withMessages([
                        'action' => 'Booking yang sudah Check-out atau No Show tidak dapat di-Check-in kembali.',
                    ]);
                }
                if ($hasCheckedIn) {
                    throw ValidationException::withMessages([
                        'action' => 'Tamu untuk transaksi ini sudah tercatat Check-in.',
                    ]);
                }

                $locked->forceFill(['status_transaksi' => 'checkin'])->save();

                if ($checkInOut === null) {
                    CheckInOut::query()->create([
                        'id_transaksi' => $locked->id_transaksi,
                        'waktu_check_in' => $now,
                        'waktu_check_out' => null,
                        'id_kasir_check_in' => $kasir->id_pengguna,
                        'id_kasir_check_out' => null,
                    ]);
                } else {
                    $checkInOut->forceFill([
                        'waktu_check_in' => $now,
                        'id_kasir_check_in' => $kasir->id_pengguna,
                    ])->save();
                }

                $newStatus = 'checkin';
                $alasan = 'Tamu melakukan Check-in ruangan melalui kasir';
            } elseif ($action === 'checkout') {
                if ($oldStatus === 'no_show') {
                    throw ValidationException::withMessages([
                        'action' => 'Booking berstatus No Show tidak dapat di-Check-out.',
                    ]);
                }
                if ($hasCheckedOut) {
                    throw ValidationException::withMessages([
                        'action' => 'Tamu untuk transaksi ini sudah tercatat Check-out.',
                    ]);
                }
                if (! $hasCheckedIn) {
                    throw ValidationException::withMessages([
                        'action' => 'Tamu harus melakukan Check-in terlebih dahulu sebelum Check-out.',
                    ]);
                }

                $locked->forceFill(['status_transaksi' => 'selesai'])->save();

                if ($checkInOut === null) {
                    CheckInOut::query()->create([
                        'id_transaksi' => $locked->id_transaksi,
                        'waktu_check_in' => $now,
                        'waktu_check_out' => $now,
                        'id_kasir_check_in' => $kasir->id_pengguna,
                        'id_kasir_check_out' => $kasir->id_pengguna,
                    ]);
                } else {
                    $checkoutTime = $now->lt($checkInOut->waktu_check_in)
                        ? $checkInOut->waktu_check_in->copy()
                        : $now;

                    $checkInOut->forceFill([
                        'waktu_check_out' => $checkoutTime,
                        'id_kasir_check_out' => $kasir->id_pengguna,
                    ])->save();
                }

                $newStatus = 'selesai';
                $alasan = 'Tamu melakukan Check-out ruangan melalui kasir';
            } else {
                // no_show
                if ($oldStatus === 'no_show') {
                    throw ValidationException::withMessages([
                        'action' => 'Booking ini sudah berstatus No Show.',
                    ]);
                }
                if ($hasCheckedIn || $hasCheckedOut) {
                    throw ValidationException::withMessages([
                        'action' => 'Tamu yang sudah Check-in atau Check-out tidak dapat ditandai No Show.',
                    ]);
                }

                $locked->forceFill(['status_transaksi' => 'no_show'])->save();

                $newStatus = 'no_show';
                $alasan = 'Tamu ditandai No Show oleh kasir';
            }

            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $locked->id_transaksi,
                'status_sebelumnya' => $oldStatus,
                'status_sesudahnya' => $newStatus,
                'id_pelaku' => $kasir->id_pengguna,
                'alasan' => $alasan,
                'waktu_kejadian' => $now,
            ]);

            $this->auditLogService->record(
                aksi: 'kasir_update_room_status',
                modul: 'kasir_status',
                pelaku: $kasir,
                tabelTarget: 'transaksi',
                idTarget: (int) $locked->id_transaksi,
                nilaiLama: ['status_transaksi' => $oldStatus],
                nilaiBaru: [
                    'status_transaksi' => $newStatus,
                    'action' => $action,
                ]
            );

            return $locked->fresh(['checkInOut', 'ruangan', 'pelanggan', 'detailKursi.kursi']);
        });
    }

    /**
     * @return array{0:Pengguna, 1:bool}
     */
    private function resolveCustomerForPos(?int $memberId): array
    {
        if ($memberId !== null && $memberId > 0) {
            $member = Pengguna::query()
                ->where('id_pengguna', $memberId)
                ->where('peran', Pengguna::PERAN_PELANGGAN)
                ->where('status_aktif', true)
                ->where('status_persetujuan', Pengguna::PERSETUJUAN_DISETUJUI)
                ->whereRaw('LOWER(email) <> ?', [strtolower(Pengguna::WALKIN_EMAIL)])
                ->first();

            if ($member === null) {
                throw ValidationException::withMessages([
                    'member_id' => 'Akun member pelanggan yang dipilih tidak ditemukan atau tidak aktif.',
                ]);
            }

            return [$member, true];
        }

        return [$this->resolveWalkinAccount(), false];
    }

    /**
     * @return array{0:int, 1:int, 2:?Poin}
     */
    private function applyMemberPointsIfRequested(
        Pengguna $pelanggan,
        bool $isRegisteredMember,
        AturanPoin $aturan,
        int $grossSubtotal,
        int $requestedPoints
    ): array {
        if ($requestedPoints <= 0) {
            return [0, 0, null];
        }

        if (! $isRegisteredMember) {
            throw ValidationException::withMessages([
                'poin_digunakan' => 'Penukaran poin hanya tersedia untuk member pelanggan terdaftar.',
            ]);
        }

        $poinRecord = $this->customerContext->currentPoin($pelanggan);
        $lockedPoin = Poin::query()
            ->where('id_poin', $poinRecord->id_poin)
            ->lockForUpdate()
            ->firstOrFail();

        $availablePoints = $this->pricingService->availablePointsFor($pelanggan);
        if ($requestedPoints > $availablePoints) {
            throw ValidationException::withMessages([
                'poin_digunakan' => "Saldo poin tersedia member hanya {$availablePoints} poin.",
            ]);
        }

        $rupiahPerPoint = max(1, (int) $aturan->nilai_rupiah_per_poin);
        $maxPct = max(0, min(100, (int) $aturan->maksimal_persen_potong));
        if ($maxPct >= 100) {
            $maxDiscountAmount = $grossSubtotal;
            $maxAllowedPoints = $grossSubtotal > 0 ? (int) ceil($grossSubtotal / $rupiahPerPoint) : 0;
        } else {
            $maxDiscountAmount = (int) floor($grossSubtotal * $maxPct / 100);
            $maxAllowedPoints = (int) floor($maxDiscountAmount / $rupiahPerPoint);
        }

        if ($requestedPoints > $maxAllowedPoints) {
            throw ValidationException::withMessages([
                'poin_digunakan' => $maxPct >= 100
                    ? "Maksimal penukaran poin untuk transaksi ini adalah {$maxAllowedPoints} poin."
                    : "Maksimal potongan poin adalah {$maxPct}% dari subtotal (maks {$maxAllowedPoints} poin).",
            ]);
        }

        return [$requestedPoints, min($maxDiscountAmount, $requestedPoints * $rupiahPerPoint), $lockedPoin];
    }

    private function resolveRuanganForMenuOrder(string $serviceType, ?int $roomId): Ruangan
    {
        if ($serviceType === 'cowork' && $roomId !== null && $roomId > 0) {
            $chosen = Ruangan::query()
                ->where('id_ruangan', $roomId)
                ->where('status_aktif', true)
                ->where('status_persetujuan', 'disetujui')
                ->first();

            if ($chosen === null) {
                throw ValidationException::withMessages([
                    'room_id' => 'Ruangan coworking yang dipilih tidak ditemukan atau tidak aktif.',
                ]);
            }

            return $chosen;
        }

        $fallback = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->where('jenis_ruangan', 'shared')
            ->orderBy('id_ruangan')
            ->first()
            ?? Ruangan::query()->orderBy('id_ruangan')->first();

        if ($fallback === null) {
            throw ValidationException::withMessages([
                'room_id' => 'Data ruangan referensi belum tersedia di database.',
            ]);
        }

        return $fallback;
    }

    private function normalizePaymentMethod(string $method): string
    {
        $normalized = Str::lower(trim($method));
        if (MidtransPaymentService::isBlockedPaymentMethod($normalized)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Pembayaran melalui DANA tidak diperbolehkan oleh sistem.',
            ]);
        }

        $mapped = match ($normalized) {
            'tunai', 'cash' => 'tunai',
            'midtrans', 'non_tunai', 'non-cash', 'noncash', 'non_cash' => 'midtrans',
            'qris' => 'qris',
            'qris_dinamis', 'qris-dinamis', 'qris dinamis' => 'qris_dinamis',
            'kartu', 'kartu_bank', 'debit', 'kredit' => 'kartu_bank',
            'e_wallet', 'ewallet', 'e-wallet' => 'e_wallet',
            default => '',
        };

        if (! in_array($mapped, self::PAYMENT_METHODS, true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran harus Cash (Tunai) atau Non Cash (Midtrans).',
            ]);
        }

        return $mapped;
    }

    private function finalizeDynamicQrisCharge(Transaksi $transaksi, Pengguna $kasir): Transaksi
    {
        $transaksi->loadMissing('pembayaran');
        $pembayaran = $transaksi->pembayaran instanceof Collection
            ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $transaksi->pembayaran;

        $isMidtransPending = $transaksi->status_transaksi === 'menunggu_pembayaran'
            && $pembayaran !== null
            && in_array((string) $pembayaran->metode_pembayaran, ['qris', 'qris_dinamis', 'kartu_bank', 'e_wallet', 'midtrans', 'non_tunai'], true);

        if ($isMidtransPending && blank($pembayaran->token_snap)) {
            $snap = $this->midtransPaymentService->ensureSnapToken($pembayaran, $transaksi);

            if (($snap['mode'] ?? '') === 'midtrans_error' || ! empty($snap['error'])) {
                $this->midtransPaymentService->cancelDynamicQris(
                    $pembayaran,
                    $transaksi,
                    (int) $kasir->id_pengguna,
                    'Gagal membuat Snap Midtrans'
                );

                throw ValidationException::withMessages([
                    'payment_method' => $snap['error'] ?? 'Gagal menghubungi Midtrans untuk membuat pembayaran.',
                ]);
            }

            $transaksi->refresh();
        }

        return $transaksi;
    }

    private function resolveIdempotencyKey(string $prefix, Pengguna $kasir, ?string $rawKey): ?string
    {
        if (! is_string($rawKey)) {
            return null;
        }

        $trimmed = trim($rawKey);
        if ($trimmed === '') {
            return null;
        }

        $safeKey = preg_replace('/[^A-Za-z0-9._:-]/', '', $trimmed) ?? '';
        if ($safeKey === '') {
            return null;
        }

        return Str::limit($prefix.'-'.$kasir->id_pengguna.'-'.$safeKey, 100, '');
    }

    private function findExistingIdempotentTransaction(string $kunciIdempoten, Pengguna $kasir): ?Transaksi
    {
        $existingPayment = Pembayaran::query()
            ->where('kunci_idempoten', $kunciIdempoten)
            ->with('transaksi')
            ->first();

        if (
            $existingPayment !== null
            && $existingPayment->transaksi !== null
            && (int) $existingPayment->id_pencatat === (int) $kasir->id_pengguna
        ) {
            return $existingPayment->transaksi;
        }

        return null;
    }

    private function generateUniqueKodeTransaksi(string $prefix): string
    {
        return $this->orderNumberService->generateOrderCode($prefix);
    }

    private function generateUniqueInvoiceNumber(): string
    {
        return $this->orderNumberService->generateInvoiceNumber();
    }
}
