<?php

namespace App\Http\Controllers;

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PaketMenu;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Ruangan;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use App\Services\GuestOrderService;
use App\Services\PricingService;
use App\Services\TableQrService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GuestOrderController extends Controller
{
    public function __construct(
        private readonly CustomerContext $context,
        private readonly AvailabilityService $availabilityService,
        private readonly PricingService $pricingService,
        private readonly GuestOrderService $guestOrderService,
        private readonly TableQrService $tableQrService,
    ) {}

    public function menu(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user instanceof Pengguna && $user->peran === Pengguna::PERAN_PELANGGAN) {
            return redirect()->route('customer.menu');
        }

        $ruangans = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with(['kursi' => fn ($q) => $q->where('status_aktif', true)->orderBy('kode_kursi')])
            ->orderBy('id_ruangan')
            ->get();

        $cafeTables = collect($this->tableQrService->cafeCatalog())
            ->map(fn (array $table): array => [
                'code' => $table['menu_code'],
                'label' => $table['menu_label'],
                'area' => $table['area'],
                'zone' => $table['zone'],
                'booked' => false,
            ])
            ->values()
            ->all();

        $coworkRooms = $ruangans->map(fn (Ruangan $r): array => [
            'id' => (int) $r->id_ruangan,
            'name' => $r->nama_ruangan,
            'jenis_ruangan' => $r->jenis_ruangan,
            'seats' => $r->jenis_ruangan === 'shared'
                ? $r->kursi->map(fn ($k): array => [
                    'code' => $k->kode_kursi,
                    'booked' => false,
                ])->values()->all()
                : [],
        ])->values()->all();

        $serviceData = [
            'cafe' => [
                'label' => 'Cafe',
                'desc' => 'Dine-in area kafe · pilih nomor meja',
                'enabled' => true,
                'locations' => ['Area Cafe Indoor', 'Area Cafe Outdoor'],
                'tables' => $cafeTables,
            ],
            'cowork' => [
                'label' => 'Coworking Space',
                'desc' => 'Antar ke ruangan Private atau kursi Shared Anda',
                'enabled' => count($coworkRooms) > 0,
                'rooms' => $coworkRooms,
            ],
        ];

        $kategoriList = KategoriMenu::query()
            ->where('status_aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        $categories = collect([['slug' => 'semua', 'label' => 'Semua']])
            ->merge($kategoriList->map(fn (KategoriMenu $k): array => [
                'slug' => $k->slug,
                'label' => $k->nama_kategori,
            ]))
            ->values()
            ->all();

        $menuItems = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->with('kategori')
            ->orderBy('id_menu')
            ->get()
            ->map(function (Menu $m): object {
                $meta = is_array($m->label_menu) ? $m->label_menu : [];
                $servings = collect(is_array($meta['servings'] ?? null) ? $meta['servings'] : [])
                    ->map(fn ($s): string => is_array($s) ? (string) ($s['label'] ?? '') : (string) $s)
                    ->filter()
                    ->values()
                    ->all();

                return (object) [
                    'id' => 'menu-'.$m->id_menu,
                    'name' => $m->nama_menu,
                    'description' => $m->deskripsi ?: 'Sajian pilihan Pangrango Space.',
                    'price' => (int) ($m->harga_promo ?? $m->harga ?? 0),
                    'category' => $m->kategori?->nama_kategori ?? 'Menu',
                    'category_slug' => $m->kategori?->slug ?? 'menu',
                    'image' => $this->context->resolveImage($m->foto_menu, 'images/latte.jpg'),
                    'servings' => $servings,
                ];
            });

        $paketItems = PaketMenu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->with('kategori')
            ->orderBy('id_paket_menu')
            ->get()
            ->map(fn (PaketMenu $p): object => (object) [
                'id' => 'paket-'.$p->id_paket_menu,
                'name' => $p->nama_paket,
                'description' => $p->deskripsi ?: 'Paket bundling spesial Pangrango Space.',
                'price' => (int) ($p->harga_promo ?? $p->harga ?? 0),
                'category' => $p->kategori?->nama_kategori ?? 'Paket',
                'category_slug' => $p->kategori?->slug ?? 'paket',
                'image' => $this->context->resolveImage($p->foto_paket, 'images/sandwich.jpg'),
                'servings' => [],
            ]);

        $menus = $paketItems->concat($menuItems)->values();

        $lockedTable = $this->tableQrService->getLockedTable($request);
        $existingDraft = $this->guestOrderService->getDraft($request);
        $menuDraft = ($existingDraft !== null && ($existingDraft['type'] ?? null) === 'menu')
            ? $existingDraft
            : null;

        return view('public.order-menu', [
            'serviceData' => $serviceData,
            'categories' => $categories,
            'menus' => $menus,
            'lockedTable' => $lockedTable,
            'menuDraft' => $menuDraft,
        ]);
    }

    public function checkoutMenu(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'service_type' => ['nullable', 'in:cafe,cowork'],
            'room_type' => ['nullable', 'in:shared,private,cafe,cowork'],
            'room_id' => ['nullable', 'integer', 'exists:ruangan,id_ruangan'],
            'location' => ['nullable', 'string', 'max:150'],
            'seat' => ['nullable', 'string', 'max:40'],
            'table_number' => ['nullable', 'string', 'max:40'],
            'nomor_meja' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.variant' => ['nullable', 'string', 'max:100'],
        ], [
            'items.required' => 'Pilih minimal 1 menu sebelum melanjutkan ke pembayaran.',
            'items.min' => 'Pilih minimal 1 menu sebelum melanjutkan ke pembayaran.',
        ]);

        try {
            $draft = $this->guestOrderService->buildMenuDraft($request, $validated);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => collect($e->errors())->flatten()->first() ?: 'Validasi pesanan menu gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withInput()->withErrors($e->errors());
        }

        $user = $request->user();
        if ($user instanceof Pengguna && $user->peran === Pengguna::PERAN_PELANGGAN) {
            $this->guestOrderService->storeDraft($request, $draft);
            $transaksi = $this->guestOrderService->convertDraftToTransaction($request, $user);

            if ($transaksi !== null) {
                $payUrl = route('customer.bookings.pay', $transaksi);
                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => true,
                        'redirect_url' => $payUrl,
                        'message' => "Pesanan {$transaksi->kode_transaksi} berhasil dibuat. Melanjutkan ke pembayaran...",
                    ]);
                }

                return redirect()->to($payUrl);
            }
        }

        $savedDraft = $this->guestOrderService->storeDraft($request, $draft);
        $message = 'Pesanan Anda telah disimpan! Silakan masuk atau daftar terlebih dahulu untuk melanjutkan ke pembayaran.';

        $request->session()->flash('warning', $message);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'requires_login' => true,
                'redirect_url' => route('login'),
                'draft' => $savedDraft,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('login')
            ->with('warning', $message);
    }

    public function space(Request $request, string $id): View|RedirectResponse
    {
        $ruangan = $this->resolveApprovedRoom($id);

        $user = $request->user();
        if ($user instanceof Pengguna && $user->peran === Pengguna::PERAN_PELANGGAN) {
            return redirect()->route('customer.spaces.detail', $ruangan->slug);
        }

        $todayWib = now(AvailabilityService::OPERATIONAL_TZ)->toDateString();
        $requestedDate = (string) $request->query('date', $todayWib);

        $availability = $this->availabilityService->getDailyAvailability($ruangan, $requestedDate);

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
            ->filter(fn (MenuBonusRuangan $b): bool => $b->menu !== null && $b->jumlah_bonus > 0)
            ->map(fn (MenuBonusRuangan $b): array => [
                'id' => (int) $b->id_bonus,
                'name' => $b->menu->nama_menu,
                'description' => $b->menu->deskripsi ?: 'Menu komplimen gratis bawaan ruangan.',
                'image' => $this->resolveImageUrl($b->menu->foto_menu, 'images/americano.jpg'),
                'normal_price' => (int) ($b->menu->harga_promo ?? $b->menu->harga ?? 0),
                'qty_unit' => (int) $b->jumlah_bonus,
                'unit_label' => $ruangan->jenis_ruangan === 'shared' ? 'kursi' : 'ruangan',
            ])
            ->values()
            ->all();

        $firstAvailableSlot = collect($availability['time_slots'])->firstWhere('reserved', false);
        $defaultHour = $firstAvailableSlot['value'] ?? $availability['open_hour'];

        $firstAvailableSeat = collect($availability['seat_zones'])
            ->flatMap(fn (array $z): array => array_merge($z['top'], $z['bottom']))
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

        $addonMenus = $this->loadPublicAddonItems();

        $pajakConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);
        $persenPajak = max(0, (float) ($pajakConfig['nilai'] ?? 0));

        $existingDraft = $this->guestOrderService->getDraft($request);
        $spaceDraft = ($existingDraft !== null
            && ($existingDraft['type'] ?? null) === 'space'
            && (int) ($existingDraft['room_id'] ?? 0) === (int) $ruangan->id_ruangan)
            ? $existingDraft
            : null;

        return view('public.order-space', [
            'space' => $space,
            'availability' => $availability,
            'defaultHour' => $defaultHour,
            'addonMenus' => $addonMenus,
            'persenPajak' => $persenPajak,
            'spaceDraft' => $spaceDraft,
        ]);
    }

    public function spaceAvailability(Request $request, string $id): JsonResponse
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
            $rawAddons = $request->query('addons', []);
            $addons = is_array($rawAddons) ? $rawAddons : [];

            $quote = $this->pricingService->calculateQuote(
                ruangan: $ruangan,
                durationHours: $duration,
                jumlahOrang: $participants,
                paketMenuId: $paketMenuId,
                addonItems: $addons,
                bonusId: $bonusId,
                poinDigunakan: 0,
                pelanggan: null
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

    public function checkoutSpace(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $ruangan = $this->resolveApprovedRoom($id);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'duration' => ['required', 'integer', 'between:1,8'],
            'participants' => ['required', 'integer', 'min:1', 'max:100'],
            'seat_ids' => ['nullable', 'array'],
            'seat_ids.*' => ['integer', 'min:1'],
            'paket_menu_id' => ['nullable', 'integer', 'min:1'],
            'bonus_id' => ['nullable', 'integer', 'min:1'],
            'addons' => ['nullable', 'array'],
            'addons.*.id_menu' => ['nullable', 'integer', 'min:1', 'required_without:addons.*.id_paket_menu'],
            'addons.*.id_paket_menu' => ['nullable', 'integer', 'min:1', 'required_without:addons.*.id_menu'],
            'addons.*.qty' => ['required_with:addons', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'agree_snk' => ['accepted'],
        ], [
            'date.required' => 'Tanggal penggunaan wajib dipilih.',
            'start_hour.required' => 'Jam mulai wajib dipilih.',
            'duration.between' => 'Durasi pemesanan harus antara 1 sampai 8 jam.',
            'agree_snk.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan sebelum melanjutkan ke pembayaran.',
        ]);

        try {
            $draft = $this->guestOrderService->buildSpaceDraft($request, $ruangan, $validated);
        } catch (ConflictHttpException $e) {
            if ($request->expectsJson()) {
                return ApiResponse::error('BOOKING_CONFLICT', $e->getMessage(), 409);
            }

            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => collect($e->errors())->flatten()->first() ?: 'Validasi pemesanan ruangan gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withInput()->withErrors($e->errors());
        }

        $user = $request->user();
        if ($user instanceof Pengguna && $user->peran === Pengguna::PERAN_PELANGGAN) {
            $this->guestOrderService->storeDraft($request, $draft);
            try {
                $transaksi = $this->guestOrderService->convertDraftToTransaction($request, $user);
                if ($transaksi !== null) {
                    $payUrl = route('customer.bookings.pay', $transaksi);
                    if ($request->expectsJson()) {
                        return response()->json([
                            'ok' => true,
                            'redirect_url' => $payUrl,
                            'message' => "Booking {$transaksi->kode_transaksi} berhasil dibuat. Melanjutkan ke pembayaran...",
                        ]);
                    }

                    return redirect()->to($payUrl);
                }
            } catch (ConflictHttpException $e) {
                $this->guestOrderService->clearDraft($request);
                if ($request->expectsJson()) {
                    return ApiResponse::error('BOOKING_CONFLICT', $e->getMessage(), 409);
                }

                return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
            }
        }

        $savedDraft = $this->guestOrderService->storeDraft($request, $draft);
        $message = 'Detail booking ruangan Anda telah disimpan! Silakan masuk atau daftar terlebih dahulu untuk melanjutkan ke pembayaran.';

        $request->session()->flash('warning', $message);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'requires_login' => true,
                'redirect_url' => route('login'),
                'draft' => $savedDraft,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('login')
            ->with('warning', $message);
    }

    public function cancelDraft(Request $request): JsonResponse|RedirectResponse
    {
        $this->guestOrderService->clearDraft($request);

        $message = 'Draf pesanan tamu dibatalkan. Silakan masuk atau daftar seperti biasa.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
            ]);
        }

        $targetRoute = $request->input('redirect_to') === 'register' ? 'register' : 'login';

        return redirect()
            ->route($targetRoute)
            ->with('success', $message);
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

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadPublicAddonItems(): array
    {
        $paketItems = PaketMenu::query()
            ->with('kategori')
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_paket_menu')
            ->get()
            ->map(function (PaketMenu $paket): array {
                $price = (int) ($paket->harga_promo ?? $paket->harga);

                return [
                    'key' => 'paket-'.$paket->id_paket_menu,
                    'type' => 'paket',
                    'id' => (int) $paket->id_paket_menu,
                    'name' => $paket->nama_paket,
                    'category' => $paket->kategori?->nama_kategori ?? 'Paket',
                    'price' => $price,
                    'image' => $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg'),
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

                return [
                    'key' => 'menu-'.$menu->id_menu,
                    'type' => 'menu',
                    'id' => (int) $menu->id_menu,
                    'name' => $menu->nama_menu,
                    'category' => $menu->kategori?->nama_kategori ?? 'Menu',
                    'price' => $price,
                    'image' => $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg'),
                ];
            });

        return $paketItems->concat($menuItems)->values()->all();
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
