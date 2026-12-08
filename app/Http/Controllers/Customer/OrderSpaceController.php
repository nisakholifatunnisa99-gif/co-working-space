<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiKursi;
use App\Models\DetailTransaksiMenu;
use App\Models\Fasilitas;
use App\Models\KategoriMenu;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\CustomerContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderSpaceController extends Controller
{
    public function __construct(private readonly CustomerContext $context) {}

    public function index(): View
    {
        $ruangans = Ruangan::query()
            ->tersedia()
            ->with([
                'tarifPerJamAktif',
                'fasilitas',
                'menuBonus',
            ])
            ->withCount('kursiAktif')
            ->orderBy('id_ruangan')
            ->get();

        $spaces = $ruangans->map(function (Ruangan $ruangan) {
            $jumlahKursi = $ruangan->jumlahKursiEfektif();

            $bonusList = $ruangan->menuBonus
                ->pluck('nama_menu')
                ->implode(', ');

            $facilities = $ruangan->fasilitas->map(fn (Fasilitas $f) => (object) [
                'id'          => $f->id_fasilitas,
                'name'        => $f->nama_fasilitas,
                'description' => $f->deskripsi,
            ])->all();

            return (object) [
                'id'             => $ruangan->id_ruangan,
                'slug'           => $ruangan->slug,
                'name'           => $ruangan->nama_ruangan,
                'button_label'   => 'Pesan ' . $ruangan->nama_ruangan,
                'category'       => $ruangan->isPrivate() ? 'private' : 'shared',
                'type_label'     => $ruangan->isPrivate() ? 'Private Room' : 'Shared Space',
                'capacity_label' => $jumlahKursi . ' kursi',
                'price'          => $ruangan->hargaPerJam(),
                'image'          => $ruangan->fotoUrl(),
                'description'    => $ruangan->deskripsi ?: 'Ruang kerja nyaman di Pangrango Space.',
                'facilities'     => $facilities,
                'bonus'          => $bonusList,
            ];
        });

        return view('customer.order-space', [
            'spaces' => $spaces,
        ]);
    }

    public function show(Request $request, Ruangan $ruangan): View
    {
        $ruangan->load(['tarifPerJamAktif', 'fasilitas', 'menuBonus', 'kursiAktif']);

        $selectedDate = $request->query('date', now()->toDateString());
        try {
            $selectedDate = Carbon::parse($selectedDate)->toDateString();
        } catch (\Throwable) {
            $selectedDate = now()->toDateString();
        }

        // Ambil booking ruangan aktif pada tanggal terpilih untuk cek slot & kursi terisi
        $activeBookings = Transaksi::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->whereDate('tanggal_booking', $selectedDate)
            ->where('subtotal_ruangan', '>', 0)
            ->whereIn('status_transaksi', ['menunggu_pembayaran', 'terkonfirmasi', 'checkin'])
            ->with('detailKursi.kursi')
            ->get();

        $reservedHours = [];
        $bookedSeatCodes = [];

        foreach ($activeBookings as $trx) {
            $startH = (int) substr((string) $trx->jam_mulai, 0, 2);
            $endH = (int) substr((string) $trx->jam_selesai, 0, 2);

            if ($ruangan->isPrivate()) {
                for ($h = $startH; $h < $endH; $h++) {
                    $reservedHours[$h] = true;
                }
            }

            foreach ($trx->detailKursi as $dk) {
                if ($dk->kursi?->kode_kursi) {
                    $bookedSeatCodes[$dk->kursi->kode_kursi] = true;
                }
            }
        }

        $timeSlots = [];
        for ($h = 8; $h <= 20; $h++) {
            $timeSlots[] = [
                'hour'     => str_pad((string) $h, 2, '0', STR_PAD_LEFT) . '.00',
                'value'    => $h,
                'reserved' => isset($reservedHours[$h]),
            ];
        }

        // Bangun zona kursi dari tabel kursi_ruangan
        $groupedZones = $ruangan->kursiAktif->groupBy(fn ($k) => $k->zona_meja ?: 'ZONA UTAMA');
        $zones = [];
        $defaultSeatCode = null;
        $defaultZoneTitle = 'Meja Kerja';

        foreach ($groupedZones as $zoneTitle => $kursis) {
            $items = $kursis->values()->map(function (KursiRuangan $k) use ($bookedSeatCodes) {
                return [
                    'code'   => $k->kode_kursi,
                    'booked' => isset($bookedSeatCodes[$k->kode_kursi]),
                ];
            })->all();

            if ($defaultSeatCode === null) {
                foreach ($items as $it) {
                    if (! $it['booked']) {
                        $defaultSeatCode = $it['code'];
                        $defaultZoneTitle = (string) $zoneTitle;
                        break;
                    }
                }
            }

            $half = (int) ceil(count($items) / 2);
            $zones[] = [
                'title'  => (string) $zoneTitle,
                'desk'   => Str::title(Str::lower((string) $zoneTitle)),
                'top'    => array_slice($items, 0, max(1, $half)),
                'bottom' => array_slice($items, max(1, $half)),
            ];
        }

        // Fallback jika belum ada baris di kursi_ruangan
        if (empty($zones)) {
            $count = max(1, (int) $ruangan->jumlahKursiEfektif());
            $prefix = $ruangan->isPrivate() ? 'P' : 'A';
            $items = [];
            for ($i = 1; $i <= $count; $i++) {
                $items[] = ['code' => $prefix . $i, 'booked' => false];
            }
            $defaultSeatCode = $items[0]['code'];
            $defaultZoneTitle = 'MEJA UTAMA';
            $half = (int) ceil(count($items) / 2);
            $zones[] = [
                'title'  => 'MEJA UTAMA',
                'desk'   => 'Meja Kerja Utama',
                'top'    => array_slice($items, 0, max(1, $half)),
                'bottom' => array_slice($items, max(1, $half)),
            ];
        }

        $jumlahKursi = $ruangan->jumlahKursiEfektif();
        $bonusDrinks = $ruangan->menuBonus->pluck('nama_menu')->values()->all();
        if (empty($bonusDrinks)) {
            $bonusDrinks = ['Air Mineral'];
        }

        $space = (object) [
            'id'                 => $ruangan->id_ruangan,
            'name'               => $ruangan->nama_ruangan,
            'type_label'         => ($ruangan->isPrivate() ? 'Private Room' : 'Shared Space') . ' · ' . $jumlahKursi . ' kursi',
            'pax_badge'          => $ruangan->isPrivate() ? ('1–' . $ruangan->kapasitas . ' Pax') : '1 Pax',
            'max_participants'   => max(1, (int) $ruangan->kapasitas),
            'price'              => $ruangan->hargaPerJam(),
            'default_seat_label' => $defaultSeatCode ? ('Kursi ' . $defaultSeatCode . ' (' . $defaultZoneTitle . ')') : 'Belum ada kursi dipilih',
            'default_seat_code'  => $defaultSeatCode,
            'default_zone'       => $defaultZoneTitle,
            'image'              => $ruangan->fotoUrl(),
            'facilities'         => $ruangan->fasilitas->pluck('nama_fasilitas')->all() ?: ['Wi-Fi', 'AC'],
            'bonus_drinks'       => $bonusDrinks,
            'zones'              => $zones,
        ];

        // Paket F&B dari tabel paket_menu
        $fnbPackages = [['id' => '', 'label' => 'Tanpa paket', 'price' => 0]];
        foreach (PaketMenu::query()->tersedia()->orderBy('id_paket_menu')->get() as $paket) {
            $harga = $paket->hargaAktif();
            $fnbPackages[] = [
                'id'    => (string) $paket->id_paket_menu,
                'label' => $paket->nama_paket . ' (+Rp ' . number_format($harga, 0, ',', '.') . ')',
                'price' => $harga,
            ];
        }

        return view('customer.order-space-detail', [
            'id'           => $ruangan->id_ruangan,
            'space'        => $space,
            'timeSlots'    => $timeSlots,
            'fnbPackages'  => $fnbPackages,
            'selectedDate' => $selectedDate,
        ]);
    }

    public function addon(Ruangan $ruangan): View
    {
        $ruangan->load(['tarifPerJamAktif', 'kursiAktif']);

        $firstSeat = $ruangan->kursiAktif->first()?->kode_kursi ?? 'A1';
        $currentSpace = [
            'name'  => $ruangan->nama_ruangan,
            'price' => $ruangan->hargaPerJam(),
            'seat'  => 'Kursi ' . $firstSeat,
        ];

        $addonMenus = Menu::query()
            ->tersedia()
            ->with('kategori')
            ->orderBy('id_menu')
            ->get()
            ->map(fn (Menu $m) => [
                'id'          => $m->id_menu,
                'name'        => $m->nama_menu,
                'category'    => $m->kategori?->nama_kategori ?? 'Menu',
                'price'       => $m->hargaAktif(),
                'image'       => $m->fotoUrl(),
                'default_qty' => 0,
            ])
            ->values()
            ->all();

        $categories = collect(['Semua'])
            ->merge(
                KategoriMenu::query()
                    ->aktif()
                    ->where('slug', '!=', 'paket')
                    ->orderBy('urutan')
                    ->orderBy('nama_kategori')
                    ->pluck('nama_kategori')
            )
            ->unique()
            ->values()
            ->all();

        return view('customer.order-space-addon', [
            'id'           => $ruangan->id_ruangan,
            'currentSpace' => $currentSpace,
            'addonMenus'   => $addonMenus,
            'categories'   => $categories,
        ]);
    }

    public function store(Request $request, Ruangan $ruangan): JsonResponse
    {
        $validated = $request->validate([
            'date'          => ['required', 'date'],
            'hours'         => ['required', 'array', 'min:1'],
            'hours.*'       => ['integer', 'min:8', 'max:20'],
            'duration'      => ['required', 'integer', 'min:1', 'max:12'],
            'participants'  => ['required', 'integer', 'min:1'],
            'seats'         => ['required', 'array', 'min:1'],
            'seats.*'       => ['string', 'max:20'],
            'fnb_id'        => ['nullable', 'integer'],
            'bonus_drink'   => ['nullable', 'string', 'max:150'],
            'addons'        => ['nullable', 'array'],
            'addons.*.id'   => ['required', 'integer'],
            'addons.*.qty'  => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $hours = collect($validated['hours'])->map(fn ($h) => (int) $h)->sort()->values();
        for ($i = 1; $i < $hours->count(); $i++) {
            if ($hours[$i] - $hours[$i - 1] !== 1) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Harap pilih jam secara berurutan.',
                ], 422);
            }
        }

        $startHour = (int) $hours->first();
        $duration = max($hours->count(), (int) $validated['duration']);
        $endHour = min(23, $startHour + $duration);
        if ($endHour <= $startHour) {
            $endHour = $startHour + 1;
        }
        $actualDuration = $endHour - $startHour;

        $bookingDate = Carbon::parse($validated['date'])->toDateString();
        $jamMulai = str_pad((string) $startHour, 2, '0', STR_PAD_LEFT) . ':00:00';
        $jamSelesai = str_pad((string) $endHour, 2, '0', STR_PAD_LEFT) . ':00:00';
        $waktuMulai = Carbon::parse($bookingDate . ' ' . $jamMulai);
        $waktuSelesai = Carbon::parse($bookingDate . ' ' . $jamSelesai);

        // Cek bentrok jadwal / kursi
        $overlapping = Transaksi::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->whereDate('tanggal_booking', $bookingDate)
            ->where('subtotal_ruangan', '>', 0)
            ->whereIn('status_transaksi', ['menunggu_pembayaran', 'terkonfirmasi', 'checkin'])
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->with('detailKursi.kursi')
            ->get();

        if ($ruangan->isPrivate() && $overlapping->isNotEmpty()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Jadwal jam yang dipilih pada ruang private ini sudah dibooking. Silakan pilih jam lain.',
            ], 422);
        }

        $requestedSeats = collect($validated['seats'])->unique()->values()->all();
        if (! $ruangan->isPrivate() && $overlapping->isNotEmpty()) {
            $busySeats = $overlapping
                ->flatMap(fn ($t) => $t->detailKursi->map(fn ($dk) => $dk->kursi?->kode_kursi))
                ->filter()
                ->unique()
                ->all();

            $conflict = array_intersect($requestedSeats, $busySeats);
            if (! empty($conflict)) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Kursi ' . implode(', ', $conflict) . ' sudah dipesan pada jam tersebut.',
                ], 422);
            }
        }

        $ruangan->load(['tarifPerJamAktif', 'menuBonus']);

        $result = DB::transaction(function () use (
            $validated,
            $ruangan,
            $bookingDate,
            $jamMulai,
            $jamSelesai,
            $waktuMulai,
            $waktuSelesai,
            $actualDuration,
            $requestedSeats
        ) {
            $pelanggan = $this->context->currentPelanggan();
            $aturan = $this->context->activeAturanPoin();
            $now = now();

            $hargaPerJam = $ruangan->hargaPerJam();
            $subtotalRuangan = $hargaPerJam * $actualDuration;
            $subtotalMenu = 0;
            $menuLines = [];

            // 1. Bonus minuman gratis (Rp0)
            $bonusDrinkName = $validated['bonus_drink'] ?? null;
            if (filled($bonusDrinkName)) {
                $bonusMenu = $ruangan->menuBonus->firstWhere('nama_menu', $bonusDrinkName);
                if ($bonusMenu) {
                    $bonusRowId = DB::table('menu_bonus_ruangan')
                        ->where('id_ruangan', $ruangan->id_ruangan)
                        ->where('id_menu', $bonusMenu->id_menu)
                        ->value('id_bonus');

                    $menuLines[] = [
                        'id_menu'                 => $bonusMenu->id_menu,
                        'id_paket_menu'           => null,
                        'id_bonus'                => $bonusRowId,
                        'nama_item_saat_pesan'    => $bonusMenu->nama_menu . ' (Bonus)',
                        'jumlah'                  => 1,
                        'jumlah_gratis'           => 1,
                        'harga_satuan_saat_pesan' => 0,
                        'subtotal'                => 0,
                    ];
                }
            }

            // 2. Paket F&B opsional
            if (! empty($validated['fnb_id'])) {
                $paket = PaketMenu::query()->find((int) $validated['fnb_id']);
                if ($paket) {
                    $hargaPaket = $paket->hargaAktif();
                    $subtotalMenu += $hargaPaket;
                    $menuLines[] = [
                        'id_menu'                 => null,
                        'id_paket_menu'           => $paket->id_paket_menu,
                        'id_bonus'                => null,
                        'nama_item_saat_pesan'    => $paket->nama_paket,
                        'jumlah'                  => 1,
                        'jumlah_gratis'           => 0,
                        'harga_satuan_saat_pesan' => $hargaPaket,
                        'subtotal'                => $hargaPaket,
                    ];
                }
            }

            // 3. Add-on berbayar
            foreach ($validated['addons'] ?? [] as $addon) {
                $menu = Menu::query()->find((int) $addon['id']);
                if (! $menu) {
                    continue;
                }
                $qty = max(1, (int) $addon['qty']);
                $harga = $menu->hargaAktif();
                $lineSub = $harga * $qty;
                $subtotalMenu += $lineSub;

                $menuLines[] = [
                    'id_menu'                 => $menu->id_menu,
                    'id_paket_menu'           => null,
                    'id_bonus'                => null,
                    'nama_item_saat_pesan'    => $menu->nama_menu,
                    'jumlah'                  => $qty,
                    'jumlah_gratis'           => 0,
                    'harga_satuan_saat_pesan' => $harga,
                    'subtotal'                => $lineSub,
                ];
            }

            $totalBayar = $subtotalRuangan + $subtotalMenu;
            $kode = $this->context->generateUniqueCode('PGW');
            $invoice = 'INV-' . $kode;
            $holdUntil = $now->copy()->addMinutes(15);

            $transaksi = Transaksi::create([
                'kode_transaksi'       => $kode,
                'nomor_invoice'        => $invoice,
                'id_pelanggan'         => $pelanggan->id_pengguna,
                'id_ruangan'           => $ruangan->id_ruangan,
                'id_aturan_poin'       => $aturan->id_aturan_poin,
                'sumber_transaksi'     => 'online',
                'nama_tamu'            => $pelanggan->nama,
                'no_hp_tamu'           => $pelanggan->no_hp,
                'email_tamu'           => $pelanggan->email,
                'tanggal_booking'      => $bookingDate,
                'jam_mulai'            => $jamMulai,
                'jam_selesai'          => $jamSelesai,
                'waktu_mulai'          => $waktuMulai,
                'waktu_selesai'        => $waktuSelesai,
                'jumlah_orang'         => (int) $validated['participants'],
                'subtotal_ruangan'     => $subtotalRuangan,
                'subtotal_menu'        => $subtotalMenu,
                'poin_digunakan'       => 0,
                'nilai_diskon_poin'    => 0,
                'pajak'                => 0,
                'poin_didapatkan'      => 0,
                'total_bayar'          => $totalBayar,
                'snapshot_harga'       => [
                    'tipe_pesanan'          => 'ruangan',
                    'harga_ruangan_per_jam' => $hargaPerJam,
                    'durasi_jam'            => $actualDuration,
                    'kode_kursi'            => $requestedSeats,
                    'bonus_minuman'         => $bonusDrinkName,
                ],
                'status_transaksi'     => 'menunggu_pembayaran',
                'batas_waktu_bayar'    => $holdUntil,
                'jumlah_reschedule'    => 0,
                'waktu_setuju_s_dan_k' => $now,
                'waktu_kadaluarsa'     => $holdUntil,
            ]);

            $kursiRecords = KursiRuangan::query()
                ->where('id_ruangan', $ruangan->id_ruangan)
                ->whereIn('kode_kursi', $requestedSeats)
                ->get();

            foreach ($kursiRecords as $kursi) {
                DetailTransaksiKursi::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_ruangan'   => $ruangan->id_ruangan,
                    'id_kursi'     => $kursi->id_kursi,
                ]);
            }

            foreach ($menuLines as $line) {
                DetailTransaksiMenu::create([
                    'id_transaksi'            => $transaksi->id_transaksi,
                    'id_menu'                 => $line['id_menu'],
                    'id_paket_menu'           => $line['id_paket_menu'],
                    'id_bonus'                => $line['id_bonus'],
                    'nama_item_saat_pesan'    => $line['nama_item_saat_pesan'],
                    'jumlah'                  => $line['jumlah'],
                    'jumlah_gratis'           => $line['jumlah_gratis'],
                    'harga_satuan_saat_pesan' => $line['harga_satuan_saat_pesan'],
                    'subtotal'                => $line['subtotal'],
                    'status_penyajian'        => 'menunggu',
                ]);
            }

            Pembayaran::create([
                'id_transaksi'        => $transaksi->id_transaksi,
                'kode_order'          => 'PAY-' . $kode,
                'penyedia_pembayaran' => 'internal',
                'metode_pembayaran'   => 'qris',
                'jumlah_dibayar'      => $totalBayar,
                'mata_uang'           => 'IDR',
                'status_pembayaran'   => 'menunggu',
                'batas_waktu_bayar'   => $holdUntil,
                'kunci_idempoten'     => 'idem-' . $kode . '-' . Str::random(8),
                'id_pencatat'         => $pelanggan->id_pengguna,
            ]);

            RiwayatStatusTransaksi::create([
                'id_transaksi'      => $transaksi->id_transaksi,
                'status_sebelumnya' => null,
                'status_sesudahnya' => 'menunggu_pembayaran',
                'jadwal_baru'       => $bookingDate . ' ' . substr($jamMulai, 0, 5) . '-' . substr($jamSelesai, 0, 5),
                'id_pelaku'         => $pelanggan->id_pengguna,
                'alasan'            => 'Booking ruangan dibuat oleh pelanggan',
                'waktu_kejadian'    => $now,
            ]);

            return [
                'kode'  => $kode,
                'total' => $totalBayar,
            ];
        });

        return response()->json([
            'ok'             => true,
            'kode_transaksi' => $result['kode'],
            'total_bayar'    => $result['total'],
            'history_url'    => route('customer.orders'),
        ]);
    }
}
