<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiKursi;
use App\Models\DetailTransaksiMenu;
use App\Models\KategoriMenu;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\CustomerContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderMenuController extends Controller
{
    public function __construct(private readonly CustomerContext $context) {}

    public function index(): View
    {
        $ruangans = Ruangan::query()
            ->tersedia()
            ->with('kursiAktif')
            ->orderBy('id_ruangan')
            ->get();

        $sharedRooms = $ruangans->filter(fn (Ruangan $r) => ! $r->isPrivate());
        $privateRooms = $ruangans->filter(fn (Ruangan $r) => $r->isPrivate());

        $buildRoomSeatsMap = function ($roomCollection) {
            $map = [];
            foreach ($roomCollection as $room) {
                $map[$room->nama_ruangan] = $room->kursiAktif
                    ->map(fn ($k) => [
                        'code'   => $k->kode_kursi,
                        'booked' => false,
                    ])
                    ->values()
                    ->all();
            }

            return $map;
        };

        $sharedSeatMap = $buildRoomSeatsMap($sharedRooms);
        $privateSeatMap = $buildRoomSeatsMap($privateRooms);

        $roomTypes = [
            'shared' => [
                'label'           => 'Shared Space',
                'desc'            => 'Dine-in area kafe · pilih nomor meja',
                'locations'       => $sharedRooms->pluck('nama_ruangan')->values()->all() ?: ['Shared Space'],
                'seatsByLocation' => $sharedSeatMap,
                'seats'           => $sharedSeatMap[$sharedRooms->first()?->nama_ruangan] ?? [],
            ],
            'private' => [
                'label'           => 'Private Space',
                'desc'            => 'Ruang kerja · pilih ruangan & kursi',
                'locations'       => $privateRooms->pluck('nama_ruangan')->values()->all() ?: ['Private Space'],
                'seatsByLocation' => $privateSeatMap,
                'seats'           => $privateSeatMap[$privateRooms->first()?->nama_ruangan] ?? [],
            ],
        ];

        $kategoriList = KategoriMenu::query()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        $categories = collect([['slug' => 'semua', 'label' => 'Semua']])
            ->merge($kategoriList->map(fn (KategoriMenu $k) => [
                'slug'  => $k->slug,
                'label' => $k->nama_kategori,
            ]))
            ->values()
            ->all();

        $menuItems = Menu::query()
            ->tersedia()
            ->with('kategori')
            ->orderBy('id_menu')
            ->get()
            ->map(fn (Menu $m) => (object) [
                'id'            => 'menu-' . $m->id_menu,
                'name'          => $m->nama_menu,
                'description'   => $m->deskripsi ?: 'Sajian pilihan Pangrango Space.',
                'price'         => $m->hargaAktif(),
                'category'      => $m->kategori?->nama_kategori ?? 'Menu',
                'category_slug' => $m->kategori?->slug ?? 'menu',
                'image'         => $m->fotoUrl(),
            ]);

        $paketItems = PaketMenu::query()
            ->tersedia()
            ->with('kategori')
            ->orderBy('id_paket_menu')
            ->get()
            ->map(fn (PaketMenu $p) => (object) [
                'id'            => 'paket-' . $p->id_paket_menu,
                'name'          => $p->nama_paket,
                'description'   => $p->deskripsi ?: 'Paket bundling spesial Pangrango Space.',
                'price'         => $p->hargaAktif(),
                'category'      => $p->kategori?->nama_kategori ?? 'Paket',
                'category_slug' => $p->kategori?->slug ?? 'paket',
                'image'         => $p->fotoUrl(),
            ]);

        $menus = $paketItems->concat($menuItems)->values();

        return view('customer.order-menu', [
            'roomTypes'  => $roomTypes,
            'categories' => $categories,
            'menus'      => $menus,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'room_type'     => ['required', 'in:shared,private'],
            'location'      => ['required', 'string', 'max:150'],
            'seat'          => ['nullable', 'string', 'max:20'],
            'items'         => ['required', 'array', 'min:1'],
            'items.*.id'    => ['required', 'string'],
            'items.*.qty'   => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $ruangan = Ruangan::query()
            ->tersedia()
            ->where('nama_ruangan', $validated['location'])
            ->first()
            ?? Ruangan::query()
                ->tersedia()
                ->when(
                    $validated['room_type'] === 'private',
                    fn ($q) => $q->whereRaw("LOWER(jenis_ruangan) = 'private'"),
                    fn ($q) => $q->whereRaw("LOWER(jenis_ruangan) <> 'private'")
                )
                ->first()
            ?? Ruangan::query()->first();

        if (! $ruangan) {
            return response()->json([
                'ok'      => false,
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
                $harga = $paket->hargaAktif();
                $lineSubtotal = $harga * $qty;
                $subtotalMenu += $lineSubtotal;

                $resolvedItems[] = [
                    'id_menu'                 => null,
                    'id_paket_menu'           => $paket->id_paket_menu,
                    'nama_item_saat_pesan'    => $paket->nama_paket,
                    'jumlah'                  => $qty,
                    'harga_satuan_saat_pesan' => $harga,
                    'subtotal'                => $lineSubtotal,
                ];
            } else {
                $menuId = (int) (Str::startsWith($rawId, 'menu-') ? Str::after($rawId, 'menu-') : $rawId);
                $menu = Menu::query()->find($menuId);
                if (! $menu) {
                    continue;
                }
                $harga = $menu->hargaAktif();
                $lineSubtotal = $harga * $qty;
                $subtotalMenu += $lineSubtotal;

                $resolvedItems[] = [
                    'id_menu'                 => $menu->id_menu,
                    'id_paket_menu'           => null,
                    'nama_item_saat_pesan'    => $menu->nama_menu,
                    'jumlah'                  => $qty,
                    'harga_satuan_saat_pesan' => $harga,
                    'subtotal'                => $lineSubtotal,
                ];
            }
        }

        if (empty($resolvedItems)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Item menu yang dipilih tidak ditemukan di database.',
            ], 422);
        }

        $result = DB::transaction(function () use ($validated, $ruangan, $resolvedItems, $subtotalMenu) {
            $pelanggan = $this->context->currentPelanggan();
            $aturan = $this->context->activeAturanPoin();
            $now = now();

            // Pastikan jam_selesai > jam_mulai (constraint chk_transaksi_jam)
            $startTime = $now->copy();
            if ($startTime->hour >= 23) {
                $jamMulai = '22:00:00';
                $jamSelesai = '23:00:00';
            } else {
                $jamMulai = $startTime->format('H:i:s');
                $jamSelesai = $startTime->copy()->addHour()->format('H:i:s');
            }

            $kode = $this->context->generateUniqueCode('MNU');
            $invoice = 'INV-' . $kode;

            $transaksi = Transaksi::create([
                'kode_transaksi'     => $kode,
                'nomor_invoice'      => $invoice,
                'id_pelanggan'       => $pelanggan->id_pengguna,
                'id_ruangan'         => $ruangan->id_ruangan,
                'id_aturan_poin'     => $aturan->id_aturan_poin,
                'sumber_transaksi'   => 'online',
                'nama_tamu'          => $pelanggan->nama,
                'no_hp_tamu'         => $pelanggan->no_hp,
                'email_tamu'         => $pelanggan->email,
                'tanggal_booking'    => $now->toDateString(),
                'jam_mulai'          => $jamMulai,
                'jam_selesai'        => $jamSelesai,
                'waktu_mulai'        => $now,
                'waktu_selesai'      => $now->copy()->addHour(),
                'jumlah_orang'       => 1,
                'subtotal_ruangan'   => 0,
                'subtotal_menu'      => $subtotalMenu,
                'poin_digunakan'     => 0,
                'nilai_diskon_poin'  => 0,
                'pajak'              => 0,
                'poin_didapatkan'    => 0,
                'total_bayar'        => $subtotalMenu,
                'snapshot_harga'     => [
                    'tipe_pesanan' => 'menu',
                    'room_type'    => $validated['room_type'],
                    'lokasi_antar' => $validated['location'],
                    'kode_kursi'   => $validated['seat'] ?: null,
                    'items'        => $resolvedItems,
                ],
                'status_transaksi'   => 'terkonfirmasi',
                'batas_waktu_bayar'  => $now->copy()->addMinutes(15),
                'jumlah_reschedule'  => 0,
                'waktu_setuju_s_dan_k' => $now,
            ]);

            foreach ($resolvedItems as $item) {
                DetailTransaksiMenu::create([
                    'id_transaksi'            => $transaksi->id_transaksi,
                    'id_menu'                 => $item['id_menu'],
                    'id_paket_menu'           => $item['id_paket_menu'],
                    'id_bonus'                => null,
                    'nama_item_saat_pesan'    => $item['nama_item_saat_pesan'],
                    'jumlah'                  => $item['jumlah'],
                    'jumlah_gratis'           => 0,
                    'harga_satuan_saat_pesan' => $item['harga_satuan_saat_pesan'],
                    'subtotal'                => $item['subtotal'],
                    'status_penyajian'        => 'diproses',
                ]);
            }

            if (! empty($validated['seat'])) {
                $kursi = KursiRuangan::query()
                    ->where('id_ruangan', $ruangan->id_ruangan)
                    ->where('kode_kursi', $validated['seat'])
                    ->first();

                if ($kursi) {
                    DetailTransaksiKursi::create([
                        'id_transaksi' => $transaksi->id_transaksi,
                        'id_ruangan'   => $ruangan->id_ruangan,
                        'id_kursi'     => $kursi->id_kursi,
                    ]);
                }
            }

            Pembayaran::create([
                'id_transaksi'        => $transaksi->id_transaksi,
                'kode_order'          => 'PAY-' . $kode,
                'penyedia_pembayaran' => 'internal',
                'metode_pembayaran'   => 'qris',
                'jumlah_dibayar'      => $subtotalMenu,
                'mata_uang'           => 'IDR',
                'status_pembayaran'   => 'lunas',
                'waktu_bayar'         => $now,
                'batas_waktu_bayar'   => $now->copy()->addMinutes(15),
                'kunci_idempoten'     => 'idem-' . $kode . '-' . Str::random(8),
                'id_pencatat'         => $pelanggan->id_pengguna,
            ]);

            RiwayatStatusTransaksi::create([
                'id_transaksi'      => $transaksi->id_transaksi,
                'status_sebelumnya' => null,
                'status_sesudahnya' => 'terkonfirmasi',
                'id_pelaku'         => $pelanggan->id_pengguna,
                'alasan'            => 'Pesanan menu pelanggan berhasil dibayar',
                'waktu_kejadian'    => $now,
            ]);

            $pointsEarned = $this->context->awardPointsForTransaction($transaksi, $pelanggan, $aturan);

            return [
                'kode'          => $kode,
                'total'         => $subtotalMenu,
                'points_earned' => $pointsEarned,
            ];
        });

        $pointNote = $result['points_earned'] > 0 ? " (+{$result['points_earned']} Poin)" : '';

        return response()->json([
            'ok'             => true,
            'kode_transaksi' => $result['kode'],
            'points_earned'  => $result['points_earned'],
            'message'        => "Pesanan {$result['kode']} berhasil disimpan & diproses!{$pointNote}",
        ]);
    }
}
