<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use App\Services\AutoCheckoutService;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use App\Services\KasirPosService;
use App\Services\MidtransPaymentService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class KasirController extends Controller
{
    public const MENU_CART_SESSION_KEY = 'kasir_menu_cart';

    public function __construct(
        private readonly KasirPosService $posService,
        private readonly AvailabilityService $availabilityService,
        private readonly PricingService $pricingService,
        private readonly CustomerContext $customerContext,
        private readonly AutoCheckoutService $autoCheckout,
        private readonly MidtransPaymentService $midtransPayment,
    ) {}

    public function menu(Request $request): View|RedirectResponse
    {
        $requestedCategory = is_string($request->query('kategori'))
            ? trim((string) $request->query('kategori'))
            : 'semua';

        if (in_array($requestedCategory, ['sewa-ruang', 'shared-space', 'private-space'], true)) {
            return redirect()->route('kasir.rooms');
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        [$categories, $catalogItems, $seenSlugs] = $this->buildMenuCatalog();
        $initialCategory = isset($seenSlugs[$requestedCategory]) ? $requestedCategory : 'semua';

        $draftCart = $this->readMenuCartDraft($request);
        $nextTrxNumber = ((int) (Transaksi::query()->max('id_transaksi') ?? 0)) + 1;
        $nextOrderCode = '#KSR-'.str_pad((string) $nextTrxNumber, 4, '0', STR_PAD_LEFT);

        return view('kasir.menu', [
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'kasirDate' => $now->translatedFormat('l, j F Y').' · Jl. Pinus Tinggi No. 27, Bogor',
            'categories' => $categories,
            'catalogItems' => $catalogItems,
            'initialCategory' => $initialCategory,
            'initialCart' => $draftCart,
            'nextOrderCode' => $nextOrderCode,
            'persenPajak' => $this->persenPajak(),
        ]);
    }

    public function saveMenuCheckoutDraft(Request $request): JsonResponse|RedirectResponse
    {
        $rawItems = $request->input('items');
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            $rawItems = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($rawItems)) {
            $message = 'Format keranjang menu tidak valid.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return redirect()->route('kasir.menu')->with('warning', $message);
        }

        $resolved = $this->posService->resolveMenuCartItems($rawItems);
        if (empty($resolved['items'])) {
            $message = 'Pilih minimal 1 menu atau paket sebelum lanjut ke halaman checkout.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return redirect()->route('kasir.menu')->with('warning', $message);
        }

        $compactCart = collect($resolved['items'])
            ->map(fn (array $row): array => [
                'id' => $row['key'],
                'qty' => (int) $row['jumlah'],
            ])
            ->values()
            ->all();

        $request->session()->put(self::MENU_CART_SESSION_KEY, $compactCart);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect_url' => route('kasir.menu.checkout'),
                'items_count' => count($compactCart),
                'subtotal' => $resolved['subtotal_menu'],
            ]);
        }

        return redirect()->route('kasir.menu.checkout');
    }

    public function menuCheckout(Request $request): View|RedirectResponse
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $draftCart = $this->readMenuCartDraft($request);
        $resolved = $this->posService->resolveMenuCartItems($draftCart);

        if (empty($resolved['items'])) {
            return redirect()
                ->route('kasir.menu')
                ->with('warning', 'Keranjang pesanan menu masih kosong. Pilih menu terlebih dahulu sebelum checkout.');
        }

        $ruangans = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with(['kursi' => fn ($q) => $q->where('status_aktif', true)->orderBy('kode_kursi')])
            ->orderBy('id_ruangan')
            ->get();

        $coworkRooms = $ruangans->map(fn (Ruangan $r): array => [
            'id' => (int) $r->id_ruangan,
            'name' => (string) $r->nama_ruangan,
            'jenis_ruangan' => (string) $r->jenis_ruangan,
            'seats' => $r->jenis_ruangan === 'shared'
                ? $r->kursi->pluck('kode_kursi')->values()->all()
                : [],
        ])->values()->all();

        $cafeTables = array_merge(
            collect(range(1, 7))->map(fn (int $n): string => 'IN-'.str_pad((string) $n, 2, '0', STR_PAD_LEFT))->all(),
            collect(range(1, 3))->map(fn (int $n): string => 'OUT-'.str_pad((string) $n, 2, '0', STR_PAD_LEFT))->all(),
        );
        $aturanPoin = $this->customerContext->activeAturanPoin();

        return view('kasir.menu-checkout', [
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'kasirDate' => $now->translatedFormat('l, j F Y').' · Jl. Pinus Tinggi No. 27, Bogor',
            'cartItems' => $resolved['items'],
            'subtotalMenu' => $resolved['subtotal_menu'],
            'persenPajak' => $this->persenPajak(),
            'cafeTables' => $cafeTables,
            'coworkRooms' => $coworkRooms,
            'initialMembers' => [],
            'pointConfig' => [
                'rupiah_per_point' => max(1, (int) $aturanPoin->nilai_rupiah_per_poin),
                'min_redeem' => (int) $aturanPoin->minimal_tukar_poin,
                'max_discount_pct' => (int) $aturanPoin->maksimal_persen_potong,
                'nominal_per_point' => max(1, (int) $aturanPoin->nominal_per_poin),
                'points_per_step' => max(1, (int) $aturanPoin->poin_diperoleh),
            ],
        ]);
    }

    public function storeMenuOrder(Request $request): JsonResponse|RedirectResponse
    {
        $rawItems = $request->input('items');
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            $rawItems = is_array($decoded) ? $decoded : [];
        }
        if ($rawItems === null) {
            $rawItems = $this->readMenuCartDraft($request);
        }

        $payload = [
            'items' => is_array($rawItems) ? $rawItems : [],
            'service_type' => is_string($request->input('service_type')) ? $request->input('service_type') : 'cafe',
            'cafe_zone' => is_string($request->input('cafe_zone')) ? strtolower(trim($request->input('cafe_zone'))) : '',
            'room_id' => $this->parseOptionalInt($request->input('room_id')),
            'nomor_meja' => is_string($request->input('nomor_meja')) ? $request->input('nomor_meja') : '',
            'seat_code' => is_string($request->input('seat_code')) ? $request->input('seat_code') : '',
            'member_id' => $this->parseOptionalInt($request->input('member_id')),
            'nama_tamu' => is_string($request->input('nama_tamu')) ? $request->input('nama_tamu') : '',
            'no_hp_tamu' => is_string($request->input('no_hp_tamu')) ? $request->input('no_hp_tamu') : '',
            'email_tamu' => is_string($request->input('email_tamu')) ? $request->input('email_tamu') : '',
            'poin_digunakan' => $this->parseRupiahInteger($request->input('poin_digunakan')) ?? 0,
            'payment_method' => is_string($request->input('payment_method')) ? $request->input('payment_method') : '',
            'uang_diterima' => $this->parseRupiahInteger($request->input('uang_diterima')),
            'catatan' => is_string($request->input('catatan')) ? $request->input('catatan') : '',
        ];

        $validator = validator($payload, [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'service_type' => ['required', 'in:cafe,cowork,takeaway'],
            'cafe_zone' => ['nullable', 'in:indoor,outdoor'],
            'room_id' => ['nullable', 'integer'],
            'nomor_meja' => ['nullable', 'string', 'max:30'],
            'seat_code' => ['nullable', 'string', 'max:30'],
            'member_id' => ['nullable', 'integer'],
            'nama_tamu' => ['nullable', 'string', 'max:150'],
            'no_hp_tamu' => ['nullable', 'string', 'max:30'],
            'email_tamu' => ['nullable', 'email', 'max:255'],
            'poin_digunakan' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['required', 'string', 'max:30'],
            'uang_diterima' => ['nullable', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'items.required' => 'Keranjang pesanan menu masih kosong.',
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        try {
            /** @var Pengguna $kasir */
            $kasir = $request->user();
            $idempotencyKey = $this->extractIdempotencyKey($request);
            $transaksi = $this->posService->createMenuOrder($kasir, $payload, $idempotencyKey);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => collect($e->errors())->flatten()->first() ?: 'Validasi pesanan menu gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }

        $request->session()->forget(self::MENU_CART_SESSION_KEY);

        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];
        $autoPrintReceiptUrl = route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]);
        $latestPayment = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $transaksi->pembayaran;

        $isPendingMidtrans = $transaksi->status_transaksi === 'menunggu_pembayaran'
            && in_array((string) ($latestPayment?->metode_pembayaran ?? ''), ['midtrans', 'non_tunai', 'qris', 'qris_dinamis', 'kartu_bank', 'e_wallet'], true);

        if ($isPendingMidtrans) {
            $isProduction = (bool) config('services.midtrans.is_production', false);
            $snapJsUrl = $isProduction
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js';

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'requires_midtrans_payment' => true,
                    'message' => "Transaksi {$transaksi->kode_transaksi} dibuat. Silakan selesaikan pembayaran via Midtrans.",
                    'id_transaksi' => (int) $transaksi->id_transaksi,
                    'kode_transaksi' => (string) $transaksi->kode_transaksi,
                    'status_transaksi' => (string) $transaksi->status_transaksi,
                    'total_bayar' => (int) $transaksi->total_bayar,
                    'snap' => [
                        'mode' => $this->midtransPayment->isSimulatorMode() ? 'simulator' : 'midtrans',
                        'token_snap' => $latestPayment?->token_snap,
                        'client_key' => config('services.midtrans.client_key'),
                        'snap_js_url' => $snapJsUrl,
                    ],
                    'status_url' => route('kasir.pay.sync', ['transaksi' => $transaksi]),
                    'simulate_url' => ! $isProduction
                        ? route('kasir.pay.simulate', ['transaksi' => $transaksi])
                        : null,
                    'cancel_url' => route('kasir.pay.cancel', ['transaksi' => $transaksi]),
                    'pay_url' => route('kasir.pay', ['transaksi' => $transaksi, 'auto_pay' => 1]),
                    'receipt_url' => $autoPrintReceiptUrl,
                    'auto_print' => false,
                ], 201);
            }

            return redirect()
                ->route('kasir.pay', ['transaksi' => $transaksi, 'auto_pay' => 1])
                ->with('success', "Transaksi {$transaksi->kode_transaksi} dibuat. Silakan selesaikan pembayaran Non Cash melalui Midtrans.");
        }

        $this->armOneTimeReceiptAlert($request, $transaksi);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'requires_qris_display' => false,
                'message' => "Transaksi menu {$transaksi->kode_transaksi} berhasil disimpan dan dibayar lunas.",
                'id_transaksi' => (int) $transaksi->id_transaksi,
                'order_number' => $transaksi->orderNumber(),
                'kode_transaksi' => (string) $transaksi->kode_transaksi,
                'nomor_invoice' => (string) $transaksi->nomor_invoice,
                'total_bayar' => (int) $transaksi->total_bayar,
                'kembalian' => (int) ($snapshot['kembalian'] ?? 0),
                'poin_didapatkan' => (int) $transaksi->poin_didapatkan,
                'receipt_url' => $autoPrintReceiptUrl,
                'auto_print' => true,
            ], 201);
        }

        return redirect()
            ->route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1])
            ->with('auto_print_receipt', true)
            ->with('success', "Transaksi menu {$transaksi->kode_transaksi} berhasil dicatat dan lunas!");
    }

    public function rooms(Request $request): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');
        $todayYmd = $now->toDateString();

        $ruanganModels = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with([
                'tarif' => fn ($q) => $q->whereNull('berlaku_sampai'),
                'fasilitas',
                'menuBonus' => fn ($q) => $q->where('status_aktif', true)->with('menu'),
            ])
            ->withCount([
                'kursi as kursi_aktif_count' => fn ($q) => $q->where('status_aktif', true),
            ])
            ->orderBy('id_ruangan')
            ->get();

        $rooms = $ruanganModels->map(function (Ruangan $r): array {
            $rates = $r->tarif->keyBy('nama_paket');
            $perJam = (int) (($rates->get('per_jam') ?? $r->tarif->first())?->harga_tarif ?? $r->harga_ruangan ?? 0);
            $sesi4 = $rates->get('sesi_4_jam') ? (int) $rates->get('sesi_4_jam')->harga_tarif : null;
            $seharian8 = $rates->get('seharian_8_jam') ? (int) $rates->get('seharian_8_jam')->harga_tarif : null;

            $isPrivate = Str::lower((string) $r->jenis_ruangan) === 'private';
            $effectiveCapacity = $isPrivate
                ? max(1, (int) $r->kapasitas)
                : max(1, (int) ($r->kursi_aktif_count ?: $r->kapasitas));

            $bonusOptions = $r->menuBonus
                ->filter(fn (MenuBonusRuangan $b) => $b->menu !== null && $b->jumlah_bonus > 0)
                ->map(fn (MenuBonusRuangan $b): array => [
                    'id' => (int) $b->id_bonus,
                    'name' => (string) $b->menu->nama_menu,
                    'qty_unit' => (int) $b->jumlah_bonus,
                    'label' => $isPrivate
                        ? "{$b->menu->nama_menu} ({$b->jumlah_bonus}x/ruangan · Gratis)"
                        : "{$b->menu->nama_menu} ({$b->jumlah_bonus}x/kursi · Gratis)",
                ])
                ->values()
                ->all();

            $fallbackRel = $isPrivate ? 'images/private.jpg' : 'images/share.jpg';

            return [
                'id' => (int) $r->id_ruangan,
                'slug' => (string) $r->slug,
                'name' => (string) $r->nama_ruangan,
                'jenis_ruangan' => $isPrivate ? 'private' : 'shared',
                'type_label' => $isPrivate ? 'Private Room' : 'Shared Workspace',
                'capacity' => $effectiveCapacity,
                'capacity_label' => $isPrivate ? "Maks {$effectiveCapacity} orang" : "{$effectiveCapacity} kursi aktif",
                'description' => (string) ($r->deskripsi ?: 'Ruangan coworking nyaman di Pangrango Space.'),
                'facilities' => $r->fasilitas->pluck('nama_fasilitas')->values()->all(),
                'rates' => [
                    'per_jam' => $perJam,
                    'sesi_4_jam' => $sesi4,
                    'seharian_8_jam' => $seharian8,
                ],
                'bonus_options' => $bonusOptions,
                'image' => $this->resolveImageUrl($r->foto_ruangan, $fallbackRel),
                'fallback' => asset($fallbackRel),
                'availability_url' => route('kasir.rooms.availability', $r),
            ];
        })->values()->all();

        $addonMenus = Menu::query()
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('nama_menu')
            ->get()
            ->map(fn (Menu $m): array => [
                'id' => (int) $m->id_menu,
                'name' => (string) $m->nama_menu,
                'price' => ($m->harga_promo && $m->harga_promo > 0 && $m->harga_promo < $m->harga)
                    ? (int) $m->harga_promo
                    : (int) ($m->harga ?? 0),
            ])
            ->values()
            ->all();

        $fnbPackages = PaketMenu::query()
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_paket_menu')
            ->get()
            ->map(fn (PaketMenu $p): array => [
                'id' => (int) $p->id_paket_menu,
                'name' => (string) $p->nama_paket,
                'price' => ($p->harga_promo && $p->harga_promo > 0 && $p->harga_promo < $p->harga)
                    ? (int) $p->harga_promo
                    : (int) ($p->harga ?? 0),
            ])
            ->values()
            ->all();

        $initialAvailability = null;
        $selectedRoomId = $this->parseOptionalInt($request->query('ruangan'));
        $firstRoom = $selectedRoomId !== null
            ? $ruanganModels->firstWhere('id_ruangan', $selectedRoomId) ?? $ruanganModels->first()
            : $ruanganModels->first();

        if ($firstRoom !== null) {
            $initialAvailability = $this->availabilityService->getDailyAvailability(
                ruangan: $firstRoom,
                dateYmd: $todayYmd,
                allowCurrentHour: true
            );
            if (collect($initialAvailability['time_slots'])->every(fn (array $s): bool => $s['reserved'])) {
                $initialAvailability = $this->availabilityService->getDailyAvailability(
                    ruangan: $firstRoom,
                    dateYmd: $now->copy()->addDay()->toDateString(),
                    allowCurrentHour: true
                );
            }
        }

        $aturanPoin = $this->customerContext->activeAturanPoin();

        return view('kasir.rooms', [
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'kasirDate' => $now->translatedFormat('l, j F Y').' · Jl. Pinus Tinggi No. 27, Bogor',
            'rooms' => $rooms,
            'initialRoomId' => $firstRoom?->id_ruangan,
            'initialAvailability' => $initialAvailability,
            'addonMenus' => $addonMenus,
            'fnbPackages' => $fnbPackages,
            'initialMembers' => [],
            'persenPajak' => $this->persenPajak(),
            'todayYmd' => $todayYmd,
            'pointConfig' => [
                'rupiah_per_point' => max(1, (int) $aturanPoin->nilai_rupiah_per_poin),
                'min_redeem' => (int) $aturanPoin->minimal_tukar_poin,
                'max_discount_pct' => (int) $aturanPoin->maksimal_persen_potong,
                'nominal_per_point' => max(1, (int) $aturanPoin->nominal_per_poin),
                'points_per_step' => max(1, (int) $aturanPoin->poin_diperoleh),
            ],
        ]);
    }

    public function roomAvailability(Request $request, Ruangan $ruangan): JsonResponse
    {
        if (! $ruangan->status_aktif || $ruangan->status_persetujuan !== 'disetujui') {
            return response()->json([
                'ok' => false,
                'message' => 'Ruangan sedang tidak aktif atau belum disetujui.',
            ], 404);
        }

        $dateRaw = $request->query('date');
        $date = is_string($dateRaw) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($dateRaw)) === 1
            ? trim($dateRaw)
            : now(AvailabilityService::OPERATIONAL_TZ)->toDateString();

        $startHour = $this->parseOptionalInt($request->query('start_hour'));
        $duration = max(1, min(8, $this->parseOptionalInt($request->query('duration')) ?? 1));

        $availability = $this->availabilityService->getDailyAvailability(
            ruangan: $ruangan,
            dateYmd: $date,
            startHour: $startHour,
            durationHours: $duration,
            allowCurrentHour: true
        );

        $quote = null;
        $quoteError = null;
        try {
            $participants = max(1, $this->parseOptionalInt($request->query('participants')) ?? 1);
            $paketMenuId = $this->parseOptionalInt($request->query('paket_menu_id'));
            $bonusId = $this->parseOptionalInt($request->query('bonus_id'));
            $poinDigunakan = max(0, $this->parseRupiahInteger($request->query('poin_digunakan')) ?? 0);

            $memberId = $this->parseOptionalInt($request->query('member_id'));
            $member = null;
            if ($memberId !== null) {
                $member = Pengguna::query()
                    ->where('id_pengguna', $memberId)
                    ->where('peran', Pengguna::PERAN_PELANGGAN)
                    ->where('status_aktif', true)
                    ->where('status_persetujuan', Pengguna::PERSETUJUAN_DISETUJUI)
                    ->first();
            }

            $rawAddons = $request->query('addons', []);
            $addons = is_array($rawAddons) ? $rawAddons : [];

            $quote = $this->pricingService->calculateQuote(
                ruangan: $ruangan,
                durationHours: $duration,
                jumlahOrang: $participants,
                paketMenuId: $paketMenuId,
                addonItems: $addons,
                bonusId: $bonusId,
                poinDigunakan: $member !== null ? $poinDigunakan : 0,
                pelanggan: $member
            );
        } catch (ValidationException $e) {
            $quoteError = collect($e->errors())->flatten()->first();
        }

        return response()->json([
            'ok' => true,
            'availability' => $availability,
            'quote' => $quote,
            'quote_error' => $quoteError,
        ]);
    }

    public function storeRoomOrder(Request $request): JsonResponse|RedirectResponse
    {
        $rawSeatIds = $request->input('seat_ids', []);
        if (is_string($rawSeatIds)) {
            $decoded = json_decode($rawSeatIds, true);
            $rawSeatIds = is_array($decoded) ? $decoded : [];
        }

        $rawAddons = $request->input('addons', []);
        if (is_string($rawAddons)) {
            $decoded = json_decode($rawAddons, true);
            $rawAddons = is_array($decoded) ? $decoded : [];
        }

        $payload = [
            'ruangan_id' => $this->parseOptionalInt($request->input('ruangan_id')),
            'date' => is_string($request->input('date')) ? trim($request->input('date')) : '',
            'start_hour' => $this->parseOptionalInt($request->input('start_hour')),
            'duration' => $this->parseOptionalInt($request->input('duration')) ?? 1,
            'participants' => $this->parseOptionalInt($request->input('participants')) ?? 1,
            'seat_ids' => is_array($rawSeatIds) ? $rawSeatIds : [],
            'paket_menu_id' => $this->parseOptionalInt($request->input('paket_menu_id')),
            'bonus_id' => $this->parseOptionalInt($request->input('bonus_id')),
            'addons' => is_array($rawAddons) ? $rawAddons : [],
            'member_id' => $this->parseOptionalInt($request->input('member_id')),
            'nama_tamu' => is_string($request->input('nama_tamu')) ? trim($request->input('nama_tamu')) : '',
            'no_hp_tamu' => is_string($request->input('no_hp_tamu')) ? trim($request->input('no_hp_tamu')) : '',
            'email_tamu' => is_string($request->input('email_tamu')) ? trim($request->input('email_tamu')) : '',
            'poin_digunakan' => $this->parseRupiahInteger($request->input('poin_digunakan')) ?? 0,
            'payment_method' => is_string($request->input('payment_method')) ? trim($request->input('payment_method')) : '',
            'uang_diterima' => $this->parseRupiahInteger($request->input('uang_diterima')),
            'direct_checkin' => filter_var($request->input('direct_checkin', false), FILTER_VALIDATE_BOOLEAN),
            'catatan' => is_string($request->input('catatan')) ? trim($request->input('catatan')) : '',
        ];

        $validator = validator($payload, [
            'ruangan_id' => ['required', 'integer', 'exists:ruangan,id_ruangan'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'duration' => ['required', 'integer', 'between:1,8'],
            'participants' => ['required', 'integer', 'min:1', 'max:100'],
            'seat_ids' => ['nullable', 'array'],
            'seat_ids.*' => ['integer', 'min:1'],
            'paket_menu_id' => ['nullable', 'integer'],
            'bonus_id' => ['nullable', 'integer'],
            'addons' => ['nullable', 'array'],
            'addons.*.id_menu' => ['required_with:addons', 'integer', 'min:1'],
            'addons.*.qty' => ['required_with:addons', 'integer', 'min:1', 'max:99'],
            'member_id' => ['nullable', 'integer'],
            'nama_tamu' => ['nullable', 'string', 'max:150'],
            'no_hp_tamu' => ['nullable', 'string', 'max:30'],
            'email_tamu' => ['nullable', 'email', 'max:255'],
            'poin_digunakan' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['required', 'string', 'max:30'],
            'uang_diterima' => ['nullable', 'integer', 'min:0'],
            'direct_checkin' => ['boolean'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'ruangan_id.required' => 'Pilih ruangan terlebih dahulu.',
            'date.required' => 'Tanggal booking wajib diisi.',
            'start_hour.required' => 'Jam mulai wajib dipilih.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        try {
            /** @var Pengguna $kasir */
            $kasir = $request->user();
            $idempotencyKey = $this->extractIdempotencyKey($request);
            $transaksi = $this->posService->createRoomOrder($kasir, $payload, $idempotencyKey);
        } catch (ConflictHttpException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $e->getMessage(),
                ], 409);
            }

            return back()->withErrors(['booking' => $e->getMessage()])->withInput();
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => collect($e->errors())->flatten()->first() ?: 'Validasi pemesanan ruangan gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }

        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];
        $autoPrintReceiptUrl = route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]);
        $latestPayment = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $transaksi->pembayaran;

        $isPendingMidtrans = $transaksi->status_transaksi === 'menunggu_pembayaran'
            && in_array((string) ($latestPayment?->metode_pembayaran ?? ''), ['midtrans', 'non_tunai', 'qris', 'qris_dinamis', 'kartu_bank', 'e_wallet'], true);

        if ($isPendingMidtrans) {
            $isProduction = (bool) config('services.midtrans.is_production', false);
            $snapJsUrl = $isProduction
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js';

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'requires_midtrans_payment' => true,
                    'message' => "Transaksi {$transaksi->kode_transaksi} dibuat. Silakan selesaikan pembayaran via Midtrans.",
                    'id_transaksi' => (int) $transaksi->id_transaksi,
                    'kode_transaksi' => (string) $transaksi->kode_transaksi,
                    'status_transaksi' => (string) $transaksi->status_transaksi,
                    'total_bayar' => (int) $transaksi->total_bayar,
                    'snap' => [
                        'mode' => $this->midtransPayment->isSimulatorMode() ? 'simulator' : 'midtrans',
                        'token_snap' => $latestPayment?->token_snap,
                        'client_key' => config('services.midtrans.client_key'),
                        'snap_js_url' => $snapJsUrl,
                    ],
                    'status_url' => route('kasir.pay.sync', ['transaksi' => $transaksi]),
                    'simulate_url' => ! $isProduction
                        ? route('kasir.pay.simulate', ['transaksi' => $transaksi])
                        : null,
                    'cancel_url' => route('kasir.pay.cancel', ['transaksi' => $transaksi]),
                    'pay_url' => route('kasir.pay', ['transaksi' => $transaksi, 'auto_pay' => 1]),
                    'receipt_url' => $autoPrintReceiptUrl,
                    'auto_print' => false,
                ], 201);
            }

            return redirect()
                ->route('kasir.pay', ['transaksi' => $transaksi, 'auto_pay' => 1])
                ->with('success', "Transaksi {$transaksi->kode_transaksi} dibuat. Silakan selesaikan pembayaran Non Cash melalui Midtrans.");
        }

        if ($request->expectsJson()) {
            $this->armOneTimeReceiptAlert($request, $transaksi);

            return response()->json([
                'ok' => true,
                'requires_qris_display' => false,
                'message' => "Booking ruangan {$transaksi->kode_transaksi} berhasil dicatat dan dibayar lunas.",
                'id_transaksi' => (int) $transaksi->id_transaksi,
                'order_number' => $transaksi->orderNumber(),
                'kode_transaksi' => (string) $transaksi->kode_transaksi,
                'nomor_invoice' => (string) $transaksi->nomor_invoice,
                'status_transaksi' => (string) $transaksi->status_transaksi,
                'total_bayar' => (int) $transaksi->total_bayar,
                'kembalian' => (int) ($snapshot['kembalian'] ?? 0),
                'poin_didapatkan' => (int) $transaksi->poin_didapatkan,
                'receipt_url' => $autoPrintReceiptUrl,
                'auto_print' => true,
            ], 201);
        }

        $this->armOneTimeReceiptAlert($request, $transaksi);

        return redirect()
            ->route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1])
            ->with('auto_print_receipt', true)
            ->with('success', "Booking ruangan {$transaksi->kode_transaksi} berhasil dicatat!");
    }

    private function armOneTimeReceiptAlert(Request $request, Transaksi $transaksi): void
    {
        $shownKey = 'kasir_receipt_alert_shown_'.$transaksi->id_transaksi;
        if (! $request->session()->has($shownKey)) {
            $request->session()->put('kasir_receipt_alert_pending_'.$transaksi->id_transaksi, true);
        }
    }

    private function consumeOneTimeReceiptAlert(Request $request, Transaksi $transaksi, bool $triggerFromRequest): bool
    {
        $pendingKey = 'kasir_receipt_alert_pending_'.$transaksi->id_transaksi;
        $shownKey = 'kasir_receipt_alert_shown_'.$transaksi->id_transaksi;

        $pending = (bool) $request->session()->pull($pendingKey, false);
        if (! $pending || $request->session()->has($shownKey)) {
            return false;
        }

        $request->session()->put($shownKey, true);

        return true;
    }

    public function receipt(Request $request, Transaksi $transaksi): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');
        $sessionAutoPrint = (bool) $request->session()->pull('auto_print_receipt', false);
        $autoPrint = $request->boolean('autoprint') || $sessionAutoPrint;
        $showPrintedAlert = $this->consumeOneTimeReceiptAlert($request, $transaksi, $autoPrint);

        $transaksi->load([
            'pelanggan',
            'kasirPencatat',
            'ruangan',
            'detailKursi.kursi',
            'detailMenu',
            'pembayaran',
            'checkInOut',
        ]);

        $payment = $transaksi->pembayaran
            ->sortByDesc(fn (Pembayaran $p) => ($p->waktu_bayar ?? $p->tanggal_dibuat)?->timestamp ?? 0)
            ->first();

        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];
        $seatCodes = $this->extractSeatCodes($transaksi);
        $mulai = $transaksi->waktu_mulai?->copy()->timezone($tz)->locale('id');
        $selesai = $transaksi->waktu_selesai?->copy()->timezone($tz)->locale('id');
        $dibuat = $transaksi->tanggal_dibuat?->copy()->timezone($tz)->locale('id');

        return view('kasir.receipt', [
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'transaksi' => $transaksi,
            'payment' => $payment,
            'paymentMethodLabel' => $this->formatPaymentMethod($payment, $transaksi),
            'locationLabel' => $this->formatLocation($transaksi),
            'statusLabel' => $this->resolveTransactionStatus($transaksi),
            'seatCodes' => $seatCodes,
            'isRoomOrder' => (int) $transaksi->subtotal_ruangan > 0,
            'scheduleLabel' => ($mulai && $selesai)
                ? $mulai->translatedFormat('d M Y').', '.$mulai->format('H:i').' – '.$selesai->format('H:i').' WIB'
                : '-',
            'createdLabel' => $dibuat ? $dibuat->translatedFormat('d M Y, H:i').' WIB' : '-',
            'cashReceived' => isset($snapshot['uang_diterima']) ? (int) $snapshot['uang_diterima'] : null,
            'cashChange' => isset($snapshot['kembalian']) ? (int) $snapshot['kembalian'] : 0,
            'notes' => $snapshot['catatan'] ?? null,
            'autoPrint' => $autoPrint,
            'showPrintedAlert' => $showPrintedAlert,
        ]);
    }

    public function searchMembers(Request $request): JsonResponse
    {
        $query = is_string($request->query('q')) ? trim((string) $request->query('q')) : '';

        return response()->json([
            'ok' => true,
            'min_chars' => 2,
            'members' => $this->posService->searchMembers($query),
        ]);
    }

    private function extractIdempotencyKey(Request $request): ?string
    {
        $header = $request->header('Idempotency-Key');
        if (is_string($header) && trim($header) !== '') {
            return trim($header);
        }

        $bodyKey = $request->input('idempotency_key');
        if (is_string($bodyKey) && trim($bodyKey) !== '') {
            return trim($bodyKey);
        }

        return null;
    }

    public function transactions(Request $request): View
    {
        $this->autoCheckout->syncIfDue();

        $tz = AvailabilityService::OPERATIONAL_TZ;
        $now = Carbon::now($tz)->locale('id');

        $rawDate = $request->query('tanggal');
        $selectedDate = is_string($rawDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($rawDate)) === 1
            ? trim($rawDate)
            : $now->toDateString();

        try {
            $shiftDay = Carbon::createFromFormat('Y-m-d', $selectedDate, $tz)->locale('id');
        } catch (\Throwable) {
            $shiftDay = $now->copy();
            $selectedDate = $shiftDay->toDateString();
        }

        $rawShift = is_string($request->query('shift')) ? strtolower(trim((string) $request->query('shift'))) : '';
        $selectedShift = in_array($rawShift, ['pagi', 'sore', 'semua'], true) ? $rawShift : 'semua';

        [$rangeStart, $rangeEnd, $shiftLabel] = match ($selectedShift) {
            'pagi' => [
                $shiftDay->copy()->startOfDay(),
                $shiftDay->copy()->setTime(15, 59, 59),
                'Shift Pagi (00:00–15:59 WIB)',
            ],
            'sore' => [
                $shiftDay->copy()->setTime(16, 0, 0),
                $shiftDay->copy()->endOfDay(),
                'Shift Sore (16:00–23:59 WIB)',
            ],
            default => [
                $shiftDay->copy()->startOfDay(),
                $shiftDay->copy()->endOfDay(),
                'Semua Shift',
            ],
        };

        $baseShiftQuery = Transaksi::query()
            ->whereBetween('tanggal_dibuat', [$rangeStart, $rangeEnd]);

        $trxModels = (clone $baseShiftQuery)
            ->with([
                'pelanggan',
                'ruangan',
                'detailKursi.kursi',
                'detailMenu',
                'pembayaran',
                'checkInOut',
            ])
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_transaksi')
            ->limit(200)
            ->get();

        $totalShiftTransactions = (int) (clone $baseShiftQuery)->count();
        $revenueAgg = (clone $baseShiftQuery)
            ->whereNotIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'menunggu_pembayaran'])
            ->selectRaw('COALESCE(SUM(subtotal_menu), 0) as fnb_revenue, COALESCE(SUM(subtotal_ruangan), 0) as room_revenue')
            ->first();

        $fnbRevenue = (int) ($revenueAgg?->fnb_revenue ?? 0);
        $roomRevenue = (int) ($revenueAgg?->room_revenue ?? 0);
        $combinedRevenue = $fnbRevenue + $roomRevenue;

        $shiftTrxIds = (clone $baseShiftQuery)->pluck('id_transaksi');
        $paidPayments = $shiftTrxIds->isEmpty()
            ? collect()
            : Pembayaran::query()
                ->whereIn('id_transaksi', $shiftTrxIds)
                ->whereIn('status_pembayaran', ['lunas', 'refund_sebagian'])
                ->get(['metode_pembayaran']);

        $qrisCount = $paidPayments->filter(fn (Pembayaran $p) => Str::lower((string) $p->metode_pembayaran) === 'qris')->count();
        $tunaiCount = $paidPayments->filter(fn (Pembayaran $p) => Str::lower((string) $p->metode_pembayaran) === 'tunai')->count();

        $transactions = $trxModels->map(function (Transaksi $trx) use ($tz): array {
            $dt = $trx->tanggal_dibuat?->copy()->timezone($tz)->locale('id');
            $payment = $trx->pembayaran
                ->sortByDesc(fn (Pembayaran $p) => ($p->waktu_bayar ?? $p->tanggal_dibuat)?->timestamp ?? 0)
                ->first();

            return [
                'id' => (int) $trx->id_transaksi,
                'order_number' => $trx->orderNumber(),
                'code' => (string) $trx->kode_transaksi,
                'time' => $dt ? $dt->translatedFormat('d M Y, H:i').' WIB' : '-',
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Walk-in Tamu')),
                'location' => $this->formatLocation($trx),
                'items' => $this->formatOrderItems($trx),
                'method' => $this->formatPaymentMethod($payment, $trx),
                'total' => (int) $trx->total_bayar,
                'status' => $this->resolveTransactionStatus($trx),
                'status_raw' => (string) $trx->status_transaksi,
                'pay_url' => $trx->status_transaksi === 'menunggu_pembayaran' ? route('kasir.pay', $trx) : null,
                'receipt_url' => route('kasir.receipt', $trx),
            ];
        })->values()->all();

        return view('kasir.transactions', [
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'selectedShift' => $selectedShift,
            'shiftLabel' => $shiftLabel,
            'selectedDate' => $selectedDate,
            'selectedDateLabel' => $shiftDay->translatedFormat('d M Y'),
            'summary' => [
                'total_shift_transactions' => $totalShiftTransactions,
                'fnb_revenue' => $fnbRevenue,
                'room_revenue' => $roomRevenue,
                'combined_revenue' => $combinedRevenue,
                'qris_count' => $qrisCount,
                'tunai_count' => $tunaiCount,
            ],
            'transactions' => $transactions,
        ]);
    }

    public function status(Request $request): View
    {
        $this->autoCheckout->syncIfDue();

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $menuTrxModels = Transaksi::query()
            ->whereHas('detailMenu')
            ->whereNotIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'no_show', 'menunggu_pembayaran'])
            ->with([
                'pelanggan',
                'ruangan',
                'detailKursi.kursi',
                'detailMenu',
            ])
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_transaksi')
            ->limit(150)
            ->get();

        $menuOrders = $menuTrxModels->map(function (Transaksi $trx) use ($tz): array {
            $dt = $trx->tanggal_dibuat?->copy()->timezone($tz)->locale('id');
            $hasPreparing = $trx->detailMenu->contains(
                fn (DetailTransaksiMenu $dm) => in_array((string) $dm->status_penyajian, ['menunggu', 'diproses'], true)
            );

            $itemsText = $trx->detailMenu
                ->map(fn (DetailTransaksiMenu $dm) => "{$dm->jumlah}x {$dm->nama_item_saat_pesan}")
                ->implode(', ');

            return [
                'id' => (int) $trx->id_transaksi,
                'order_number' => $trx->orderNumber(),
                'code' => (string) $trx->kode_transaksi,
                'time' => $dt ? $dt->translatedFormat('d M Y, H:i').' WIB' : '-',
                'date' => $dt ? $dt->format('Y-m-d') : '',
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Pelanggan')),
                'location' => $this->formatLocation($trx),
                'items' => $itemsText !== '' ? $itemsText : 'Pesanan Menu',
                'status' => $hasPreparing ? 'Sedang Disiapkan' : 'Telah Disajikan',
                'update_url' => route('kasir.status.menu.update', $trx),
            ];
        })->values()->all();

        $roomTrxModels = Transaksi::query()
            ->whereNotNull('id_ruangan')
            ->where('subtotal_ruangan', '>', 0)
            ->whereNotIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'menunggu_pembayaran'])
            ->with([
                'pelanggan',
                'ruangan',
                'detailKursi.kursi',
                'checkInOut',
            ])
            ->orderByDesc('waktu_mulai')
            ->orderByDesc('id_transaksi')
            ->limit(150)
            ->get();

        $roomOrders = $roomTrxModels->map(function (Transaksi $trx) use ($tz): array {
            $mulai = ($trx->waktu_mulai ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
            $selesai = $trx->waktu_selesai?->copy()->timezone($tz)->locale('id');

            $timeLabel = '-';
            if ($mulai && $selesai) {
                $timeLabel = $mulai->translatedFormat('d M Y').', '.$mulai->format('H:i').' – '.$selesai->format('H:i').' WIB';
            } elseif ($mulai) {
                $timeLabel = $mulai->translatedFormat('d M Y, H:i').' WIB';
            }

            $seatCodes = $this->extractSeatCodes($trx);
            $roomName = (string) ($trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking');
            $roomLabel = ! empty($seatCodes)
                ? "{$roomName} — Kursi ".implode(', ', $seatCodes)
                : $roomName;

            $status = $this->resolveRoomVisitStatus($trx);
            $checkinTime = $trx->checkInOut?->waktu_check_in?->copy()->timezone($tz)->format('H:i');
            $checkoutTime = $trx->checkInOut?->waktu_check_out?->copy()->timezone($tz)->format('H:i');

            return [
                'id' => (int) $trx->id_transaksi,
                'order_number' => $trx->orderNumber(),
                'code' => (string) $trx->kode_transaksi,
                'time' => $timeLabel,
                'date' => $mulai ? $mulai->format('Y-m-d') : '',
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Pelanggan')),
                'room' => $roomLabel,
                'guests' => max(1, (int) $trx->jumlah_orang).' Tamu',
                'status' => $status,
                'checkin_time' => $checkinTime ? $checkinTime.' WIB' : null,
                'checkout_time' => $checkoutTime ? $checkoutTime.' WIB' : null,
                'update_url' => route('kasir.status.room.update', $trx),
            ];
        })->values()->all();

        $tabQuery = is_string($request->query('tab')) ? $request->query('tab') : 'menu';
        $initialTab = $tabQuery === 'ruangan' ? 'ruangan' : 'menu';

        return view('kasir.status', [
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'menuOrders' => $menuOrders,
            'roomOrders' => $roomOrders,
            'initialTab' => $initialTab,
        ]);
    }

    public function updateMenuStatus(Request $request, Transaksi $transaksi): JsonResponse|RedirectResponse
    {
        $rawStatus = $request->input('status');
        $normalized = is_string($rawStatus) ? Str::lower(trim($rawStatus)) : '';

        $targetStatus = match ($normalized) {
            'disajikan', 'telah disajikan' => 'disajikan',
            'diproses', 'sedang disiapkan' => 'diproses',
            default => '',
        };

        if ($targetStatus === '') {
            $message = 'Status penyajian harus Sedang Disiapkan atau Telah Disajikan.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->with('warning', $message);
        }

        try {
            /** @var Pengguna $kasir */
            $kasir = $request->user();
            $updated = $this->posService->updateMenuOrderStatus($kasir, $transaksi, $targetStatus);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'Gagal mengubah status pesanan menu.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message, 'errors' => $e->errors()], 422);
            }

            return back()->with('warning', $message);
        }

        $displayStatus = $targetStatus === 'disajikan' ? 'Telah Disajikan' : 'Sedang Disiapkan';
        $pendingBadge = $this->pendingStatusBadge();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Pesanan {$updated->kode_transaksi} ditandai {$displayStatus}.",
                'status' => $displayStatus,
                'status_transaksi' => (string) $updated->status_transaksi,
                'pending_status_badge' => $pendingBadge,
            ]);
        }

        return back()->with('success', "Pesanan {$updated->kode_transaksi} ditandai {$displayStatus}.");
    }

    public function updateRoomStatus(Request $request, Transaksi $transaksi): JsonResponse|RedirectResponse
    {
        $rawAction = $request->input('action', $request->input('status'));
        $normalized = is_string($rawAction) ? Str::lower(trim($rawAction)) : '';

        $action = match ($normalized) {
            'checkin', 'check-in' => 'checkin',
            'checkout', 'check-out' => 'checkout',
            'no_show', 'no show', 'noshow' => 'no_show',
            default => '',
        };

        if ($action === '') {
            $message = 'Status ruangan harus Check-in, Check-out, atau No Show.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->with('warning', $message);
        }

        try {
            /** @var Pengguna $kasir */
            $kasir = $request->user();
            $updated = $this->posService->updateRoomOrderStatus($kasir, $transaksi, $action);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'Gagal mengubah status ruangan.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message, 'errors' => $e->errors()], 422);
            }

            return back()->with('warning', $message);
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $displayStatus = $this->resolveRoomVisitStatus($updated);
        $checkinTime = $updated->checkInOut?->waktu_check_in?->copy()->timezone($tz)->format('H:i');
        $checkoutTime = $updated->checkInOut?->waktu_check_out?->copy()->timezone($tz)->format('H:i');
        $pendingBadge = $this->pendingStatusBadge();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Booking {$updated->kode_transaksi} berhasil diperbarui ke {$displayStatus}.",
                'status' => $displayStatus,
                'status_transaksi' => (string) $updated->status_transaksi,
                'checkin_time' => $checkinTime ? $checkinTime.' WIB' : null,
                'checkout_time' => $checkoutTime ? $checkoutTime.' WIB' : null,
                'pending_status_badge' => $pendingBadge,
            ]);
        }

        return back()->with('success', "Booking {$updated->kode_transaksi} diperbarui ke {$displayStatus}.");
    }

    /**
     * @return array{0:array<int, array{slug:string, label:string}>, 1:array<int, array<string, mixed>>, 2:array<string, bool>}
     */
    private function buildMenuCatalog(): array
    {
        $kategoriList = KategoriMenu::query()
            ->where('status_aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        $menus = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->with('kategori')
            ->orderBy('id_kategori')
            ->orderBy('nama_menu')
            ->get();

        $pakets = PaketMenu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->with(['kategori', 'detailPaket.menu'])
            ->orderBy('id_paket_menu')
            ->get();

        $categories = [
            ['slug' => 'semua', 'label' => 'Semua'],
        ];
        $seenSlugs = ['semua' => true];

        foreach ($kategoriList as $kat) {
            $slug = (string) ($kat->slug ?: Str::slug((string) $kat->nama_kategori));
            if ($slug === '' || isset($seenSlugs[$slug])) {
                continue;
            }
            $seenSlugs[$slug] = true;
            $categories[] = [
                'slug' => $slug,
                'label' => (string) $kat->nama_kategori,
            ];
        }

        $hasUncategorizedPaket = $pakets->contains(fn (PaketMenu $p) => $p->kategori === null);
        if ($hasUncategorizedPaket && ! isset($seenSlugs['paket-menu'])) {
            $seenSlugs['paket-menu'] = true;
            $categories[] = ['slug' => 'paket-menu', 'label' => 'Paket Menu'];
        }

        $catalogItems = [];

        foreach ($menus as $menu) {
            $price = ($menu->harga_promo && $menu->harga_promo > 0 && $menu->harga_promo < $menu->harga)
                ? (int) $menu->harga_promo
                : (int) ($menu->harga ?? 0);

            $catSlug = (string) ($menu->kategori?->slug ?: Str::slug((string) ($menu->kategori?->nama_kategori ?? 'lainnya')));

            $catalogItems[] = [
                'id' => 'menu-'.$menu->id_menu,
                'item_type' => 'menu',
                'ref_id' => (int) $menu->id_menu,
                'name' => (string) $menu->nama_menu,
                'desc' => (string) ($menu->deskripsi ?: 'Menu pilihan Pangrango Space.'),
                'price' => $price,
                'category' => $catSlug,
                'image' => $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg'),
                'fallback' => asset('images/latte.jpg'),
            ];
        }

        foreach ($pakets as $paket) {
            $price = ($paket->harga_promo && $paket->harga_promo > 0 && $paket->harga_promo < $paket->harga)
                ? (int) $paket->harga_promo
                : (int) ($paket->harga ?? 0);

            $isiPaket = $paket->detailPaket
                ->filter(fn ($d) => $d->menu !== null)
                ->map(fn ($d) => ($d->jumlah > 1 ? "{$d->jumlah}x " : '').$d->menu->nama_menu)
                ->implode(' + ');

            $catSlug = (string) ($paket->kategori?->slug ?: 'paket-menu');

            $catalogItems[] = [
                'id' => 'paket-'.$paket->id_paket_menu,
                'item_type' => 'paket',
                'ref_id' => (int) $paket->id_paket_menu,
                'name' => (string) $paket->nama_paket,
                'desc' => (string) ($paket->deskripsi ?: ($isiPaket !== '' ? $isiPaket : 'Paket bundling Pangrango Space.')),
                'price' => $price,
                'category' => $catSlug,
                'image' => $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg'),
                'fallback' => asset('images/sandwich.jpg'),
            ];
        }

        return [$categories, $catalogItems, $seenSlugs];
    }

    /**
     * @return array<int, array{id:string, qty:int}>
     */
    private function readMenuCartDraft(Request $request): array
    {
        $draft = $request->session()->get(self::MENU_CART_SESSION_KEY, []);

        return is_array($draft) ? $draft : [];
    }

    private function persenPajak(): float
    {
        $pajakConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);

        return max(0, (float) ($pajakConfig['nilai'] ?? 0));
    }

    private function parseOptionalInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '' && preg_match('/^-?\d+$/', $trimmed) === 1) {
                return (int) $trimmed;
            }
        }

        return null;
    }

    private function parseRupiahInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return max(0, $value);
        }
        if (is_float($value)) {
            return max(0, (int) round($value));
        }
        if (is_string($value)) {
            $digits = preg_replace('/\D+/', '', $value) ?? '';
            if ($digits !== '') {
                return (int) $digits;
            }
        }

        return null;
    }

    private function kasirMeta(Carbon $now): object
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $loginAtRaw = session('kasir_login_at');
        $loginAt = $loginAtRaw
            ? Carbon::parse($loginAtRaw)->timezone($tz)
            : $now;
        if (! $loginAtRaw) {
            session(['kasir_login_at' => $loginAt->toIso8601String()]);
        }

        $user = auth()->user();
        $assignedShifts = $user?->assignedKasirShifts() ?? collect();
        $isMorningShift = (int) $loginAt->format('H') < 16;
        $shiftTitle = $assignedShifts->isNotEmpty()
            ? $assignedShifts->pluck('nama_shift')->unique()->implode(' & ')
            : ($isMorningShift ? 'Shift Pagi' : 'Shift Sore');

        return (object) [
            'name' => $user?->nama ?? 'Kasir',
            'shift_label' => $shiftTitle.' · Login '.$loginAt->format('H:i').' WIB',
        ];
    }

    private function pendingStatusBadge(): int
    {
        $preparingMenus = (int) DetailTransaksiMenu::query()
            ->whereIn('status_penyajian', ['menunggu', 'diproses'])
            ->whereHas('transaksi', fn ($q) => $q->whereNotIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'no_show', 'menunggu_pembayaran']))
            ->distinct('id_transaksi')
            ->count('id_transaksi');

        $waitingCheckin = (int) Transaksi::query()
            ->where('subtotal_ruangan', '>', 0)
            ->where('status_transaksi', 'terkonfirmasi')
            ->whereDoesntHave('checkInOut', fn ($q) => $q->whereNotNull('waktu_check_in'))
            ->count();

        return $preparingMenus + $waitingCheckin;
    }

    /**
     * @return array<int, string>
     */
    private function extractSeatCodes(Transaksi $trx): array
    {
        $seatCodes = $trx->detailKursi
            ->map(fn ($dk) => $dk->kursi?->kode_kursi)
            ->filter()
            ->values()
            ->all();

        if (empty($seatCodes)) {
            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
            if (! empty($snapshot['kode_kursi'])) {
                $seatCodes = array_values(array_filter((array) $snapshot['kode_kursi']));
            }
        }

        return $seatCodes;
    }

    private function formatLocation(Transaksi $trx): string
    {
        $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
        $seatCodes = $this->extractSeatCodes($trx);
        $isMenuOnly = ($snapshot['tipe_pesanan'] ?? null) === 'menu'
            || ((int) $trx->subtotal_ruangan === 0 && (int) $trx->subtotal_menu > 0);

        if ($isMenuOnly) {
            $lokasiAntar = $snapshot['lokasi_antar'] ?? $snapshot['lokasi_layanan'] ?? $snapshot['area_layanan'] ?? null;
            $table = $snapshot['nomor_meja'] ?? $snapshot['meja'] ?? null;
            if (filled($lokasiAntar)) {
                $label = (string) $lokasiAntar;
                if (! empty($seatCodes) && ! Str::contains($label, 'Kursi')) {
                    $label .= ' · Kursi '.implode(', ', $seatCodes);
                }

                return $label;
            }
            if (filled($table)) {
                return "Area Cafe · Meja {$table}";
            }

            return (string) $trx->sumber_transaksi === 'walkin'
                ? 'Walk-in Kasir'
                : 'Area Cafe / Takeaway';
        }

        if ($trx->ruangan !== null) {
            $base = (string) $trx->ruangan->nama_ruangan;
            if (! empty($seatCodes)) {
                return "{$base} (Kursi ".implode(', ', $seatCodes).')';
            }
            if ((int) $trx->jumlah_orang > 0 && (int) $trx->subtotal_ruangan > 0) {
                return "{$base} · {$trx->jumlah_orang} tamu";
            }

            return $base;
        }

        return (string) $trx->sumber_transaksi === 'walkin'
            ? 'Walk-in Kasir'
            : 'Area Cafe / Takeaway';
    }

    private function formatOrderItems(Transaksi $trx): string
    {
        $parts = [];

        if ((int) $trx->subtotal_ruangan > 0 && $trx->ruangan !== null) {
            $parts[] = 'Sewa '.$trx->ruangan->nama_ruangan;
        }

        if ($trx->detailMenu->isNotEmpty()) {
            $parts[] = $trx->detailMenu
                ->map(fn (DetailTransaksiMenu $dm) => "{$dm->jumlah}x {$dm->nama_item_saat_pesan}")
                ->implode(', ');
        }

        return ! empty($parts) ? implode(' + ', $parts) : 'Transaksi Pangrango Space';
    }

    private function formatPaymentMethod(?Pembayaran $pay, Transaksi $trx): string
    {
        $methodLabel = 'Belum Dibayar';
        if ($pay !== null) {
            $raw = Str::lower((string) ($pay->metode_pembayaran ?? ''));
            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
            if ($raw === 'qris' && (($snapshot['metode_pembayaran'] ?? '') === 'qris_dinamis' || isset($snapshot['qris_dinamis']))) {
                $raw = 'qris_dinamis';
            }

            $methodLabel = match ($raw) {
                'qris' => 'QRIS',
                'qris_dinamis' => 'QRIS Dinamis',
                'tunai' => 'Tunai',
                'e_wallet' => 'E-Wallet',
                'kartu_bank' => 'Kartu Bank',
                'transfer' => 'Transfer',
                'internal_zero' => 'Poin (Rp 0)',
                '' => ucfirst((string) ($pay->penyedia_pembayaran ?: 'Midtrans')),
                default => strtoupper(str_replace('_', ' ', $raw)),
            };

            if (! empty($snapshot['channel_pembayaran']) && in_array($raw, ['e_wallet', 'kartu_bank'], true)) {
                $methodLabel .= ' ('.$snapshot['channel_pembayaran'].')';
            }
        }

        if ((int) $trx->poin_digunakan > 0 && $methodLabel !== 'Poin (Rp 0)') {
            $methodLabel .= ' · Poin';
        }

        return $methodLabel;
    }

    private function resolveRoomVisitStatus(Transaksi $trx): string
    {
        return match (true) {
            $trx->status_transaksi === 'no_show' => 'No Show',
            $trx->checkInOut?->waktu_check_out !== null || $trx->status_transaksi === 'selesai' => 'Check-out',
            $trx->checkInOut?->waktu_check_in !== null || $trx->status_transaksi === 'checkin' => 'Check-in',
            default => 'Menunggu',
        };
    }

    private function resolveTransactionStatus(Transaksi $trx): string
    {
        if ($trx->status_transaksi === 'menunggu_pembayaran') {
            return 'Menunggu Bayar';
        }
        if ($trx->status_transaksi === 'dibatalkan') {
            return 'Dibatalkan';
        }
        if ($trx->status_transaksi === 'kedaluwarsa') {
            return 'Kedaluwarsa';
        }
        if ($trx->status_transaksi === 'no_show') {
            return 'No Show';
        }

        if ((int) $trx->subtotal_ruangan > 0) {
            if ($trx->checkInOut?->waktu_check_out !== null || $trx->status_transaksi === 'selesai') {
                return 'Selesai';
            }
            if ($trx->checkInOut?->waktu_check_in !== null || $trx->status_transaksi === 'checkin') {
                return 'Check-in';
            }

            return 'Terkonfirmasi';
        }

        if ($trx->detailMenu->isNotEmpty()) {
            $hasPreparing = $trx->detailMenu->contains(
                fn (DetailTransaksiMenu $dm) => in_array((string) $dm->status_penyajian, ['menunggu', 'diproses'], true)
            );

            return $hasPreparing ? 'Disiapkan' : 'Telah disajikan';
        }

        return $trx->status_transaksi === 'selesai' ? 'Selesai' : 'Terkonfirmasi';
    }

    private function resolveImageUrl(?string $path, string $fallback): string
    {
        $target = filled($path) ? (string) $path : $fallback;

        if (Str::startsWith($target, ['http://', 'https://', '/'])) {
            return $target;
        }

        if (Str::startsWith($target, 'images/')) {
            return asset($target);
        }

        return asset('storage/'.ltrim($target, '/'));
    }

    public function qrDisplay(Request $request): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');
        $token = $this->ensureQrDisplayToken();
        $publicUrl = route('qr-display.public', ['token' => $token]);

        return view('kasir.qr-display', [
            'isPublicDevice' => false,
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'pollUrl' => route('kasir.qr-display.active'),
            'publicDeviceUrl' => $publicUrl,
            'resetTokenUrl' => route('kasir.qr-display.reset-token'),
            'initialState' => $this->activeQrDisplayPayload(),
        ]);
    }

    public function qrDisplayActive(): JsonResponse
    {
        return response()->json($this->activeQrDisplayPayload());
    }

    public function resetQrDisplayToken(Request $request): JsonResponse|RedirectResponse
    {
        $token = $this->ensureQrDisplayToken(true);
        $publicUrl = route('qr-display.public', ['token' => $token]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Token perangkat QR Display berhasil diperbarui. Tautan lama tidak lagi berlaku.',
                'public_device_url' => $publicUrl,
            ]);
        }

        return redirect()
            ->route('kasir.qr-display')
            ->with('success', 'Token perangkat QR Display berhasil diperbarui.');
    }

    public function publicQrDisplay(Request $request): View
    {
        abort_unless($this->hasValidQrDisplayToken($request), 403, 'Token perangkat QR Display tidak valid atau telah dicabut.');

        $token = trim((string) $request->query('token', ''));

        return view('kasir.qr-display', [
            'isPublicDevice' => true,
            'pollUrl' => route('qr-display.public.active', ['token' => $token]),
            'publicDeviceUrl' => null,
            'resetTokenUrl' => null,
            'initialState' => $this->activeQrDisplayPayload(),
        ]);
    }

    public function publicQrDisplayActive(Request $request): JsonResponse
    {
        if (! $this->hasValidQrDisplayToken($request)) {
            return response()->json([
                'ok' => false,
                'state' => 'unauthorized',
                'message' => 'Token perangkat QR Display tidak valid.',
            ], 403);
        }

        return response()->json($this->activeQrDisplayPayload());
    }

    public function pay(Request $request, Transaksi $transaksi): View|RedirectResponse
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $transaksi->load(['ruangan', 'pelanggan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);

        if (
            $transaksi->status_transaksi === 'menunggu_pembayaran'
            && $transaksi->batas_waktu_bayar !== null
            && $transaksi->batas_waktu_bayar->lte(now())
        ) {
            DB::transaction(function () use ($transaksi, $request): void {
                $locked = Transaksi::query()
                    ->where('id_transaksi', $transaksi->id_transaksi)
                    ->lockForUpdate()
                    ->first();

                if ($locked !== null && $locked->status_transaksi === 'menunggu_pembayaran') {
                    $locked->forceFill(['status_transaksi' => 'kedaluwarsa'])->save();

                    TahanPoin::query()
                        ->where('id_transaksi', $locked->id_transaksi)
                        ->where('status_tahan', 'ditahan')
                        ->update(['status_tahan' => 'dilepas']);

                    Pembayaran::query()
                        ->where('id_transaksi', $locked->id_transaksi)
                        ->where('status_pembayaran', 'menunggu')
                        ->update(['status_pembayaran' => 'kedaluwarsa']);

                    RiwayatStatusTransaksi::query()->create([
                        'id_transaksi' => $locked->id_transaksi,
                        'status_sebelumnya' => 'menunggu_pembayaran',
                        'status_sesudahnya' => 'kedaluwarsa',
                        'id_pelaku' => $request->user()?->id_pengguna ?? $locked->id_pelanggan,
                        'alasan' => 'Batas waktu pembayaran 15 menit telah berakhir',
                        'waktu_kejadian' => now(),
                    ]);
                }
            });

            $transaksi->refresh()->load(['ruangan', 'pelanggan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);
        }

        $pembayaran = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc('id_pembayaran')->first()
            : $transaksi->pembayaran;

        if (
            $transaksi->status_transaksi === 'menunggu_pembayaran'
            && $pembayaran !== null
            && filled($pembayaran->token_snap)
            && ! $this->midtransPayment->isSimulatorMode()
        ) {
            $syncRes = $this->midtransPayment->syncStatusFromMidtrans($pembayaran, $transaksi);
            if (in_array($syncRes['code'] ?? '', ['CONFIRMED', 'ALREADY_FINAL', 'KEDALUWARSA', 'DIBATALKAN'], true)) {
                $transaksi->refresh()->load(['ruangan', 'pelanggan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);
                $pembayaran = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
                    ? $transaksi->pembayaran->sortByDesc('id_pembayaran')->first()
                    : $transaksi->pembayaran;
            }
        }

        if (in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true)) {
            $this->armOneTimeReceiptAlert($request, $transaksi);

            return redirect()
                ->route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1])
                ->with('auto_print_receipt', true)
                ->with('success', "Pembayaran transaksi {$transaksi->kode_transaksi} berhasil & lunas!");
        }

        $snap = null;
        if ($transaksi->status_transaksi === 'menunggu_pembayaran' && $pembayaran !== null && (int) $transaksi->total_bayar > 0) {
            $snap = $this->midtransPayment->ensureSnapToken($pembayaran, $transaksi);
        }

        $isMenuOrder = $this->customerContext->isMenuOnly($transaksi);

        return view('kasir.pay', [
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'transaksi' => $transaksi,
            'pembayaran' => $pembayaran,
            'snap' => $snap,
            'isSimulatorMode' => $this->midtransPayment->isSimulatorMode(),
            'isMenuOrder' => $isMenuOrder,
            'seatCodes' => $this->extractSeatCodes($transaksi),
            'locationLabel' => $this->formatLocation($transaksi),
        ]);
    }

    public function syncMidtransPayment(Request $request, Transaksi $transaksi): JsonResponse|RedirectResponse
    {
        $transaksi->loadMissing('pembayaran');
        $pembayaran = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc('id_pembayaran')->first()
            : $transaksi->pembayaran;

        if ($pembayaran === null) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Data pembayaran tidak ditemukan.'], 404);
            }

            return redirect()->route('kasir.pay', $transaksi)->with('warning', 'Data pembayaran tidak ditemukan.');
        }

        $result = $this->midtransPayment->syncStatusFromMidtrans($pembayaran, $transaksi);
        $transaksi->refresh()->loadMissing('pembayaran');
        $latestPayment = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc('id_pembayaran')->first()
            : $transaksi->pembayaran;

        $isConfirmed = in_array($result['code'] ?? '', ['CONFIRMED', 'ALREADY_FINAL'], true)
            || in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true)
            || in_array($latestPayment?->status_pembayaran, ['lunas', 'refund_sebagian', 'refund_penuh'], true);

        $receiptUrl = route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]);
        if ($isConfirmed) {
            $this->armOneTimeReceiptAlert($request, $transaksi);
        }
        $result['status_transaksi'] = (string) $transaksi->status_transaksi;
        $result['status_pembayaran'] = (string) ($latestPayment?->status_pembayaran ?? 'menunggu');
        $result['paid'] = $isConfirmed;

        if ($isConfirmed) {
            $this->armOneTimeReceiptAlert($request, $transaksi);
            $result['receipt_url'] = $receiptUrl;
        }

        if ($request->expectsJson()) {
            return response()->json($result, ($result['ok'] ?? false) ? 200 : 200);
        }

        if ($isConfirmed) {
            return redirect()
                ->to($receiptUrl)
                ->with('auto_print_receipt', true)
                ->with('success', $result['message'] ?? 'Pembayaran Midtrans berhasil & lunas!');
        }

        return redirect()
            ->route('kasir.pay', $transaksi)
            ->with('warning', $result['message'] ?? 'Pembayaran belum lunas di Midtrans.');
    }

    public function simulateMidtransPayment(Request $request, Transaksi $transaksi): JsonResponse|RedirectResponse
    {
        if (! $this->midtransPayment->isSimulatorMode() && ! app()->environment(['local', 'testing'])) {
            abort(403, 'Mode Sandbox Simulator tidak aktif pada lingkungan produksi.');
        }

        $validated = $request->validate([
            'scenario' => ['nullable', 'in:settlement,capture_challenge,deny,expire'],
            'payment_type' => ['nullable', 'in:qris,gopay,bank_transfer,credit_card'],
        ], [
            'payment_type.in' => 'Metode pembayaran yang dipilih (termasuk DANA) tidak didukung.',
        ]);

        $pembayaran = $transaksi->pembayaran()->orderByDesc('id_pembayaran')->firstOrFail();

        $scenario = (string) ($validated['scenario'] ?? 'settlement');
        $paymentType = (string) ($validated['payment_type'] ?? ($scenario === 'capture_challenge' ? 'credit_card' : 'qris'));

        $grossAmount = number_format((float) $pembayaran->jumlah_dibayar, 2, '.', '');
        $statusCode = in_array($scenario, ['settlement', 'capture_challenge'], true) ? '200' : '202';
        $transactionStatus = match ($scenario) {
            'settlement' => 'settlement',
            'capture_challenge' => 'capture',
            'deny' => 'deny',
            'expire' => 'expire',
        };
        $fraudStatus = match ($scenario) {
            'capture_challenge' => 'challenge',
            'settlement' => 'accept',
            default => 'deny',
        };

        $signature = $this->midtransPayment->generateSignature(
            (string) $pembayaran->kode_order,
            $statusCode,
            $grossAmount
        );

        $result = $this->midtransPayment->handleWebhook([
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'SIM-KSR-'.strtoupper(Str::random(10)),
            'transaction_status' => $transactionStatus,
            'fraud_status' => $fraudStatus,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'payment_type' => $paymentType,
            'currency' => 'IDR',
            'settlement_time' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'signature_key' => $signature,
        ]);

        $transaksi->refresh();
        $isConfirmed = ($result['code'] ?? '') === 'CONFIRMED'
            || in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true);

        $receiptUrl = route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]);
        if ($isConfirmed) {
            $this->armOneTimeReceiptAlert($request, $transaksi);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $isConfirmed,
                'paid' => $isConfirmed,
                'code' => $result['code'] ?? 'OK',
                'message' => $result['message'] ?? 'Simulasi pembayaran diproses.',
                'status_transaksi' => (string) $transaksi->status_transaksi,
                'receipt_url' => $isConfirmed ? $receiptUrl : null,
            ], ($result['http_status'] ?? 200) >= 400 ? 422 : 200);
        }

        if ($isConfirmed) {
            return redirect()
                ->to($receiptUrl)
                ->with('auto_print_receipt', true)
                ->with('success', $result['message'] ?? 'Pembayaran Midtrans berhasil.');
        }

        return redirect()
            ->route('kasir.pay', $transaksi)
            ->with('warning', $result['message'] ?? 'Simulasi pembayaran diproses.');
    }

    public function cancelMidtransPayment(Request $request, Transaksi $transaksi): JsonResponse|RedirectResponse
    {
        $transaksi->loadMissing('pembayaran');
        $pembayaran = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc('id_pembayaran')->first()
            : $transaksi->pembayaran;

        if ($pembayaran === null) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Data pembayaran tidak ditemukan.'], 404);
            }

            return back()->with('warning', 'Data pembayaran tidak ditemukan.');
        }

        $res = $this->midtransPayment->cancelDynamicQris(
            $pembayaran,
            $transaksi,
            (int) ($request->user()?->id_pengguna ?? 0) ?: null,
            'Dibatalkan oleh kasir sebelum pembayaran Midtrans selesai'
        );

        if ($request->expectsJson()) {
            return response()->json($res, ($res['ok'] ?? false) ? 200 : 422);
        }

        $targetRoute = $this->customerContext->isMenuOnly($transaksi) ? 'kasir.menu' : 'kasir.rooms';

        return redirect()
            ->route($targetRoute)
            ->with(($res['ok'] ?? false) ? 'success' : 'warning', $res['message'] ?? 'Transaksi dibatalkan.');
    }

    public function dynamicQrisStatus(Request $request, Transaksi $transaksi): JsonResponse
    {
        $transaksi->loadMissing(['pembayaran', 'ruangan', 'detailMenu', 'pelanggan']);
        $transaksi = $this->syncPendingDynamicQrisIfNeeded($transaksi, $request->boolean('force'));

        $latestPayment = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $transaksi->pembayaran;
        $paid = in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true)
            || in_array($latestPayment?->status_pembayaran, ['lunas', 'refund_sebagian', 'refund_penuh'], true);

        if ($paid) {
            $this->armOneTimeReceiptAlert($request, $transaksi);
        }

        return response()->json([
            'ok' => true,
            'id_transaksi' => (int) $transaksi->id_transaksi,
            'kode_transaksi' => (string) $transaksi->kode_transaksi,
            'nomor_invoice' => $transaksi->nomor_invoice,
            'status_transaksi' => (string) $transaksi->status_transaksi,
            'status_pembayaran' => (string) ($latestPayment?->status_pembayaran ?? 'menunggu'),
            'paid' => $paid,
            'poin_didapatkan' => (int) $transaksi->poin_didapatkan,
            'receipt_url' => $paid ? route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]) : null,
            'qris' => $this->formatDynamicQrisResponse($transaksi),
        ]);
    }

    public function simulateDynamicQris(Request $request, Transaksi $transaksi): JsonResponse
    {
        if (config('services.midtrans.is_production', false)) {
            return response()->json([
                'ok' => false,
                'message' => 'Simulasi pembayaran tidak diizinkan pada mode produksi.',
            ], 403);
        }

        $transaksi->loadMissing('pembayaran');
        $pembayaran = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $transaksi->pembayaran;
        $allowedMethods = ['midtrans', 'non_tunai', 'qris', 'qris_dinamis', 'kartu_bank', 'e_wallet'];
        if ($pembayaran === null || ! in_array((string) $pembayaran->metode_pembayaran, $allowedMethods, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Transaksi ini bukan transaksi non-tunai Midtrans.',
            ], 422);
        }

        $result = $this->midtransPayment->simulateDynamicQrisSettlement($pembayaran, $transaksi);
        $transaksi->refresh()->loadMissing(['pembayaran', 'ruangan', 'detailMenu']);

        $latestPayment = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $transaksi->pembayaran;
        $paid = in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true)
            || $latestPayment?->status_pembayaran === 'lunas';

        if ($paid) {
            $this->armOneTimeReceiptAlert($request, $transaksi);
        }

        return response()->json([
            'ok' => $paid,
            'code' => $result['code'] ?? 'OK',
            'message' => $result['message'] ?? 'Status pembayaran Midtrans diperbarui.',
            'status_transaksi' => (string) $transaksi->status_transaksi,
            'paid' => $paid,
            'poin_didapatkan' => (int) $transaksi->poin_didapatkan,
            'receipt_url' => $paid ? route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]) : null,
        ], ($result['http_status'] ?? 200) >= 400 ? 422 : 200);
    }

    public function cancelDynamicQris(Request $request, Transaksi $transaksi): JsonResponse
    {
        $transaksi->loadMissing('pembayaran');
        $pembayaran = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $transaksi->pembayaran;
        if ($pembayaran === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Data pembayaran tidak ditemukan.',
            ], 404);
        }

        $res = $this->midtransPayment->cancelDynamicQris(
            $pembayaran,
            $transaksi,
            (int) ($request->user()?->id_pengguna ?? 0) ?: null,
            'Dibatalkan oleh kasir dari layar QRIS Dinamis'
        );

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 422);
    }

    private function ensureQrDisplayToken(bool $regenerate = false): string
    {
        $row = PengaturanSistem::query()->where('kunci_pengaturan', 'qr_display_device_token')->first();
        $existing = is_array($row?->nilai_pengaturan) ? ($row->nilai_pengaturan['token'] ?? null) : null;

        if (! $regenerate && is_string($existing) && trim($existing) !== '') {
            return trim($existing);
        }

        $token = Str::random(40);
        PengaturanSistem::query()->updateOrCreate(
            ['kunci_pengaturan' => 'qr_display_device_token'],
            [
                'nilai_pengaturan' => ['token' => $token],
                'versi' => ((int) ($row?->versi ?? 0)) + 1,
            ]
        );

        return $token;
    }

    private function hasValidQrDisplayToken(Request $request): bool
    {
        $provided = $request->query('token') ?? $request->header('X-QR-Display-Token');
        if (! is_string($provided) || trim($provided) === '') {
            return false;
        }

        $expected = $this->ensureQrDisplayToken();

        return hash_equals($expected, trim($provided));
    }

    /**
     * @return array<string, mixed>
     */
    private function activeQrDisplayPayload(): array
    {
        $pending = Transaksi::query()
            ->where('sumber_transaksi', 'walkin')
            ->where('status_transaksi', 'menunggu_pembayaran')
            ->where(function ($q): void {
                $q->whereNull('batas_waktu_bayar')
                    ->orWhere('batas_waktu_bayar', '>', now());
            })
            ->whereHas('pembayaran', function ($q): void {
                $q->whereIn('metode_pembayaran', ['qris', 'qris_dinamis', 'kartu_bank', 'e_wallet'])
                    ->where('status_pembayaran', 'menunggu');
            })
            ->with(['pembayaran', 'ruangan', 'detailMenu', 'pelanggan'])
            ->orderByDesc('id_transaksi')
            ->first();

        if ($pending !== null) {
            $pending = $this->syncPendingDynamicQrisIfNeeded($pending);

            if ($pending->status_transaksi === 'menunggu_pembayaran') {
                return [
                    'ok' => true,
                    'state' => 'active',
                    'transaction' => $this->formatDynamicQrisResponse($pending),
                ];
            }
        }

        // Tampilkan konfirmasi sukses selama 12 detik setelah pembayaran QRIS Dinamis lunas
        $recentPaid = Transaksi::query()
            ->where('sumber_transaksi', 'walkin')
            ->whereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai'])
            ->whereHas('pembayaran', function ($q): void {
                $q->where('status_pembayaran', 'lunas')
                    ->where('waktu_bayar', '>=', now()->subSeconds(12));
            })
            ->with(['pembayaran', 'ruangan', 'detailMenu', 'pelanggan'])
            ->orderByDesc('id_transaksi')
            ->first();

        $recentPaidPayment = $recentPaid?->pembayaran instanceof \Illuminate\Support\Collection
            ? $recentPaid->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $recentPaid?->pembayaran;
        $recentPaidMethod = (string) ($recentPaid?->snapshot_harga['metode_pembayaran'] ?? ($recentPaidPayment?->metode_pembayaran ?? ''));
        if (
            $recentPaid !== null
            && (
                in_array($recentPaidMethod, ['qris', 'qris_dinamis', 'kartu_bank', 'e_wallet'], true)
                || isset($recentPaid->snapshot_harga['qris_dinamis'])
            )
        ) {
            return [
                'ok' => true,
                'state' => 'paid',
                'transaction' => $this->formatDynamicQrisResponse($recentPaid),
            ];
        }

        return [
            'ok' => true,
            'state' => 'idle',
            'transaction' => null,
        ];
    }

    private function syncPendingDynamicQrisIfNeeded(Transaksi $transaksi, bool $force = false): Transaksi
    {
        $pembayaran = $transaksi->pembayaran instanceof \Illuminate\Support\Collection
            ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first()
            : $transaksi->pembayaran;

        if (
            $transaksi->status_transaksi === 'menunggu_pembayaran'
            && $pembayaran !== null
            && ! $this->midtransPayment->isSimulatorMode()
            && ($force || Cache::add("kasir_qris_sync_{$transaksi->id_transaksi}", true, 3))
        ) {
            $this->midtransPayment->syncStatusFromMidtrans($pembayaran, $transaksi);
            $transaksi->refresh()->loadMissing(['pembayaran', 'ruangan', 'detailMenu', 'pelanggan']);
        }

        return $transaksi;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDynamicQrisResponse(Transaksi $transaksi): array
    {
        $transaksi->loadMissing(['pembayaran', 'ruangan', 'detailMenu']);
        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];
        $qrisMeta = is_array($snapshot['qris_dinamis'] ?? null) ? $snapshot['qris_dinamis'] : [];
        $expiresAt = $transaksi->batas_waktu_bayar;
        $secondsRemaining = $expiresAt ? max(0, (int) now()->diffInSeconds($expiresAt, false)) : 0;

        $items = $transaksi->detailMenu->map(fn (DetailTransaksiMenu $dm): array => [
            'name' => (string) $dm->nama_item_saat_pesan,
            'qty' => (int) $dm->jumlah,
            'subtotal' => (int) $dm->subtotal,
        ])->values()->all();

        if ((int) $transaksi->subtotal_ruangan > 0 && $transaksi->ruangan !== null) {
            array_unshift($items, [
                'name' => 'Sewa '.$transaksi->ruangan->nama_ruangan,
                'qty' => 1,
                'subtotal' => (int) $transaksi->subtotal_ruangan,
            ]);
        }

        return [
            'id_transaksi' => (int) $transaksi->id_transaksi,
            'kode_transaksi' => (string) $transaksi->kode_transaksi,
            'order_id' => (string) ($qrisMeta['order_id'] ?? (($transaksi->pembayaran instanceof \Illuminate\Support\Collection ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first() : $transaksi->pembayaran)?->kode_order ?? '')),
            'customer_name' => (string) ($transaksi->nama_tamu ?? $transaksi->pelanggan?->nama ?? 'Tamu Walk-in'),
            'summary' => $this->formatLocation($transaksi),
            'total_bayar' => (int) $transaksi->total_bayar,
            'pajak' => (int) $transaksi->pajak,
            'nilai_diskon_poin' => (int) $transaksi->nilai_diskon_poin,
            'items' => $items,
            'mode' => (string) ($qrisMeta['mode'] ?? ($this->midtransPayment->isSimulatorMode() ? 'simulator' : 'midtrans')),
            'qr_string' => $qrisMeta['qr_string'] ?? null,
            'qr_image_url' => $qrisMeta['qr_image_url'] ?? null,
            'expiry_time' => $qrisMeta['expiry_time'] ?? ($expiresAt?->toIso8601String()),
            'expires_in_seconds' => $secondsRemaining,
            'status_transaksi' => (string) $transaksi->status_transaksi,
            'status_pembayaran' => (string) (($transaksi->pembayaran instanceof \Illuminate\Support\Collection ? $transaksi->pembayaran->sortByDesc(fn ($p) => $p->id_pembayaran ?? 0)->first() : $transaksi->pembayaran)?->status_pembayaran ?? 'menunggu'),
            'poin_didapatkan' => (int) $transaksi->poin_didapatkan,
        ];
    }
}
