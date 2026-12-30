<?php

namespace App\Services;

use App\Models\DetailTransaksiMenu;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuestOrderService
{
    public const SESSION_KEY = 'guest_pending_order';

    public const DRAFT_TTL_MINUTES = 15;

    public function __construct(
        private readonly CustomerContext $context,
        private readonly PricingService $pricingService,
        private readonly AvailabilityService $availabilityService,
        private readonly OnlineSpaceBookingService $bookingService,
        private readonly TableQrService $tableQrService,
    ) {}

    /**
     * Simpan draf pesanan tamu ke dalam session.
     *
     * @param  array<string, mixed>  $draft
     * @return array<string, mixed>
     */
    public function storeDraft(Request $request, array $draft): array
    {
        $payload = array_merge($draft, [
            'saved_at' => now(AvailabilityService::OPERATIONAL_TZ)->toIso8601String(),
        ]);

        $request->session()->put(self::SESSION_KEY, $payload);

        return $payload;
    }

    /**
     * Ambil draf pesanan tamu yang tersimpan di session.
     *
     * @return ?array<string, mixed>
     */
    public function getDraft(Request $request): ?array
    {
        if (! $request->hasSession()) {
            return null;
        }

        $draft = $request->session()->get(self::SESSION_KEY);
        if (! is_array($draft) || ! in_array($draft['type'] ?? null, ['menu', 'space'], true)) {
            return null;
        }

        if (filled($draft['saved_at'] ?? null)) {
            try {
                $savedAt = Carbon::parse((string) $draft['saved_at']);
                if ($savedAt->lte(now(AvailabilityService::OPERATIONAL_TZ)->subMinutes(self::DRAFT_TTL_MINUTES))) {
                    $this->clearDraft($request);

                    return null;
                }
            } catch (\Throwable) {
                $this->clearDraft($request);

                return null;
            }
        }

        return $draft;
    }

    /**
     * Cek apakah ada pesanan tamu yang menunggu login untuk lanjut ke pembayaran.
     */
    public function hasPendingOrder(Request $request): bool
    {
        return $this->getDraft($request) !== null;
    }

    /**
     * Hapus draf pesanan tamu dari session.
     */
    public function clearDraft(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->forget(self::SESSION_KEY);
        }
    }

    /**
     * Ringkasan siap tampil untuk banner di halaman Login & Register.
     *
     * @return ?array<string, mixed>
     */
    public function bannerSummary(Request $request): ?array
    {
        $draft = $this->getDraft($request);
        if ($draft === null) {
            return null;
        }

        $total = (int) ($draft['total_bayar'] ?? 0);

        if ($draft['type'] === 'space') {
            $seatCodes = is_array($draft['seat_codes'] ?? null) ? $draft['seat_codes'] : [];
            $addonNames = collect($draft['detail_menu'] ?? [])
                ->filter(fn (array $row): bool => (int) ($row['subtotal'] ?? 0) > 0)
                ->map(fn (array $row): string => ($row['jumlah'] ?? 1).'x '.($row['nama_item_saat_pesan'] ?? 'Add-on'))
                ->values()
                ->all();

            return [
                'type' => 'space',
                'badge' => 'Booking Ruangan Menunggu Pembayaran',
                'title' => (string) ($draft['room_name'] ?? 'Booking Ruangan'),
                'subtitle' => (string) ($draft['summary_subtitle'] ?? ''),
                'meta' => count($seatCodes) > 0
                    ? 'Kursi: '.implode(', ', $seatCodes).' · '.($draft['participants'] ?? 1).' orang'
                    : (($draft['participants'] ?? 1).' peserta'),
                'items_preview' => $addonNames,
                'total_bayar' => $total,
                'formatted_total' => 'Rp '.number_format($total, 0, ',', '.'),
                'table_locked' => false,
                'locked_table_label' => null,
                'edit_url' => route('guest.order.space', $draft['room_slug'] ?? $draft['room_id']),
            ];
        }

        $itemsPreview = collect($draft['items'] ?? [])
            ->map(function (array $item): string {
                $variant = filled($item['variant'] ?? null) ? ' ('.$item['variant'].')' : '';

                return ((int) ($item['qty'] ?? 1)).'x '.($item['name'] ?? 'Menu').$variant;
            })
            ->values()
            ->all();

        return [
            'type' => 'menu',
            'badge' => 'Pesanan Menu Menunggu Pembayaran',
            'title' => (string) ($draft['summary_title'] ?? 'Pesanan Menu Cafe'),
            'subtitle' => (string) ($draft['summary_subtitle'] ?? ''),
            'meta' => ((int) ($draft['item_count'] ?? 0)).' item dipilih',
            'items_preview' => $itemsPreview,
            'total_bayar' => $total,
            'formatted_total' => 'Rp '.number_format($total, 0, ',', '.'),
            'table_locked' => (bool) ($draft['table_locked'] ?? false),
            'locked_table_label' => $draft['locked_table_label'] ?? null,
            'edit_url' => route('guest.order.menu'),
        ];
    }

    /**
     * Validasi & bangun draf pesanan menu 100% berbasis harga server + proteksi kunci meja QR.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function buildMenuDraft(Request $request, array $validated): array
    {
        $submittedSeat = $validated['seat']
            ?? $validated['table_number']
            ?? $validated['nomor_meja']
            ?? null;

        $submittedServiceType = $validated['service_type']
            ?? (($validated['room_type'] ?? 'cafe') === 'cowork' || ($validated['room_type'] ?? '') === 'private' ? 'cowork' : 'cafe');

        $enforced = $this->tableQrService->enforceTableSelection(
            request: $request,
            submittedLocation: $validated['location'] ?? null,
            submittedTable: is_string($submittedSeat) ? $submittedSeat : null,
            submittedServiceType: $submittedServiceType,
            submittedRoomId: isset($validated['room_id']) ? (int) $validated['room_id'] : null,
        );

        $serviceType = $enforced['service_type'] === 'cowork' ? 'cowork' : 'cafe';
        $location = filled($enforced['location']) ? (string) $enforced['location'] : 'Area Cafe Indoor';
        $seat = filled($enforced['seat']) ? (string) $enforced['seat'] : null;
        $roomId = $enforced['room_id'];

        $ruangan = $this->resolveMenuOrderRoom($serviceType, $roomId, $location, $seat);

        [$resolvedItems, $subtotalMenu, $totalQty] = $this->resolveMenuItemsFromDatabase($validated['items'] ?? []);

        $effectiveSeat = ($serviceType === 'cowork' && $ruangan->jenis_ruangan === 'private')
            ? null
            : $seat;

        $lokasiAntar = $serviceType === 'cowork'
            ? $ruangan->nama_ruangan
            : $location;

        $tableDisplay = $enforced['locked'] && filled($enforced['label'])
            ? (string) $enforced['label']
            : ($effectiveSeat !== null
                ? ($serviceType === 'cafe' ? 'Meja '.$effectiveSeat : 'Kursi '.$effectiveSeat)
                : ($serviceType === 'cowork' ? 'Ruang Private' : 'Area Cafe'));

        return [
            'type' => 'menu',
            'service_type' => $serviceType,
            'room_id' => (int) $ruangan->id_ruangan,
            'room_type' => $serviceType === 'cowork' ? $ruangan->jenis_ruangan : 'cafe',
            'location' => $lokasiAntar,
            'seat' => $effectiveSeat,
            'table_locked' => (bool) $enforced['locked'],
            'locked_table_code' => $enforced['code'],
            'locked_table_label' => $enforced['label'],
            'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
            'items' => $resolvedItems,
            'subtotal' => $subtotalMenu,
            'pajak' => 0,
            'total_bayar' => $subtotalMenu,
            'item_count' => $totalQty,
            'summary_title' => 'Pesanan Menu Pangrango Space',
            'summary_subtitle' => $lokasiAntar.' · '.$tableDisplay,
        ];
    }

    /**
     * Validasi ketersediaan slot & bangun draf booking ruangan 100% berbasis harga server.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function buildSpaceDraft(Request $request, Ruangan $ruangan, array $validated): array
    {
        $dateYmd = (string) $validated['date'];
        $startHour = (int) $validated['start_hour'];
        $durationHours = (int) $validated['duration'];
        $uniqueSeatIds = array_values(array_unique(array_map('intval', $validated['seat_ids'] ?? [])));

        $effectiveParticipants = $ruangan->jenis_ruangan === 'shared'
            ? count($uniqueSeatIds)
            : (int) $validated['participants'];

        $waktuMulaiWib = Carbon::createFromFormat('Y-m-d', $dateYmd, AvailabilityService::OPERATIONAL_TZ)
            ->setTime($startHour, 0, 0);
        $waktuSelesaiWib = $waktuMulaiWib->copy()->addHours($durationHours);

        $this->availabilityService->assertSlotAndSeatsAvailable(
            $ruangan,
            $waktuMulaiWib,
            $waktuSelesaiWib,
            $uniqueSeatIds,
            $effectiveParticipants
        );

        $paketMenuId = isset($validated['paket_menu_id']) && $validated['paket_menu_id'] !== ''
            ? (int) $validated['paket_menu_id']
            : null;
        $bonusId = isset($validated['bonus_id']) && $validated['bonus_id'] !== ''
            ? (int) $validated['bonus_id']
            : null;
        $addons = is_array($validated['addons'] ?? null) ? $validated['addons'] : [];

        $quote = $this->pricingService->calculateQuote(
            ruangan: $ruangan,
            durationHours: $durationHours,
            jumlahOrang: $effectiveParticipants,
            paketMenuId: $paketMenuId,
            addonItems: $addons,
            bonusId: $bonusId,
            poinDigunakan: 0,
            pelanggan: null
        );

        $seatCodes = count($uniqueSeatIds) > 0
            ? KursiRuangan::query()
                ->where('id_ruangan', $ruangan->id_ruangan)
                ->whereIn('id_kursi', $uniqueSeatIds)
                ->orderBy('kode_kursi')
                ->pluck('kode_kursi')
                ->values()
                ->all()
            : [];

        return [
            'type' => 'space',
            'room_id' => (int) $ruangan->id_ruangan,
            'room_slug' => $ruangan->slug,
            'room_name' => $ruangan->nama_ruangan,
            'jenis_ruangan' => $ruangan->jenis_ruangan,
            'date' => $dateYmd,
            'start_hour' => $startHour,
            'duration' => $durationHours,
            'participants' => $effectiveParticipants,
            'seat_ids' => $uniqueSeatIds,
            'seat_codes' => $seatCodes,
            'paket_menu_id' => $paketMenuId,
            'bonus_id' => $bonusId,
            'addons' => $addons,
            'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
            'subtotal_ruangan' => (int) $quote['subtotal_ruangan'],
            'subtotal_menu' => (int) $quote['subtotal_menu'],
            'pajak' => (int) $quote['pajak'],
            'total_bayar' => (int) $quote['total_bayar'],
            'detail_menu' => $quote['detail_menu'],
            'summary_title' => 'Booking '.$ruangan->nama_ruangan,
            'summary_subtitle' => $waktuMulaiWib->format('d M Y').' · '.$waktuMulaiWib->format('H:i').'–'.$waktuSelesaiWib->format('H:i').' WIB ('.$durationHours.' Jam)',
        ];
    }

    /**
     * Konversi draf pesanan tamu di session menjadi Transaksi nyata setelah pelanggan login/daftar.
     */
    public function convertDraftToTransaction(Request $request, Pengguna $pelanggan): ?Transaksi
    {
        $draft = $this->getDraft($request);
        if ($draft === null) {
            return null;
        }

        if ($draft['type'] === 'space') {
            $transaksi = $this->createSpaceTransactionFromDraft($draft, $pelanggan);
            $this->clearDraft($request);

            return $transaksi;
        }

        $transaksi = $this->createMenuTransactionFromDraft($request, $draft, $pelanggan);
        $this->clearDraft($request);

        return $transaksi;
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function createSpaceTransactionFromDraft(array $draft, Pengguna $pelanggan): Transaksi
    {
        $ruangan = Ruangan::query()
            ->where('id_ruangan', (int) ($draft['room_id'] ?? 0))
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->first();

        if ($ruangan === null) {
            throw ValidationException::withMessages([
                'booking' => 'Ruangan yang Anda pilih sedang tidak tersedia. Silakan pilih ruangan lain.',
            ]);
        }

        return $this->bookingService->createBooking(
            pelanggan: $pelanggan,
            ruangan: $ruangan,
            dateYmd: (string) $draft['date'],
            startHour: (int) $draft['start_hour'],
            durationHours: (int) $draft['duration'],
            participants: (int) $draft['participants'],
            seatIds: array_map('intval', $draft['seat_ids'] ?? []),
            paketMenuId: isset($draft['paket_menu_id']) ? (int) $draft['paket_menu_id'] : null,
            addonItems: is_array($draft['addons'] ?? null) ? $draft['addons'] : [],
            bonusId: isset($draft['bonus_id']) ? (int) $draft['bonus_id'] : null,
            poinDigunakan: 0,
            idempotencyKey: 'GUEST-SP-'.$pelanggan->id_pengguna.'-'.Str::uuid()
        );
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function createMenuTransactionFromDraft(Request $request, array $draft, Pengguna $pelanggan): Transaksi
    {
        $enforced = $this->tableQrService->enforceTableSelection(
            request: $request,
            submittedLocation: isset($draft['location']) ? (string) $draft['location'] : null,
            submittedTable: isset($draft['seat']) ? (string) $draft['seat'] : null,
            submittedServiceType: isset($draft['service_type']) ? (string) $draft['service_type'] : 'cafe',
            submittedRoomId: isset($draft['room_id']) ? (int) $draft['room_id'] : null,
        );

        $serviceType = $enforced['service_type'] === 'cowork' ? 'cowork' : 'cafe';
        $location = filled($enforced['location']) ? (string) $enforced['location'] : 'Area Cafe Indoor';
        $seat = filled($enforced['seat']) ? (string) $enforced['seat'] : null;
        $roomId = $enforced['room_id'];

        $ruangan = $this->resolveMenuOrderRoom($serviceType, $roomId, $location, $seat);

        $rawItemInputs = collect($draft['items'] ?? [])
            ->map(fn (array $item): array => [
                'id' => (string) ($item['raw_id'] ?? ($item['id_paket_menu'] ? 'paket-'.$item['id_paket_menu'] : 'menu-'.$item['id_menu'])),
                'qty' => (int) ($item['qty'] ?? 1),
                'variant' => $item['variant'] ?? null,
            ])
            ->values()
            ->all();

        [$resolvedItems, $subtotalMenu] = $this->resolveMenuItemsFromDatabase($rawItemInputs);

        $effectiveSeat = ($serviceType === 'cowork' && $ruangan->jenis_ruangan === 'private')
            ? null
            : $seat;

        $lokasiAntar = $serviceType === 'cowork'
            ? $ruangan->nama_ruangan
            : $location;

        $tableLocked = (bool) ($enforced['locked'] || ($draft['table_locked'] ?? false));
        $lockedCode = $enforced['locked'] ? $enforced['code'] : ($draft['locked_table_code'] ?? null);
        $notes = filled($draft['notes'] ?? null) ? trim((string) $draft['notes']) : null;

        return DB::transaction(function () use (
            $pelanggan,
            $ruangan,
            $serviceType,
            $lokasiAntar,
            $effectiveSeat,
            $tableLocked,
            $lockedCode,
            $notes,
            $resolvedItems,
            $subtotalMenu
        ): Transaksi {
            $aturan = $this->context->activeAturanPoin();
            $this->context->currentPoin($pelanggan);
            $now = now(AvailabilityService::OPERATIONAL_TZ);

            $kode = $this->context->generateUniqueCode('MNU');
            $holdMinutesCfg = PengaturanSistem::nilai('durasi_hold_menit', ['nilai' => 15]);
            $holdMinutes = max(1, (int) ($holdMinutesCfg['nilai'] ?? 15));
            $batasWaktuBayar = $now->copy()->addMinutes($holdMinutes);

            $snapshotItems = array_map(fn (array $item): array => [
                'id_menu' => $item['id_menu'],
                'id_paket_menu' => $item['id_paket_menu'],
                'nama_item_saat_pesan' => $item['nama_item_saat_pesan'],
                'jumlah' => $item['qty'],
                'harga_satuan_saat_pesan' => $item['unit_price'],
                'subtotal' => $item['subtotal'],
                'variant' => $item['variant'],
            ], $resolvedItems);

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => $kode,
                'nomor_invoice' => null,
                'id_pelanggan' => $pelanggan->id_pengguna,
                'id_ruangan' => $ruangan->id_ruangan,
                'id_aturan_poin' => $aturan->id_aturan_poin,
                'sumber_transaksi' => 'online',
                'nama_tamu' => $pelanggan->nama,
                'no_hp_tamu' => $pelanggan->no_hp,
                'email_tamu' => $pelanggan->email,
                'waktu_mulai' => $now,
                'waktu_selesai' => $now->copy()->addHour(),
                'jumlah_orang' => 1,
                'subtotal_ruangan' => 0,
                'subtotal_menu' => $subtotalMenu,
                'poin_digunakan' => 0,
                'nilai_diskon_poin' => 0,
                'pajak' => 0,
                'poin_didapatkan' => 0,
                'total_bayar' => $subtotalMenu,
                'snapshot_harga' => [
                    'tipe_pesanan' => 'menu',
                    'service_type' => $serviceType,
                    'room_type' => $serviceType === 'cowork' ? $ruangan->jenis_ruangan : 'cafe',
                    'lokasi_antar' => $lokasiAntar,
                    'kode_kursi' => $effectiveSeat,
                    'nomor_meja' => $effectiveSeat,
                    'table_locked' => $tableLocked,
                    'locked_table_code' => $lockedCode,
                    'catatan' => $notes,
                    'metode_pembayaran' => 'midtrans',
                    'channel_pembayaran' => 'Midtrans Snap',
                    'penyedia' => 'midtrans',
                    'poin' => [
                        'versi_aturan' => (int) $aturan->versi,
                        'poin_digunakan' => 0,
                        'nilai_rupiah_per_poin' => (int) $aturan->nilai_rupiah_per_poin,
                        'nilai_diskon_poin' => 0,
                    ],
                    'items' => $snapshotItems,
                ],
                'status_transaksi' => 'menunggu_pembayaran',
                'batas_waktu_bayar' => $batasWaktuBayar,
                'jumlah_reschedule' => 0,
                'waktu_setuju_snk' => $now,
            ]);

            foreach ($resolvedItems as $item) {
                DetailTransaksiMenu::query()->create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_menu' => $item['id_menu'],
                    'id_paket_menu' => $item['id_paket_menu'],
                    'id_bonus' => null,
                    'nama_item_saat_pesan' => $item['nama_item_saat_pesan'],
                    'jumlah' => $item['qty'],
                    'jumlah_gratis' => 0,
                    'harga_satuan_saat_pesan' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                    'status_penyajian' => 'menunggu',
                ]);
            }

            Pembayaran::query()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'kode_order' => app(OrderNumberService::class)->generatePaymentOrderId($kode, 'ORD'),
                'penyedia_pembayaran' => 'midtrans',
                'metode_pembayaran' => null,
                'jumlah_dibayar' => $subtotalMenu,
                'mata_uang' => 'IDR',
                'status_pembayaran' => 'menunggu',
                'waktu_bayar' => null,
                'batas_waktu_bayar' => $batasWaktuBayar,
                'kunci_idempoten' => 'idem-'.$kode.'-'.Str::random(8),
                'id_pencatat' => $pelanggan->id_pengguna,
            ]);

            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_sebelumnya' => null,
                'status_sesudahnya' => 'menunggu_pembayaran',
                'id_pelaku' => $pelanggan->id_pengguna,
                'alasan' => 'Pesanan menu dari tamu dilanjutkan ke pembayaran setelah login',
                'waktu_kejadian' => $now,
            ]);

            return $transaksi->load(['ruangan', 'detailMenu', 'pembayaran']);
        });
    }

    private function resolveMenuOrderRoom(string $serviceType, ?int $roomId, string $location, ?string $seat): Ruangan
    {
        if ($serviceType === 'cowork') {
            $ruangan = null;

            if ($roomId !== null && $roomId > 0) {
                $ruangan = Ruangan::query()
                    ->where('id_ruangan', $roomId)
                    ->where('status_aktif', true)
                    ->where('status_persetujuan', 'disetujui')
                    ->first();
            }

            $ruangan ??= Ruangan::query()
                ->where('status_aktif', true)
                ->where('status_persetujuan', 'disetujui')
                ->where('nama_ruangan', $location)
                ->first();

            if ($ruangan === null) {
                throw ValidationException::withMessages([
                    'room_id' => 'Ruangan coworking yang dipilih tidak ditemukan atau sedang tidak aktif.',
                ]);
            }

            if ($ruangan->jenis_ruangan === 'shared' && blank($seat)) {
                throw ValidationException::withMessages([
                    'seat' => 'Silakan pilih nomor kursi terlebih dahulu untuk ruangan Shared.',
                ]);
            }

            return $ruangan;
        }

        $ruangan = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->where('jenis_ruangan', 'shared')
            ->first()
            ?? Ruangan::query()->first();

        if ($ruangan === null) {
            throw ValidationException::withMessages([
                'location' => 'Data ruangan belum tersedia di database.',
            ]);
        }

        return $ruangan;
    }

    /**
     * Resolusi item menu/paket dan hitung harga 100% dari database.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{0: array<int, array<string, mixed>>, 1: int, 2: int}
     */
    private function resolveMenuItemsFromDatabase(array $items): array
    {
        $resolvedItems = [];
        $subtotalMenu = 0;
        $totalQty = 0;

        foreach ($items as $entry) {
            $rawId = trim((string) ($entry['id'] ?? ''));
            $qty = max(0, (int) ($entry['qty'] ?? 0));
            $variant = filled($entry['variant'] ?? null)
                ? Str::limit(trim((string) $entry['variant']), 100, '')
                : null;

            if ($rawId === '' || $qty <= 0) {
                continue;
            }

            if (Str::startsWith($rawId, 'paket-')) {
                $paketId = (int) Str::after($rawId, 'paket-');
                $paket = PaketMenu::query()
                    ->where('id_paket_menu', $paketId)
                    ->where('status_tersedia', true)
                    ->where('status_persetujuan', 'disetujui')
                    ->first();

                if ($paket === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu paket menu yang dipilih sedang tidak tersedia.',
                    ]);
                }

                $harga = (int) ($paket->harga_promo ?? $paket->harga ?? 0);
                $lineSubtotal = $harga * $qty;
                $subtotalMenu += $lineSubtotal;
                $totalQty += $qty;

                $displayName = $variant !== null
                    ? $paket->nama_paket.' ('.$variant.')'
                    : $paket->nama_paket;

                $resolvedItems[] = [
                    'raw_id' => 'paket-'.$paket->id_paket_menu,
                    'id_menu' => null,
                    'id_paket_menu' => (int) $paket->id_paket_menu,
                    'name' => $paket->nama_paket,
                    'nama_item_saat_pesan' => $displayName,
                    'variant' => $variant,
                    'qty' => $qty,
                    'unit_price' => $harga,
                    'subtotal' => $lineSubtotal,
                ];
            } else {
                $menuId = (int) (Str::startsWith($rawId, 'menu-') ? Str::after($rawId, 'menu-') : $rawId);
                $menu = Menu::query()
                    ->where('id_menu', $menuId)
                    ->where('status_tersedia', true)
                    ->where('status_persetujuan', 'disetujui')
                    ->first();

                if ($menu === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu item menu yang dipilih sedang tidak tersedia.',
                    ]);
                }

                $harga = (int) ($menu->harga_promo ?? $menu->harga ?? 0);
                $lineSubtotal = $harga * $qty;
                $subtotalMenu += $lineSubtotal;
                $totalQty += $qty;

                $displayName = $variant !== null
                    ? $menu->nama_menu.' ('.$variant.')'
                    : $menu->nama_menu;

                $resolvedItems[] = [
                    'raw_id' => 'menu-'.$menu->id_menu,
                    'id_menu' => (int) $menu->id_menu,
                    'id_paket_menu' => null,
                    'name' => $menu->nama_menu,
                    'nama_item_saat_pesan' => $displayName,
                    'variant' => $variant,
                    'qty' => $qty,
                    'unit_price' => $harga,
                    'subtotal' => $lineSubtotal,
                ];
            }
        }

        if (empty($resolvedItems)) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal 1 menu yang tersedia sebelum melanjutkan ke pembayaran.',
            ]);
        }

        return [$resolvedItems, $subtotalMenu, $totalQty];
    }
}
