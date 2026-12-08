<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiMenu;
use App\Models\KategoriMenu;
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
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with(['kursi' => fn ($q) => $q->where('status_aktif', true)->orderBy('kode_kursi')])
            ->orderBy('id_ruangan')
            ->get();

        $sharedRooms = $ruangans->filter(fn (Ruangan $r) => Str::lower((string) $r->jenis_ruangan) !== 'private');
        $privateRooms = $ruangans->filter(fn (Ruangan $r) => Str::lower((string) $r->jenis_ruangan) === 'private');

        $buildSeats = function ($roomCollection) {
            return $roomCollection
                ->flatMap(fn (Ruangan $r) => $r->kursi->map(fn ($k) => [
                    'code'   => $k->kode_kursi,
                    'booked' => false,
                ]))
                ->unique('code')
                ->values()
                ->all();
        };

        $roomTypes = [
            'shared' => [
                'label'     => 'Cafe',
                'desc'      => 'Dine-in area kafe · pilih nomor meja',
                'enabled'   => true,
                'locations' => $sharedRooms->pluck('nama_ruangan')->values()->all() ?: ['Area Cafe'],
                'seats'     => $buildSeats($sharedRooms),
            ],
            'private' => [
                'label'     => 'Coworking Space',
                'desc'      => 'Pemesanan ruangan belum diaktifkan',
                'enabled'   => false,
                'locations' => [],
                'seats'     => [],
            ],
        ];

        $kategoriList = KategoriMenu::query()
            ->where('status_aktif', true)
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
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->with('kategori')
            ->orderBy('id_menu')
            ->get()
            ->map(fn (Menu $m) => (object) [
                'id'            => 'menu-' . $m->id_menu,
                'name'          => $m->nama_menu,
                'description'   => $m->deskripsi ?: 'Sajian pilihan Pangrango Space.',
                'price'         => (int) ($m->harga_promo ?? $m->harga ?? 0),
                'category'      => $m->kategori?->nama_kategori ?? 'Menu',
                'category_slug' => $m->kategori?->slug ?? 'menu',
                'image'         => $this->context->resolveImage($m->foto_menu, 'images/latte.jpg'),
            ]);

        $paketItems = PaketMenu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->with('kategori')
            ->orderBy('id_paket_menu')
            ->get()
            ->map(fn (PaketMenu $p) => (object) [
                'id'            => 'paket-' . $p->id_paket_menu,
                'name'          => $p->nama_paket,
                'description'   => $p->deskripsi ?: 'Paket bundling spesial Pangrango Space.',
                'price'         => (int) ($p->harga_promo ?? $p->harga ?? 0),
                'category'      => $p->kategori?->nama_kategori ?? 'Paket',
                'category_slug' => $p->kategori?->slug ?? 'paket',
                'image'         => $this->context->resolveImage($p->foto_paket, 'images/sandwich.jpg'),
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
            'room_type'       => ['required', 'in:shared'],
            'location'        => ['required', 'string', 'max:150'],
            'seat'            => ['nullable', 'string', 'max:20'],
            'payment_method'  => ['required', 'in:kartu_bank,e_wallet'],
            'payment_channel' => ['nullable', 'string', 'max:40'],
            'items'           => ['required', 'array', 'min:1'],
            'items.*.id'      => ['required', 'string'],
            'items.*.qty'     => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'room_type.in'            => 'Pemesanan ruangan Coworking Space belum diaktifkan pada halaman pesan menu.',
            'payment_method.required' => 'Silakan pilih metode pembayaran (Kartu Bank atau E-Wallet).',
            'payment_method.in'       => 'Metode pembayaran harus Kartu Bank atau E-Wallet.',
        ]);

        $ruangan = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->whereRaw("LOWER(jenis_ruangan) <> 'private'")
            ->where('nama_ruangan', $validated['location'])
            ->first()
            ?? Ruangan::query()
                ->where('status_aktif', true)
                ->where('status_persetujuan', 'disetujui')
                ->whereRaw("LOWER(jenis_ruangan) <> 'private'")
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
                $harga = (int) ($paket->harga_promo ?? $paket->harga ?? 0);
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
                $harga = (int) ($menu->harga_promo ?? $menu->harga ?? 0);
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

            $kode = $this->context->generateUniqueCode('MNU');
            $invoice = 'INV-' . $now->format('Ymd') . '-' . random_int(1000, 9999);

            $paymentMethod = $validated['payment_method'];
            $paymentChannel = trim((string) ($validated['payment_channel'] ?? ''));
            if ($paymentChannel === '') {
                $paymentChannel = $paymentMethod === 'kartu_bank' ? 'BCA' : 'GoPay';
            }
            $paymentLabel = ($paymentMethod === 'kartu_bank' ? 'Kartu Bank' : 'E-Wallet') . ' (' . $paymentChannel . ')';

            $transaksi = Transaksi::create([
                'kode_transaksi'    => $kode,
                'nomor_invoice'     => $invoice,
                'id_pelanggan'      => $pelanggan->id_pengguna,
                'id_ruangan'        => $ruangan->id_ruangan,
                'id_aturan_poin'    => $aturan->id_aturan_poin,
                'sumber_transaksi'  => 'online',
                'nama_tamu'         => $pelanggan->nama,
                'no_hp_tamu'        => $pelanggan->no_hp,
                'email_tamu'        => $pelanggan->email,
                'waktu_mulai'       => $now,
                'waktu_selesai'     => $now->copy()->addHour(),
                'jumlah_orang'      => 1,
                'subtotal_ruangan'  => 0,
                'subtotal_menu'     => $subtotalMenu,
                'poin_digunakan'    => 0,
                'nilai_diskon_poin' => 0,
                'pajak'             => 0,
                'poin_didapatkan'   => 0,
                'total_bayar'       => $subtotalMenu,
                'snapshot_harga'    => [
                    'tipe_pesanan'      => 'menu',
                    'room_type'         => $validated['room_type'],
                    'lokasi_antar'      => $validated['location'],
                    'kode_kursi'        => $validated['seat'] ?: null,
                    'metode_pembayaran' => $paymentMethod,
                    'channel_pembayaran'=> $paymentChannel,
                    'penyedia'          => 'midtrans',
                    'items'             => $resolvedItems,
                ],
                'status_transaksi'  => 'terkonfirmasi',
                'batas_waktu_bayar' => $now->copy()->addMinutes(15),
                'jumlah_reschedule' => 0,
                'waktu_setuju_snk'  => $now,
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

            Pembayaran::create([
                'id_transaksi'        => $transaksi->id_transaksi,
                'kode_order'          => 'PAY-' . $kode,
                'penyedia_pembayaran' => 'midtrans',
                'metode_pembayaran'   => $paymentMethod,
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
                'alasan'            => 'Pesanan menu pelanggan dibayar via ' . $paymentLabel,
                'waktu_kejadian'    => $now,
            ]);

            $pointsEarned = $this->context->awardPointsForTransaction($transaksi, $pelanggan, $aturan);

            return [
                'kode'            => $kode,
                'total'           => $subtotalMenu,
                'payment_method'  => $paymentMethod,
                'payment_channel' => $paymentChannel,
                'payment_label'   => $paymentLabel,
                'points_earned'   => $pointsEarned,
            ];
        });

        $pointNote = $result['points_earned'] > 0 ? " (+{$result['points_earned']} Poin)" : '';

        return response()->json([
            'ok'              => true,
            'kode_transaksi'  => $result['kode'],
            'payment_method'  => $result['payment_method'],
            'payment_channel' => $result['payment_channel'],
            'points_earned'   => $result['points_earned'],
            'message'         => "Pesanan {$result['kode']} dibayar via {$result['payment_label']} berhasil disimpan!{$pointNote}",
        ]);
    }
}
