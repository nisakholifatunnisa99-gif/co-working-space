<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\AturanPoin;
use App\Models\DetailTransaksiMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KasirController extends Controller
{
    public function menu(Request $request): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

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

        $ruangans = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with([
                'tarif' => fn ($q) => $q->whereNull('berlaku_sampai'),
                'fasilitas',
            ])
            ->withCount([
                'kursi as kursi_aktif_count' => fn ($q) => $q->where('status_aktif', true),
            ])
            ->orderBy('id_ruangan')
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
                'slug'  => $slug,
                'label' => (string) $kat->nama_kategori,
            ];
        }

        $hasUncategorizedPaket = $pakets->contains(fn (PaketMenu $p) => $p->kategori === null);
        if ($hasUncategorizedPaket && ! isset($seenSlugs['paket-menu'])) {
            $seenSlugs['paket-menu'] = true;
            $categories[] = ['slug' => 'paket-menu', 'label' => 'Paket Menu'];
        }

        foreach ([
            ['slug' => 'shared-space',  'label' => 'Shared Space'],
            ['slug' => 'private-space', 'label' => 'Private Space'],
            ['slug' => 'sewa-ruang',    'label' => 'Sewa Ruang'],
        ] as $roomCat) {
            if (! isset($seenSlugs[$roomCat['slug']])) {
                $seenSlugs[$roomCat['slug']] = true;
                $categories[] = $roomCat;
            }
        }

        $catalogItems = [];

        foreach ($menus as $menu) {
            $price = ($menu->harga_promo && $menu->harga_promo > 0 && $menu->harga_promo < $menu->harga)
                ? (int) $menu->harga_promo
                : (int) ($menu->harga ?? 0);

            $catSlug = (string) ($menu->kategori?->slug ?: Str::slug((string) ($menu->kategori?->nama_kategori ?? 'lainnya')));

            $catalogItems[] = [
                'id'        => 'menu-' . $menu->id_menu,
                'item_type' => 'menu',
                'ref_id'    => (int) $menu->id_menu,
                'name'      => (string) $menu->nama_menu,
                'desc'      => (string) ($menu->deskripsi ?: 'Menu pilihan Pangrango Space.'),
                'price'     => $price,
                'category'  => $catSlug,
                'is_room'   => false,
                'image'     => $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg'),
                'fallback'  => asset('images/latte.jpg'),
            ];
        }

        foreach ($pakets as $paket) {
            $price = ($paket->harga_promo && $paket->harga_promo > 0 && $paket->harga_promo < $paket->harga)
                ? (int) $paket->harga_promo
                : (int) ($paket->harga ?? 0);

            $isiPaket = $paket->detailPaket
                ->filter(fn ($d) => $d->menu !== null)
                ->map(fn ($d) => ($d->jumlah > 1 ? "{$d->jumlah}x " : '') . $d->menu->nama_menu)
                ->implode(' + ');

            $catSlug = (string) ($paket->kategori?->slug ?: 'paket-menu');

            $catalogItems[] = [
                'id'        => 'paket-' . $paket->id_paket_menu,
                'item_type' => 'paket',
                'ref_id'    => (int) $paket->id_paket_menu,
                'name'      => (string) $paket->nama_paket,
                'desc'      => (string) ($paket->deskripsi ?: ($isiPaket !== '' ? $isiPaket : 'Paket bundling Pangrango Space.')),
                'price'     => $price,
                'category'  => $catSlug,
                'is_room'   => false,
                'image'     => $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg'),
                'fallback'  => asset('images/sandwich.jpg'),
            ];
        }

        foreach ($ruangans as $ruangan) {
            $perJam = $ruangan->tarif->firstWhere('nama_paket', 'per_jam') ?? $ruangan->tarif->first();
            $hourlyPrice = $perJam ? (int) $perJam->harga_tarif : (int) ($ruangan->harga_ruangan ?? 0);

            $isPrivate = Str::lower((string) $ruangan->jenis_ruangan) === 'private';
            $seatCount = $isPrivate
                ? max(1, (int) $ruangan->kapasitas)
                : max(1, (int) ($ruangan->kursi_aktif_count ?: $ruangan->kapasitas));

            $capacityText = $isPrivate ? "Kapasitas {$seatCount} orang" : "{$seatCount} kursi aktif";
            $facilitiesText = $ruangan->fasilitas->pluck('nama_fasilitas')->take(3)->implode(', ');
            $desc = filled($ruangan->deskripsi)
                ? (string) $ruangan->deskripsi
                : ($facilitiesText !== '' ? "{$capacityText} · {$facilitiesText}" : "{$capacityText} · Ruangan coworking Pangrango Space.");

            $fallbackRel = $isPrivate ? 'images/private.jpg' : 'images/share.jpg';

            $catalogItems[] = [
                'id'        => 'room-' . $ruangan->id_ruangan,
                'item_type' => 'ruangan',
                'ref_id'    => (int) $ruangan->id_ruangan,
                'name'      => $ruangan->nama_ruangan . ' · 1 Jam',
                'desc'      => $desc,
                'price'     => $hourlyPrice,
                'category'  => $isPrivate ? 'private-space' : 'shared-space',
                'is_room'   => true,
                'image'     => $this->resolveImageUrl($ruangan->foto_ruangan, $fallbackRel),
                'fallback'  => asset($fallbackRel),
            ];
        }

        $requestedCategory = (string) $request->query('kategori', 'semua');
        $initialCategory = isset($seenSlugs[$requestedCategory]) ? $requestedCategory : 'semua';

        $nextTrxNumber = ((int) (Transaksi::query()->max('id_transaksi') ?? 0)) + 1;
        $nextOrderCode = '#TRX-' . str_pad((string) $nextTrxNumber, 4, '0', STR_PAD_LEFT);

        $pointRate = (int) (AturanPoin::query()
            ->where('status_aktif', true)
            ->orderByDesc('versi')
            ->value('nilai_rupiah_per_poin') ?? 100);
        if ($pointRate <= 0) {
            $pointRate = 100;
        }

        return view('kasir.menu', [
            'kasir'              => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'kasirDate'          => $now->translatedFormat('l, j F Y') . ' · Jl. Pinus Tinggi No. 27, Bogor',
            'categories'         => $categories,
            'catalogItems'       => $catalogItems,
            'initialCategory'    => $initialCategory,
            'nextOrderCode'      => $nextOrderCode,
            'pointRate'          => $pointRate,
        ]);
    }

    public function transactions(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $trxModels = Transaksi::query()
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

        $totalShiftTransactions = (int) Transaksi::query()->count();
        $fnbRevenue = (int) Transaksi::query()
            ->whereNotIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'menunggu_pembayaran'])
            ->sum('subtotal_menu');

        $paidPayments = Pembayaran::query()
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
                'id'       => (int) $trx->id_transaksi,
                'code'     => (string) $trx->kode_transaksi,
                'time'     => $dt ? $dt->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Walk-in Tamu')),
                'location' => $this->formatLocation($trx),
                'items'    => $this->formatOrderItems($trx),
                'method'   => $this->formatPaymentMethod($payment, $trx),
                'total'    => (int) $trx->total_bayar,
                'status'   => $this->resolveTransactionStatus($trx),
            ];
        })->values()->all();

        return view('kasir.transactions', [
            'kasir'              => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'summary'            => [
                'total_shift_transactions' => $totalShiftTransactions,
                'fnb_revenue'              => $fnbRevenue,
                'qris_count'               => $qrisCount,
                'tunai_count'              => $tunaiCount,
            ],
            'transactions'       => $transactions,
        ]);
    }

    public function status(Request $request): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $menuTrxModels = Transaksi::query()
            ->whereHas('detailMenu')
            ->whereNotIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'no_show'])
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
                'id'       => (int) $trx->id_transaksi,
                'code'     => (string) $trx->kode_transaksi,
                'time'     => $dt ? $dt->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                'date'     => $dt ? $dt->format('Y-m-d') : '',
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Pelanggan')),
                'location' => $this->formatLocation($trx),
                'items'    => $itemsText !== '' ? $itemsText : 'Pesanan Menu',
                'status'   => $hasPreparing ? 'Sedang Disiapkan' : 'Telah Disajikan',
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
                $timeLabel = $mulai->translatedFormat('d M Y') . ', ' . $mulai->format('H:i') . ' – ' . $selesai->format('H:i') . ' WIB';
            } elseif ($mulai) {
                $timeLabel = $mulai->translatedFormat('d M Y, H:i') . ' WIB';
            }

            $seatCodes = $this->extractSeatCodes($trx);
            $roomName = (string) ($trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking');
            $roomLabel = ! empty($seatCodes)
                ? "{$roomName} — Kursi " . implode(', ', $seatCodes)
                : $roomName;

            $status = match (true) {
                $trx->status_transaksi === 'no_show' => 'No Show',
                $trx->checkInOut?->waktu_check_out !== null || $trx->status_transaksi === 'selesai' => 'Check-out',
                $trx->checkInOut?->waktu_check_in !== null || $trx->status_transaksi === 'berlangsung' => 'Check-in',
                default => 'Menunggu',
            };

            return [
                'id'       => (int) $trx->id_transaksi,
                'code'     => (string) $trx->kode_transaksi,
                'time'     => $timeLabel,
                'date'     => $mulai ? $mulai->format('Y-m-d') : '',
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Pelanggan')),
                'room'     => $roomLabel,
                'guests'   => max(1, (int) $trx->jumlah_orang) . ' Tamu',
                'status'   => $status,
            ];
        })->values()->all();

        $initialTab = $request->query('tab', 'menu') === 'ruangan' ? 'ruangan' : 'menu';

        return view('kasir.status', [
            'kasir'              => $this->kasirMeta($now),
            'pendingStatusBadge' => $this->pendingStatusBadge(),
            'menuOrders'         => $menuOrders,
            'roomOrders'         => $roomOrders,
            'initialTab'         => $initialTab,
        ]);
    }

    private function kasirMeta(Carbon $now): object
    {
        $isMorningShift = (int) $now->format('H') < 16;

        return (object) [
            'name'        => auth()->user()?->nama ?? 'Kasir',
            'shift_label' => $isMorningShift ? 'Shift Pagi · Bogor' : 'Shift Sore · Bogor',
        ];
    }

    private function pendingStatusBadge(): int
    {
        $preparingMenus = (int) DetailTransaksiMenu::query()
            ->whereIn('status_penyajian', ['menunggu', 'diproses'])
            ->whereHas('transaksi', fn ($q) => $q->whereNotIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'no_show']))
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

        if ($trx->ruangan !== null) {
            $base = (string) $trx->ruangan->nama_ruangan;
            if (! empty($seatCodes)) {
                return "{$base} (Kursi " . implode(', ', $seatCodes) . ')';
            }
            if ((int) $trx->jumlah_orang > 0 && (int) $trx->subtotal_ruangan > 0) {
                return "{$base} · {$trx->jumlah_orang} tamu";
            }

            return $base;
        }

        $area = $snapshot['lokasi_layanan'] ?? $snapshot['area_layanan'] ?? null;
        $table = $snapshot['nomor_meja'] ?? $snapshot['meja'] ?? null;
        if (filled($area) && filled($table)) {
            return "{$area} · Meja {$table}";
        }
        if (filled($table)) {
            return "Area Cafe · Meja {$table}";
        }
        if (filled($area)) {
            return (string) $area;
        }

        return in_array((string) $trx->sumber_transaksi, ['offline', 'kasir', 'walk_in'], true)
            ? 'Walk-in Kasir'
            : 'Area Cafe / Takeaway';
    }

    private function formatOrderItems(Transaksi $trx): string
    {
        $parts = [];

        if ((int) $trx->subtotal_ruangan > 0 && $trx->ruangan !== null) {
            $parts[] = 'Sewa ' . $trx->ruangan->nama_ruangan;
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
                'qris'       => 'QRIS',
                'tunai'      => 'Tunai',
                'e_wallet'   => 'E-Wallet',
                'kartu_bank' => 'Kartu Bank',
                'transfer'   => 'Transfer',
                ''           => ucfirst((string) ($pay->penyedia_pembayaran ?: 'Midtrans')),
                default      => strtoupper(str_replace('_', ' ', $raw)),
            };

            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
            if (! empty($snapshot['channel_pembayaran']) && in_array($raw, ['e_wallet', 'kartu_bank'], true)) {
                $methodLabel .= ' (' . $snapshot['channel_pembayaran'] . ')';
            }
        }

        if ((int) $trx->poin_digunakan > 0) {
            $methodLabel .= ' · Poin';
        }

        return $methodLabel;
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

        if ($trx->detailMenu->isNotEmpty()) {
            $hasPreparing = $trx->detailMenu->contains(
                fn (DetailTransaksiMenu $dm) => in_array((string) $dm->status_penyajian, ['menunggu', 'diproses'], true)
            );

            return $hasPreparing ? 'Disiapkan' : 'Telah disajikan';
        }

        if ($trx->checkInOut?->waktu_check_out !== null || $trx->status_transaksi === 'selesai') {
            return 'Selesai';
        }
        if ($trx->checkInOut?->waktu_check_in !== null || $trx->status_transaksi === 'berlangsung') {
            return 'Check-in';
        }

        return 'Terkonfirmasi';
    }

    private function resolveImageUrl(?string $path, string $fallback): string
    {
        $target = filled($path) ? (string) $path : $fallback;

        if (Str::startsWith($target, ['http://', 'https://', '/'])) {
            return $target;
        }

        return asset($target);
    }
}
