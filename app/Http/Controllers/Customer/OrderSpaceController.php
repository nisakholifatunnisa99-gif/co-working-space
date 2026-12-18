<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreSpaceBookingRequest;
use App\Models\AturanPoin;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PaketMenu;
use App\Models\PengaturanSistem;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\AvailabilityService;
use App\Services\OnlineSpaceBookingService;
use App\Services\PricingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OrderSpaceController extends Controller
{
    public const SPACE_BOOKING_ENABLED = true;

    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly PricingService $pricingService,
        private readonly OnlineSpaceBookingService $bookingService,
    ) {}

    public function index(Request $request): View
    {
        $ruangans = Ruangan::query()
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

        $spaces = $ruangans->map(function (Ruangan $ruangan): object {
            $perJam = $ruangan->tarif->firstWhere('nama_paket', 'per_jam') ?? $ruangan->tarif->first();
            $hourlyPrice = $perJam ? (int) $perJam->harga_tarif : (int) ($ruangan->harga_ruangan ?? 0);

            $effectiveCapacity = $ruangan->jenis_ruangan === 'shared'
                ? max(1, (int) ($ruangan->kursi_aktif_count ?: $ruangan->kapasitas))
                : (int) $ruangan->kapasitas;

            $bonusText = $ruangan->menuBonus
                ->filter(fn (MenuBonusRuangan $b) => $b->menu !== null && $b->jumlah_bonus > 0)
                ->map(fn (MenuBonusRuangan $b): string => $ruangan->jenis_ruangan === 'shared'
                    ? "{$b->jumlah_bonus}x {$b->menu->nama_menu} / kursi"
                    : "{$b->jumlah_bonus}x {$b->menu->nama_menu} / ruangan")
                ->implode(', ');

            return (object) [
                'id' => $ruangan->slug,
                'db_id' => $ruangan->id_ruangan,
                'name' => $ruangan->nama_ruangan,
                'button_label' => 'Pesan '.$ruangan->nama_ruangan,
                'category' => $ruangan->jenis_ruangan,
                'type_label' => $ruangan->jenis_ruangan === 'shared' ? 'Shared Space' : 'Private Room',
                'capacity_label' => $ruangan->jenis_ruangan === 'shared'
                    ? "{$effectiveCapacity} kursi aktif"
                    : "1–{$effectiveCapacity} orang",
                'price' => $hourlyPrice,
                'image' => $this->resolveImageUrl($ruangan->foto_ruangan, 'images/share.jpg'),
                'description' => $ruangan->deskripsi ?? '',
                'facilities' => $ruangan->fasilitas->pluck('nama_fasilitas')->values()->all(),
                'bonus' => $bonusText !== '' ? $bonusText : 'Free Flow Air Mineral (Gratis Rp0)',
            ];
        });

        $activeHold = self::SPACE_BOOKING_ENABLED
            ? $this->findActiveHold($request->user()->id_pengguna)
            : null;

        return view('customer.order-space', [
            'spaces' => $spaces,
            'activeHold' => $activeHold,
            'bookingEnabled' => self::SPACE_BOOKING_ENABLED,
        ]);
    }

    public function show(Request $request, string $id): View|RedirectResponse
    {
        if (! self::SPACE_BOOKING_ENABLED) {
            return redirect()
                ->route('customer.spaces')
                ->with('warning', 'Fitur pemesanan ruangan belum diaktifkan. Saat ini daftar ruangan hanya dapat dilihat.');
        }

        $ruangan = $this->resolveApprovedRoom($id);

        $todayWib = now(AvailabilityService::OPERATIONAL_TZ)->toDateString();
        $requestedDate = (string) $request->query('date', $todayWib);

        $availability = $this->availabilityService->getDailyAvailability($ruangan, $requestedDate);

        // Jika default hari ini semua jam sudah lewat, otomatis pindah ke besok agar UX mulus
        if (! $request->has('date') && collect($availability['time_slots'])->every(fn (array $s): bool => $s['reserved'])) {
            $tomorrowWib = now(AvailabilityService::OPERATIONAL_TZ)->addDay()->toDateString();
            $availability = $this->availabilityService->getDailyAvailability($ruangan, $tomorrowWib);
        }

        $rates = $ruangan->tarif->keyBy('nama_paket');
        $hourlyPrice = (int) (($rates->get('per_jam') ?? $ruangan->tarif->first())?->harga_tarif ?? $ruangan->harga_ruangan ?? 0);
        $sesi4Price = $rates->get('sesi_4_jam') ? (int) $rates->get('sesi_4_jam')->harga_tarif : null;
        $seharian8Price = $rates->get('seharian_8_jam') ? (int) $rates->get('seharian_8_jam')->harga_tarif : null;

        $effectiveCapacity = $availability['effective_capacity'];

        $bonusOptions = $ruangan->menuBonus
            ->filter(fn (MenuBonusRuangan $b) => $b->menu !== null && $b->jumlah_bonus > 0)
            ->map(fn (MenuBonusRuangan $b): array => [
                'id' => (int) $b->id_bonus,
                'name' => $b->menu->nama_menu,
                'description' => $b->menu->deskripsi ?: 'Menu komplimen gratis bawaan ruangan.',
                'image' => $this->resolveImageUrl($b->menu->foto_menu, 'images/americano.jpg'),
                'normal_price' => (int) ($b->menu->harga_promo ?? $b->menu->harga ?? 0),
                'qty_unit' => (int) $b->jumlah_bonus,
                'unit_label' => $ruangan->jenis_ruangan === 'shared' ? 'kursi' : 'ruangan',
                'label' => $ruangan->jenis_ruangan === 'shared'
                    ? "{$b->menu->nama_menu} ({$b->jumlah_bonus}x/kursi · Gratis Rp0)"
                    : "{$b->menu->nama_menu} ({$b->jumlah_bonus}x/ruangan · Gratis Rp0)",
            ])
            ->values()
            ->all();

        $firstAvailableSlot = collect($availability['time_slots'])->firstWhere('reserved', false);
        $defaultHour = $firstAvailableSlot['value'] ?? $availability['open_hour'];

        $firstAvailableSeat = collect($availability['seat_zones'])
            ->flatMap(fn (array $z) => array_merge($z['top'], $z['bottom']))
            ->firstWhere('booked', false);

        $space = (object) [
            'id' => $ruangan->slug,
            'db_id' => $ruangan->id_ruangan,
            'name' => $ruangan->nama_ruangan,
            'jenis_ruangan' => $ruangan->jenis_ruangan,
            'type_label' => ($ruangan->jenis_ruangan === 'shared' ? 'Shared Space' : 'Private Room').' · '.$effectiveCapacity.($ruangan->jenis_ruangan === 'shared' ? ' kursi aktif' : ' orang'),
            'pax_badge' => $ruangan->jenis_ruangan === 'shared' ? "1–{$effectiveCapacity} Kursi" : "1–{$effectiveCapacity} Pax",
            'max_participants' => max(1, $effectiveCapacity),
            'price' => $hourlyPrice,
            'rates' => [
                'per_jam' => $hourlyPrice,
                'sesi_4_jam' => $sesi4Price,
                'seharian_8_jam' => $seharian8Price,
            ],
            'default_seat_id' => $firstAvailableSeat['id'] ?? null,
            'default_seat_code' => $firstAvailableSeat['code'] ?? null,
            'image' => $this->resolveImageUrl($ruangan->foto_ruangan, 'images/share.jpg'),
            'description' => $ruangan->deskripsi ?? '',
            'facilities' => $ruangan->fasilitas->pluck('nama_fasilitas')->values()->all(),
            'bonus_options' => $bonusOptions,
            'zones' => $availability['seat_zones'],
        ];

        $fnbPackages = collect([
            ['id' => '', 'label' => 'Tanpa paket', 'price' => 0],
        ])->concat(
            PaketMenu::query()
                ->where('status_persetujuan', 'disetujui')
                ->where('status_tersedia', true)
                ->orderBy('id_paket_menu')
                ->get()
                ->map(function (PaketMenu $paket): array {
                    $price = (int) ($paket->harga_promo ?? $paket->harga);

                    return [
                        'id' => (int) $paket->id_paket_menu,
                        'label' => $paket->nama_paket.' (+Rp '.number_format($price, 0, ',', '.').')',
                        'price' => $price,
                    ];
                })
        )->values()->all();

        $aturanPoin = AturanPoin::query()->where('status_aktif', true)->first();
        $availablePoints = $this->pricingService->availablePointsFor($request->user());
        $pajakConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);
        $persenPajak = max(0, (float) ($pajakConfig['nilai'] ?? 0));
        $activeHold = $this->findActiveHold($request->user()->id_pengguna);

        return view('customer.order-space-detail', [
            'space' => $space,
            'availability' => $availability,
            'defaultHour' => $defaultHour,
            'timeSlots' => $availability['time_slots'],
            'fnbPackages' => $fnbPackages,
            'availablePoints' => $availablePoints,
            'aturanPoin' => $aturanPoin,
            'persenPajak' => $persenPajak,
            'activeHold' => $activeHold,
        ]);
    }

    public function availability(Request $request, string $id): JsonResponse
    {
        $ruangan = $this->resolveApprovedRoom($id);

        $date = (string) $request->query('date', now(AvailabilityService::OPERATIONAL_TZ)->toDateString());
        $startHour = $request->filled('start_hour') ? (int) $request->query('start_hour') : null;
        $duration = max(1, min(8, (int) $request->query('duration', 1)));

        $availability = $this->availabilityService->getDailyAvailability(
            $ruangan,
            $date,
            $startHour,
            $duration
        );

        $quote = null;
        $quoteError = null;
        try {
            $participants = max(1, (int) $request->query('participants', 1));
            $paketMenuId = $request->filled('paket_menu_id') ? (int) $request->query('paket_menu_id') : null;
            $bonusId = $request->filled('bonus_id') ? (int) $request->query('bonus_id') : null;
            $poinDigunakan = max(0, (int) $request->query('poin_digunakan', 0));

            $rawAddons = $request->query('addons', []);
            $addons = is_array($rawAddons) ? $rawAddons : [];

            $quote = $this->pricingService->calculateQuote(
                ruangan: $ruangan,
                durationHours: $duration,
                jumlahOrang: $participants,
                paketMenuId: $paketMenuId,
                addonItems: $addons,
                bonusId: $bonusId,
                poinDigunakan: $poinDigunakan,
                pelanggan: $request->user()
            );
        } catch (ValidationException $e) {
            $quoteError = collect($e->errors())->flatten()->first();
        }

        return ApiResponse::success([
            'availability' => $availability,
            'quote' => $quote,
            'quote_error' => $quoteError,
        ]);
    }

    public function addons(string $id): View|RedirectResponse
    {
        if (! self::SPACE_BOOKING_ENABLED) {
            return redirect()
                ->route('customer.spaces')
                ->with('warning', 'Fitur pemesanan ruangan belum diaktifkan. Saat ini daftar ruangan hanya dapat dilihat.');
        }

        $ruangan = $this->resolveApprovedRoom($id);
        $perJam = $ruangan->tarif->firstWhere('nama_paket', 'per_jam') ?? $ruangan->tarif->first();
        $hourlyPrice = $perJam ? (int) $perJam->harga_tarif : (int) ($ruangan->harga_ruangan ?? 0);

        $paketItems = PaketMenu::query()
            ->with('kategori')
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_paket_menu')
            ->get()
            ->map(function (PaketMenu $paket): array {
                $price = (int) ($paket->harga_promo ?? $paket->harga);
                $originalPrice = (int) ($paket->harga ?? $price);

                return [
                    'key' => 'paket-'.$paket->id_paket_menu,
                    'type' => 'paket',
                    'id' => (int) $paket->id_paket_menu,
                    'name' => $paket->nama_paket,
                    'description' => $paket->deskripsi ?: 'Paket bundling hemat Pangrango Space.',
                    'category' => $paket->kategori?->nama_kategori ?? 'Paket',
                    'price' => $price,
                    'original_price' => $originalPrice,
                    'image' => $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg'),
                    'default_qty' => 0,
                ];
            });

        $menuItems = Menu::query()
            ->with('kategori')
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_menu')
            ->get()
            ->map(function (Menu $menu): array {
                $price = (int) ($menu->harga_promo ?? $menu->harga);
                $originalPrice = (int) ($menu->harga ?? $price);

                return [
                    'key' => 'menu-'.$menu->id_menu,
                    'type' => 'menu',
                    'id' => (int) $menu->id_menu,
                    'name' => $menu->nama_menu,
                    'description' => $menu->deskripsi ?: 'Sajian pilihan Pangrango Space.',
                    'category' => $menu->kategori?->nama_kategori ?? 'Lainnya',
                    'price' => $price,
                    'original_price' => $originalPrice,
                    'image' => $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg'),
                    'default_qty' => 0,
                ];
            });

        $addonMenus = $paketItems->concat($menuItems)->values()->all();

        $activeCategoryNames = KategoriMenu::query()
            ->where('status_aktif', true)
            ->orderBy('urutan')
            ->orderBy('id_kategori')
            ->pluck('nama_kategori')
            ->values();

        if ($paketItems->isNotEmpty() && ! $activeCategoryNames->contains('Paket')) {
            $activeCategoryNames->prepend('Paket');
        }

        $categories = $activeCategoryNames
            ->prepend('Semua')
            ->unique()
            ->values()
            ->all();

        return view('customer.order-space-addon', [
            'spaceIdentifier' => $ruangan->slug,
            'currentSpace' => [
                'id' => $ruangan->slug,
                'name' => $ruangan->nama_ruangan,
                'price' => $hourlyPrice,
                'seat' => $ruangan->jenis_ruangan === 'shared' ? 'Kursi Dipilih' : 'Ruangan Penuh (Private)',
            ],
            'addonMenus' => $addonMenus,
            'categories' => $categories,
        ]);
    }

    public function store(StoreSpaceBookingRequest $request, string $id): JsonResponse|RedirectResponse
    {
        if (! self::SPACE_BOOKING_ENABLED) {
            $message = 'Fitur pemesanan ruangan belum diaktifkan. Saat ini daftar ruangan hanya dapat dilihat.';

            if ($request->expectsJson()) {
                return ApiResponse::error('FEATURE_DISABLED', $message, 403);
            }

            return redirect()->route('customer.spaces')->with('warning', $message);
        }

        Gate::authorize('createOnline', Transaksi::class);

        $ruangan = $this->resolveApprovedRoom($id);
        $validated = $request->validated();

        $idempotencyKey = $request->header('Idempotency-Key')
            ?: ($validated['idempotency_key'] ?? null);

        try {
            $transaksi = $this->bookingService->createBooking(
                pelanggan: $request->user(),
                ruangan: $ruangan,
                dateYmd: $validated['date'],
                startHour: (int) $validated['start_hour'],
                durationHours: (int) $validated['duration'],
                participants: (int) $validated['participants'],
                seatIds: $validated['seat_ids'] ?? [],
                paketMenuId: isset($validated['paket_menu_id']) ? (int) $validated['paket_menu_id'] : null,
                addonItems: $validated['addons'] ?? [],
                bonusId: isset($validated['bonus_id']) ? (int) $validated['bonus_id'] : null,
                poinDigunakan: (int) ($validated['poin_digunakan'] ?? 0),
                idempotencyKey: $idempotencyKey
            );
        } catch (ConflictHttpException $e) {
            if ($request->expectsJson()) {
                return ApiResponse::error('BOOKING_CONFLICT', $e->getMessage(), 409);
            }

            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        $transaksi->loadMissing(['detailKursi.kursi', 'detailMenu']);

        $seatCodes = $transaksi->detailKursi
            ->map(fn ($dk) => $dk->kursi?->kode_kursi)
            ->filter()
            ->values()
            ->all();

        $paidAddons = $transaksi->detailMenu
            ->filter(fn ($dm): bool => (int) $dm->subtotal > 0)
            ->map(fn ($dm): array => [
                'name' => (string) $dm->nama_item_saat_pesan,
                'qty' => (int) $dm->jumlah,
                'subtotal' => (int) $dm->subtotal,
            ])
            ->values()
            ->all();

        $isConfirmed = $transaksi->status_transaksi === 'terkonfirmasi';
        $receiptUrl = $isConfirmed
            ? route('customer.bookings.receipt', ['transaksi' => $transaksi, 'autoprint' => 1])
            : route('customer.bookings.receipt', $transaksi);

        $payload = [
            'id_transaksi' => $transaksi->id_transaksi,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'nomor_invoice' => $transaksi->nomor_invoice,
            'status_transaksi' => $transaksi->status_transaksi,
            'ruangan' => $transaksi->ruangan?->nama_ruangan,
            'waktu_mulai_wib' => $transaksi->waktu_mulai->copy()->timezone(AvailabilityService::OPERATIONAL_TZ)->format('d M Y, H:i'),
            'waktu_selesai_wib' => $transaksi->waktu_selesai->copy()->timezone(AvailabilityService::OPERATIONAL_TZ)->format('H:i'),
            'kursi' => $seatCodes,
            'addons' => $paidAddons,
            'subtotal_ruangan' => (int) $transaksi->subtotal_ruangan,
            'subtotal_menu' => (int) $transaksi->subtotal_menu,
            'poin_digunakan' => (int) $transaksi->poin_digunakan,
            'nilai_diskon_poin' => (int) $transaksi->nilai_diskon_poin,
            'pajak' => (int) $transaksi->pajak,
            'total_bayar' => (int) $transaksi->total_bayar,
            'batas_waktu_bayar_wib' => $transaksi->batas_waktu_bayar?->copy()->timezone(AvailabilityService::OPERATIONAL_TZ)->format('H:i:s').' WIB',
            'pay_url' => route('customer.bookings.pay', $transaksi),
            'receipt_url' => $receiptUrl,
            'auto_print' => $isConfirmed,
            'cancel_url' => route('customer.spaces.cancel-hold', $transaksi),
            'orders_url' => route('customer.orders'),
        ];

        if ($request->expectsJson()) {
            return ApiResponse::success($payload, ['hold_minutes' => 15], 201);
        }

        if ($isConfirmed) {
            return redirect()
                ->route('customer.bookings.receipt', ['transaksi' => $transaksi, 'autoprint' => 1])
                ->with('auto_print_receipt', true)
                ->with('success', "Pesanan {$transaksi->kode_transaksi} terkonfirmasi!");
        }

        return redirect()
            ->route('customer.spaces.detail', $ruangan->slug)
            ->with('booking_created', $payload)
            ->with('success', "Pesanan {$transaksi->kode_transaksi} berhasil dibuat!");
    }

    public function cancelHold(Request $request, Transaksi $transaksi): JsonResponse|RedirectResponse
    {
        if (! self::SPACE_BOOKING_ENABLED) {
            $message = 'Fitur pemesanan ruangan belum diaktifkan.';

            if ($request->expectsJson()) {
                return ApiResponse::error('FEATURE_DISABLED', $message, 403);
            }

            return redirect()->route('customer.spaces')->with('warning', $message);
        }

        Gate::authorize('cancelHold', $transaksi);

        try {
            $updated = $this->bookingService->cancelHold($transaksi, $request->user());
        } catch (ConflictHttpException $e) {
            if ($request->expectsJson()) {
                return ApiResponse::error('INVALID_STATE', $e->getMessage(), 409);
            }

            return back()->with('warning', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return ApiResponse::success([
                'kode_transaksi' => $updated->kode_transaksi,
                'status_transaksi' => $updated->status_transaksi,
            ]);
        }

        return back()->with('success', "Pesanan {$updated->kode_transaksi} berhasil dibatalkan. Slot ruangan dan poin Anda telah dilepas kembali.");
    }

    private function resolveApprovedRoom(string $identifier): Ruangan
    {
        $query = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with([
                'tarif' => fn ($q) => $q->whereNull('berlaku_sampai'),
                'fasilitas',
                'menuBonus' => fn ($q) => $q->where('status_aktif', true)->with('menu'),
            ]);

        $ruangan = (clone $query)->where('slug', $identifier)->first();

        if ($ruangan === null && ctype_digit($identifier)) {
            $ruangan = (clone $query)->where('id_ruangan', (int) $identifier)->first();
        }

        if ($ruangan === null) {
            abort(404);
        }

        return $ruangan;
    }

    private function findActiveHold(int $penggunaId): ?Transaksi
    {
        return Transaksi::query()
            ->with(['ruangan', 'detailKursi.kursi'])
            ->where('id_pelanggan', $penggunaId)
            ->where('status_transaksi', 'menunggu_pembayaran')
            ->where('batas_waktu_bayar', '>', now())
            ->orderByDesc('id_transaksi')
            ->first();
    }

    private function resolveImageUrl(?string $path, string $fallback): string
    {
        $target = filled($path) ? $path : $fallback;

        if (Str::startsWith($target, ['http://', 'https://', '/'])) {
            return $target;
        }

        return asset($target);
    }
}
