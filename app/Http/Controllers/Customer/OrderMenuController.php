<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\MutasiPoin;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Poin;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use App\Services\MidtransPaymentService;
use App\Services\OrderNumberService;
use App\Services\PricingService;
use App\Services\TableQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderMenuController extends Controller
{
    public function __construct(
        private readonly CustomerContext $context,
        private readonly PricingService $pricingService,
        private readonly MidtransPaymentService $midtransService,
        private readonly TableQrService $tableQrService,
        private readonly OrderNumberService $orderNumberService,
    ) {}

    public function index(Request $request): View
    {
        $pelanggan = $this->context->currentPelanggan();
        $aturanPoin = $this->context->activeAturanPoin();
        $availablePoints = $this->pricingService->availablePointsFor($pelanggan);

        $ruangans = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with(['kursi' => fn ($q) => $q->where('status_aktif', true)->orderBy('kode_kursi')])
            ->orderBy('id_ruangan')
            ->get();

        // Area Cafe: nomor meja indoor (IN-01..IN-08) & outdoor (OUT-01..OUT-04) sinkron dengan katalog QR Meja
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

        // Coworking Space: seluruh ruangan aktif (Private & Shared beserta kursi aktifnya)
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
            ->merge($kategoriList->map(fn (KategoriMenu $k) => [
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
            ->map(fn (Menu $m) => (object) [
                'id' => 'menu-'.$m->id_menu,
                'name' => $m->nama_menu,
                'description' => $m->deskripsi ?: 'Sajian pilihan Pangrango Space.',
                'price' => (int) ($m->harga_promo ?? $m->harga ?? 0),
                'category' => $m->kategori?->nama_kategori ?? 'Menu',
                'category_slug' => $m->kategori?->slug ?? 'menu',
                'image' => $this->context->resolveImage($m->foto_menu, 'images/latte.jpg'),
            ]);

        $paketItems = PaketMenu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->with('kategori')
            ->orderBy('id_paket_menu')
            ->get()
            ->map(fn (PaketMenu $p) => (object) [
                'id' => 'paket-'.$p->id_paket_menu,
                'name' => $p->nama_paket,
                'description' => $p->deskripsi ?: 'Paket bundling spesial Pangrango Space.',
                'price' => (int) ($p->harga_promo ?? $p->harga ?? 0),
                'category' => $p->kategori?->nama_kategori ?? 'Paket',
                'category_slug' => $p->kategori?->slug ?? 'paket',
                'image' => $this->context->resolveImage($p->foto_paket, 'images/sandwich.jpg'),
            ]);

        $menus = $paketItems->concat($menuItems)->values();

        return view('customer.order-menu', [
            'customer' => $this->context->sidebarCustomer(),
            'serviceData' => $serviceData,
            'categories' => $categories,
            'menus' => $menus,
            'lockedTable' => $this->tableQrService->getLockedTable($request),
            'pointConfig' => [
                'available' => $availablePoints,
                'rupiah_per_point' => max(1, (int) $aturanPoin->nilai_rupiah_per_poin),
                'max_discount_pct' => (int) $aturanPoin->maksimal_persen_potong,
                'nominal_per_point' => max(1, (int) $aturanPoin->nominal_per_poin),
                'points_per_step' => max(1, (int) $aturanPoin->poin_diperoleh),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $rawMethod = is_string($request->input('payment_method')) ? $request->input('payment_method') : null;
        $rawChannel = is_string($request->input('payment_channel')) ? $request->input('payment_channel') : null;
        if (MidtransPaymentService::isBlockedPaymentMethod($rawMethod, null, $rawChannel)) {
            return response()->json([
                'ok' => false,
                'message' => 'Pembayaran melalui DANA tidak diperbolehkan oleh sistem.',
                'errors' => [
                    'payment_method' => ['Pembayaran melalui DANA tidak diperbolehkan oleh sistem.'],
                ],
            ], 422);
        }

        $validated = $request->validate([
            'service_type' => ['nullable', 'in:cafe,cowork'],
            'room_type' => ['nullable', 'in:shared,private,cafe,cowork'],
            'room_id' => ['nullable', 'integer', 'exists:ruangan,id_ruangan'],
            'location' => ['nullable', 'string', 'max:150'],
            'seat' => ['nullable', 'string', 'max:40'],
            'table_number' => ['nullable', 'string', 'max:40'],
            'nomor_meja' => ['nullable', 'string', 'max:40'],
            'poin_digunakan' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'in:midtrans,kartu_bank,e_wallet,internal_zero,poin'],
            'payment_channel' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'payment_method.in' => 'Metode pembayaran harus Kartu Bank atau E-Wallet.',
        ]);

        if (Str::contains(Str::lower((string) ($validated['payment_channel'] ?? '')), 'dana')) {
            return response()->json([
                'ok' => false,
                'message' => 'Pembayaran melalui DANA tidak tersedia. Silakan gunakan metode pembayaran lain.',
            ], 422);
        }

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
        $authoritativeLocation = filled($enforced['location']) ? (string) $enforced['location'] : 'Area Cafe Indoor';
        $authoritativeSeat = filled($enforced['seat']) ? (string) $enforced['seat'] : null;
        $authoritativeRoomId = $enforced['room_id'];

        $ruangan = null;
        if ($serviceType === 'cowork') {
            if (! empty($authoritativeRoomId)) {
                $ruangan = Ruangan::query()
                    ->where('id_ruangan', (int) $authoritativeRoomId)
                    ->where('status_aktif', true)
                    ->where('status_persetujuan', 'disetujui')
                    ->first();
            }

            $ruangan ??= Ruangan::query()
                ->where('status_aktif', true)
                ->where('status_persetujuan', 'disetujui')
                ->where('nama_ruangan', $authoritativeLocation)
                ->first();

            if ($ruangan === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Ruangan coworking yang dipilih tidak ditemukan atau sedang tidak aktif.',
                ], 422);
            }

            // Jika ruangan coworking bertipe shared, kursi wajib dipilih; jika private, tidak perlu kursi
            if ($ruangan->jenis_ruangan === 'shared' && blank($authoritativeSeat)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Silakan pilih nomor kursi terlebih dahulu untuk ruangan Shared.',
                ], 422);
            }
        } else {
            // Layanan Cafe: kaitkan ke ruangan shared pertama yang tersedia sebagai referensi FK id_ruangan
            $ruangan = Ruangan::query()
                ->where('status_aktif', true)
                ->where('status_persetujuan', 'disetujui')
                ->where('jenis_ruangan', 'shared')
                ->first()
                ?? Ruangan::query()->first();
        }

        if (! $ruangan) {
            return response()->json([
                'ok' => false,
                'message' => 'Data ruangan belum tersedia di database. Silakan isi tabel ruangan terlebih dahulu.',
            ], 422);
        }

        $resolvedItems = [];
        $subtotalMenu = 0;

        foreach ($validated['items'] as $entry) {
            $rawId = (string) $entry['id'];
            $qty = (int) $entry['qty'];

            if (Str::startsWith($rawId, 'paket-')) {
                $paketId = (int) Str::after($rawId, 'paket-');
                $paket = PaketMenu::query()->find($paketId);
                if (! $paket) {
                    continue;
                }
                $harga = (int) ($paket->harga_promo ?? $paket->harga ?? 0);
                $lineSubtotal = $harga * $qty;
                $subtotalMenu += $lineSubtotal;

                $resolvedItems[] = [
                    'id_menu' => null,
                    'id_paket_menu' => $paket->id_paket_menu,
                    'nama_item_saat_pesan' => $paket->nama_paket,
                    'jumlah' => $qty,
                    'harga_satuan_saat_pesan' => $harga,
                    'subtotal' => $lineSubtotal,
                ];
            } else {
                $menuId = (int) (Str::startsWith($rawId, 'menu-') ? Str::after($rawId, 'menu-') : $rawId);
                $menu = Menu::query()->find($menuId);
                if (! $menu) {
                    continue;
                }
                $harga = (int) ($menu->harga_promo ?? $menu->harga ?? 0);
                $lineSubtotal = $harga * $qty;
                $subtotalMenu += $lineSubtotal;

                $resolvedItems[] = [
                    'id_menu' => $menu->id_menu,
                    'id_paket_menu' => null,
                    'nama_item_saat_pesan' => $menu->nama_menu,
                    'jumlah' => $qty,
                    'harga_satuan_saat_pesan' => $harga,
                    'subtotal' => $lineSubtotal,
                ];
            }
        }

        if (empty($resolvedItems)) {
            return response()->json([
                'ok' => false,
                'message' => 'Item menu yang dipilih tidak ditemukan di database.',
            ], 422);
        }

        $requestedPoints = max(0, (int) ($validated['poin_digunakan'] ?? 0));

        try {
            $result = DB::transaction(function () use ($enforced, $authoritativeLocation, $authoritativeSeat, $serviceType, $ruangan, $resolvedItems, $subtotalMenu, $requestedPoints): array {
                $pelanggan = $this->context->currentPelanggan();
                $aturan = $this->context->activeAturanPoin();
                $poinRecord = $this->context->currentPoin($pelanggan);
                $now = now(AvailabilityService::OPERATIONAL_TZ);

                // Lock record poin agar anti double-spend
                $lockedPoin = Poin::query()
                    ->where('id_poin', $poinRecord->id_poin)
                    ->lockForUpdate()
                    ->firstOrFail();

                $poinDigunakan = 0;
                $nilaiDiskonPoin = 0;

                if ($requestedPoints > 0) {
                    $availablePoints = $this->pricingService->availablePointsFor($pelanggan);
                    if ($requestedPoints > $availablePoints) {
                        throw ValidationException::withMessages([
                            'poin_digunakan' => "Saldo poin tersedia Anda hanya {$availablePoints} poin.",
                        ]);
                    }

                    $rupiahPerPoint = max(1, (int) $aturan->nilai_rupiah_per_poin);
                    $maxPct = max(0, min(100, (int) $aturan->maksimal_persen_potong));
                    if ($maxPct >= 100) {
                        $maxDiscountAmount = $subtotalMenu;
                        $maxAllowedPoints = $subtotalMenu > 0 ? (int) ceil($subtotalMenu / $rupiahPerPoint) : 0;
                    } else {
                        $maxDiscountAmount = (int) floor($subtotalMenu * $maxPct / 100);
                        $maxAllowedPoints = (int) floor($maxDiscountAmount / $rupiahPerPoint);
                    }

                    if ($requestedPoints > $maxAllowedPoints) {
                        throw ValidationException::withMessages([
                            'poin_digunakan' => $maxPct >= 100
                                ? "Maksimal penukaran poin untuk total transaksi ini adalah {$maxAllowedPoints} poin."
                                : "Maksimal potongan poin adalah {$maxPct}% dari subtotal (maks {$maxAllowedPoints} poin).",
                        ]);
                    }

                    $poinDigunakan = $requestedPoints;
                    $nilaiDiskonPoin = min($maxDiscountAmount, $requestedPoints * $rupiahPerPoint);
                }

                $totalBayar = max(0, $subtotalMenu - $nilaiDiskonPoin);
                $isZeroTotal = $totalBayar === 0;
                $kode = $this->context->generateUniqueCode('MNU');
                $invoice = $isZeroTotal ? $this->orderNumberService->generateInvoiceNumber() : null;

                $holdMinutesCfg = PengaturanSistem::nilai('durasi_hold_menit', ['nilai' => 15]);
                $holdMinutes = max(1, (int) ($holdMinutesCfg['nilai'] ?? 15));
                $batasWaktuBayar = $isZeroTotal ? null : $now->copy()->addMinutes($holdMinutes);

                if ($isZeroTotal) {
                    $paymentMethod = 'internal_zero';
                    $paymentChannel = 'Gratis (Poin)';
                    $paymentLabel = 'Poin Loyalitas (Gratis Rp0 · Tanpa Midtrans)';
                } else {
                    $paymentMethod = 'midtrans';
                    $paymentChannel = 'Midtrans Snap';
                    $paymentLabel = 'Midtrans Snap';
                }

                $effectiveSeat = ($serviceType === 'cowork' && $ruangan->jenis_ruangan === 'private')
                    ? null
                    : (filled($authoritativeSeat) ? trim((string) $authoritativeSeat) : null);

                $lokasiAntar = $serviceType === 'cowork'
                    ? $ruangan->nama_ruangan
                    : $authoritativeLocation;

                $transaksi = Transaksi::create([
                    'kode_transaksi' => $kode,
                    'nomor_invoice' => $invoice,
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
                    'poin_digunakan' => $poinDigunakan,
                    'nilai_diskon_poin' => $nilaiDiskonPoin,
                    'pajak' => 0,
                    'poin_didapatkan' => 0,
                    'total_bayar' => $totalBayar,
                    'snapshot_harga' => [
                        'tipe_pesanan' => 'menu',
                        'service_type' => $serviceType,
                        'room_type' => $serviceType === 'cowork' ? $ruangan->jenis_ruangan : 'cafe',
                        'lokasi_antar' => $lokasiAntar,
                        'kode_kursi' => $effectiveSeat,
                        'nomor_meja' => $effectiveSeat,
                        'table_locked' => (bool) $enforced['locked'],
                        'locked_table_code' => $enforced['code'],
                        'metode_pembayaran' => $paymentMethod,
                        'channel_pembayaran' => $paymentChannel,
                        'penyedia' => $isZeroTotal ? 'internal' : 'midtrans',
                        'poin' => [
                            'versi_aturan' => (int) $aturan->versi,
                            'poin_digunakan' => $poinDigunakan,
                            'nilai_rupiah_per_poin' => (int) $aturan->nilai_rupiah_per_poin,
                            'nilai_diskon_poin' => $nilaiDiskonPoin,
                        ],
                        'items' => $resolvedItems,
                    ],
                    'status_transaksi' => $isZeroTotal ? 'terkonfirmasi' : 'menunggu_pembayaran',
                    'batas_waktu_bayar' => $batasWaktuBayar,
                    'jumlah_reschedule' => 0,
                    'waktu_setuju_snk' => $now,
                ]);

                foreach ($resolvedItems as $item) {
                    DetailTransaksiMenu::create([
                        'id_transaksi' => $transaksi->id_transaksi,
                        'id_menu' => $item['id_menu'],
                        'id_paket_menu' => $item['id_paket_menu'],
                        'id_bonus' => null,
                        'nama_item_saat_pesan' => $item['nama_item_saat_pesan'],
                        'jumlah' => $item['jumlah'],
                        'jumlah_gratis' => 0,
                        'harga_satuan_saat_pesan' => $item['harga_satuan_saat_pesan'],
                        'subtotal' => $item['subtotal'],
                        'status_penyajian' => $isZeroTotal ? 'diproses' : 'menunggu',
                    ]);
                }

                $pembayaran = Pembayaran::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'kode_order' => 'ORD-'.$kode,
                    'penyedia_pembayaran' => $isZeroTotal ? 'internal' : 'midtrans',
                    'metode_pembayaran' => $isZeroTotal ? 'internal_zero' : null,
                    'jumlah_dibayar' => $totalBayar,
                    'mata_uang' => 'IDR',
                    'status_pembayaran' => $isZeroTotal ? 'lunas' : 'menunggu',
                    'waktu_bayar' => $isZeroTotal ? $now : null,
                    'batas_waktu_bayar' => $batasWaktuBayar,
                    'kunci_idempoten' => 'idem-'.$kode.'-'.Str::random(8),
                    'id_pencatat' => $pelanggan->id_pengguna,
                ]);

                // Jika gratis (Rp0): langsung potong poin & catat mutasi. Jika berbayar Midtrans: tahan poin sampai settlement.
                if ($poinDigunakan > 0) {
                    if ($isZeroTotal) {
                        TahanPoin::query()->create([
                            'id_poin' => $lockedPoin->id_poin,
                            'id_transaksi' => $transaksi->id_transaksi,
                            'jumlah_poin' => $poinDigunakan,
                            'status_tahan' => 'terpakai',
                            'waktu_kedaluwarsa' => $now->copy()->addMinutes($holdMinutes),
                        ]);

                        $lockedPoin->decrement('total_poin', $poinDigunakan);

                        MutasiPoin::query()->create([
                            'id_poin' => $lockedPoin->id_poin,
                            'id_transaksi' => $transaksi->id_transaksi,
                            'kunci_kejadian' => "TUKAR-{$transaksi->id_transaksi}",
                            'perubahan_poin' => -1 * $poinDigunakan,
                            'jenis_mutasi' => 'tukar',
                            'versi_aturan' => (int) $aturan->versi,
                            'keterangan' => "Penukaran poin untuk pesanan menu {$kode} (Gratis Rp0)",
                            'id_pelaku' => $pelanggan->id_pengguna,
                            'waktu_kejadian' => $now,
                        ]);
                    } else {
                        TahanPoin::query()->create([
                            'id_poin' => $lockedPoin->id_poin,
                            'id_transaksi' => $transaksi->id_transaksi,
                            'jumlah_poin' => $poinDigunakan,
                            'status_tahan' => 'ditahan',
                            'waktu_kedaluwarsa' => $batasWaktuBayar,
                        ]);
                    }
                }

                RiwayatStatusTransaksi::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'status_sebelumnya' => null,
                    'status_sesudahnya' => $transaksi->status_transaksi,
                    'id_pelaku' => $pelanggan->id_pengguna,
                    'alasan' => $isZeroTotal
                        ? 'Pesanan menu terkonfirmasi otomatis (total Rp0 dari potongan poin tanpa Midtrans)'
                        : 'Pesanan menu dibuat, menunggu pembayaran via '.$paymentLabel,
                    'waktu_kejadian' => $now,
                ]);

                // Penambahan poin untuk pesanan online hanya terjadi setelah status pembayaran Midtrans berhasil (settlement/capture+accept)
                $pointsEarned = 0;
                $updatedAvailablePoints = $this->pricingService->availablePointsFor($pelanggan);

                return [
                    'transaksi' => $transaksi,
                    'pembayaran' => $pembayaran,
                    'kode' => $kode,
                    'total' => $totalBayar,
                    'is_zero' => $isZeroTotal,
                    'payment_method' => $paymentMethod,
                    'payment_channel' => $paymentChannel,
                    'payment_label' => $paymentLabel,
                    'points_used' => $poinDigunakan,
                    'points_discount' => $nilaiDiskonPoin,
                    'points_earned' => $pointsEarned,
                    'available_points' => $updatedAvailablePoints,
                    'table_locked' => (bool) $enforced['locked'],
                    'table_code' => $effectiveSeat,
                    'location' => $lokasiAntar,
                ];
            });
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Validasi pesanan menu gagal.',
                'errors' => $e->errors(),
            ], 422);
        }

        /** @var Transaksi $transaksi */
        $transaksi = $result['transaksi'];
        /** @var Pembayaran $pembayaran */
        $pembayaran = $result['pembayaran'];

        $snap = null;
        if (! $result['is_zero']) {
            // Meminta Snap Token Midtrans di luar DB transaction
            $snap = $this->midtransService->ensureSnapToken($pembayaran, $transaksi);
        } else {
            $this->tableQrService->clearLock($request);
            $this->context->armOneTimeCustomerReceiptAlert($request, $transaksi);
        }

        $notes = [];
        if ($result['points_used'] > 0) {
            $notes[] = "tukar {$result['points_used']} poin";
        }
        if ($result['points_earned'] > 0) {
            $notes[] = "+{$result['points_earned']} Poin";
        }
        $pointNote = count($notes) > 0 ? ' ('.implode(', ', $notes).')' : '';

        return response()->json([
            'ok' => true,
            'requires_payment' => ! $result['is_zero'],
            'kode_transaksi' => $result['kode'],
            'total_bayar' => $result['total'],
            'payment_method' => $result['payment_method'],
            'payment_channel' => $result['payment_channel'],
            'points_used' => $result['points_used'],
            'points_discount' => $result['points_discount'],
            'points_earned' => $result['points_earned'],
            'available_points' => $result['available_points'],
            'table_locked' => $result['table_locked'],
            'table_code' => $result['table_code'],
            'location' => $result['location'],
            'pay_url' => route('customer.bookings.pay', $transaksi),
            'receipt_url' => route('customer.bookings.receipt', $transaksi),
            'auto_print' => false,
            'snap' => $snap,
            'message' => $result['is_zero']
                ? "Pesanan {$result['kode']} GRATIS (lunas 100% dengan poin, tanpa Midtrans) berhasil dikonfirmasi!{$pointNote}"
                : "Pesanan {$result['kode']} berhasil dibuat. Silakan selesaikan pembayaran melalui Midtrans.{$pointNote}",
        ]);
    }
}
