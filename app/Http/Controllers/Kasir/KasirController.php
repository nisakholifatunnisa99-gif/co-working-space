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
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\AuditLogService;
use App\Services\AutoCheckoutService;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use App\Services\KasirPosService;
use App\Services\OrderNumberService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class KasirController extends Controller
{
    public const MENU_CART_SESSION_KEY = 'kasir_menu_cart';

    public const PENDING_PRINT_SESSION_KEY = 'kasir_pending_print_ids';

    public function __construct(
        private readonly KasirPosService $posService,
        private readonly AvailabilityService $availabilityService,
        private readonly PricingService $pricingService,
        private readonly CustomerContext $customerContext,
        private readonly AutoCheckoutService $autoCheckout,
        private readonly OrderNumberService $orderNumbers,
        private readonly AuditLogService $auditLog,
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
        $nextOrderCode = $this->orderNumbers->previewNextCode('KSR');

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
        $this->markReceiptPendingPrint($request, $transaksi);

        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];

        $autoPrintReceiptUrl = route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Transaksi menu {$transaksi->kode_transaksi} berhasil disimpan dan dibayar lunas.",
                'id_transaksi' => (int) $transaksi->id_transaksi,
                'kode_transaksi' => (string) $transaksi->kode_transaksi,
                'nomor_invoice' => (string) $transaksi->nomor_invoice,
                'total_bayar' => (int) $transaksi->total_bayar,
                'kembalian' => (int) ($snapshot['kembalian'] ?? 0),
                'poin_didapatkan' => (int) $transaksi->poin_didapatkan,
                'receipt_url' => $autoPrintReceiptUrl,
                'auto_print' => true,
                'must_print' => true,
            ], 201);
        }

        return redirect()
            ->route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1])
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
            'nextOrderCode' => $this->orderNumbers->previewNextCode('KSR-R'),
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

        $this->markReceiptPendingPrint($request, $transaksi);

        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];

        $autoPrintReceiptUrl = route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Booking ruangan {$transaksi->kode_transaksi} berhasil dicatat dan dibayar lunas.",
                'id_transaksi' => (int) $transaksi->id_transaksi,
                'kode_transaksi' => (string) $transaksi->kode_transaksi,
                'nomor_invoice' => (string) $transaksi->nomor_invoice,
                'status_transaksi' => (string) $transaksi->status_transaksi,
                'total_bayar' => (int) $transaksi->total_bayar,
                'kembalian' => (int) ($snapshot['kembalian'] ?? 0),
                'poin_didapatkan' => (int) $transaksi->poin_didapatkan,
                'receipt_url' => $autoPrintReceiptUrl,
                'auto_print' => true,
                'must_print' => true,
            ], 201);
        }

        return redirect()
            ->route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1])
            ->with('success', "Booking ruangan {$transaksi->kode_transaksi} berhasil dicatat!");
    }

    public function receipt(Request $request, Transaksi $transaksi): View
    {
        $tz = AvailabilityService::OPERATIONAL_TZ;
        $now = Carbon::now($tz)->locale('id');
        $pendingIds = array_map('intval', (array) $request->session()->get(self::PENDING_PRINT_SESSION_KEY, []));
        $mustPrint = in_array((int) $transaksi->id_transaksi, $pendingIds, true);
        $flashAutoPrint = (bool) $request->session()->pull('auto_print_receipt', false);
        $autoPrint = $mustPrint || $request->boolean('autoprint') || $flashAutoPrint;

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
            'mustPrint' => $mustPrint,
            'confirmPrintUrl' => route('kasir.receipt.confirm-print', $transaksi),
        ]);
    }

    public function confirmReceiptPrint(Request $request, Transaksi $transaksi): JsonResponse
    {
        $pendingIds = array_values(array_filter(
            array_map('intval', (array) $request->session()->get(self::PENDING_PRINT_SESSION_KEY, [])),
            fn (int $id): bool => $id !== (int) $transaksi->id_transaksi
        ));
        $request->session()->put(self::PENDING_PRINT_SESSION_KEY, $pendingIds);

        $this->auditLog->record(
            aksi: 'kasir_confirm_receipt_print',
            modul: 'kasir_pos',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            idTarget: (int) $transaksi->id_transaksi,
            nilaiBaru: [
                'kode_transaksi' => (string) $transaksi->kode_transaksi,
            ]
        );

        return response()->json([
            'ok' => true,
            'pending_count' => count($pendingIds),
        ]);
    }

    private function markReceiptPendingPrint(Request $request, Transaksi $transaksi): void
    {
        $pendingIds = array_values(array_unique(array_map(
            'intval',
            (array) $request->session()->get(self::PENDING_PRINT_SESSION_KEY, [])
        )));
        $trxId = (int) $transaksi->id_transaksi;
        if (! in_array($trxId, $pendingIds, true)) {
            $pendingIds[] = $trxId;
        }
        $request->session()->put(self::PENDING_PRINT_SESSION_KEY, $pendingIds);
        $request->session()->flash('auto_print_receipt', true);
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

        $loginRaw = $request->session()->get('kasir_login_at');
        $loginAt = $loginRaw
            ? Carbon::parse((string) $loginRaw)->timezone($tz)
            : $now;
        $activeShift = ((int) $loginAt->format('H')) < 16 ? 'pagi' : 'sore';

        $rawShift = is_string($request->query('shift')) ? strtolower(trim((string) $request->query('shift'))) : '';
        $selectedShift = in_array($rawShift, ['pagi', 'sore', 'semua'], true) ? $rawShift : $activeShift;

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
                'code' => (string) $trx->kode_transaksi,
                'time' => $dt ? $dt->translatedFormat('d M Y, H:i').' WIB' : '-',
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Walk-in Tamu')),
                'location' => $this->formatLocation($trx),
                'items' => $this->formatOrderItems($trx),
                'method' => $this->formatPaymentMethod($payment, $trx),
                'total' => (int) $trx->total_bayar,
                'status' => $this->resolveTransactionStatus($trx),
                'receipt_url' => route('kasir.receipt', $trx),
            ];
        })->values()->all();

        return view('kasir.transactions', [
            'kasir' => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'selectedDate' => $selectedDate,
            'selectedDateLabel' => $shiftDay->translatedFormat('d M Y'),
            'selectedShift' => $selectedShift,
            'shiftLabel' => $shiftLabel,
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

        $user = auth()->user()?->loadMissing('shiftKasir');
        $assignedShift = $user?->shiftKasir;
        $isMorningShift = (int) $loginAt->format('H') < 16;
        $shiftTitle = $assignedShift?->nama_shift ?? ($isMorningShift ? 'Shift Pagi' : 'Shift Sore');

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
            $methodLabel = match ($raw) {
                'qris' => 'QRIS',
                'tunai' => 'Tunai',
                'e_wallet' => 'E-Wallet',
                'kartu_bank' => 'Kartu Bank',
                'transfer' => 'Transfer',
                'internal_zero' => 'Poin (Rp 0)',
                '' => ucfirst((string) ($pay->penyedia_pembayaran ?: 'Midtrans')),
                default => strtoupper(str_replace('_', ' ', $raw)),
            };

            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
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
}
