<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
    <title>{{ ((($transaksi->snapshot_harga['tipe_pesanan'] ?? null) === 'menu') || ((int) $transaksi->subtotal_ruangan === 0 && (int) $transaksi->subtotal_menu > 0)) ? 'Struk Pesanan' : 'Struk Booking' }} {{ $transaksi->kode_transaksi }} — Pangrango Space</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        @media print {
            @page { margin: 8mm; }
            html, body { background: #ffffff !important; padding: 0 !important; }
            .receipt-shell {
                box-shadow: none !important;
                border-color: #cbd5e1 !important;
                border-radius: 16px !important;
                max-width: 100% !important;
            }
            .receipt-notch { display: none !important; }
        }
    </style>
</head>
<body class="bg-[#F4F6EE] text-[#333333] antialiased py-6 sm:py-10 px-3.5 sm:px-4 print:bg-white print:p-0" style="font-family:'Inter',sans-serif;">
    @php
        $tz = config('app.timezone', 'Asia/Jakarta');
        $isMenuOrder = (($transaksi->snapshot_harga['tipe_pesanan'] ?? null) === 'menu')
            || ((int) $transaksi->subtotal_ruangan === 0 && (int) $transaksi->subtotal_menu > 0);
        $menuLokasiAntar = (string) ($transaksi->snapshot_harga['lokasi_antar'] ?? ($transaksi->ruangan?->nama_ruangan ?? 'Area Cafe'));
        $menuKodeKursi = (string) ($transaksi->snapshot_harga['kode_kursi'] ?? '');
        $mulaiWib = $transaksi->waktu_mulai?->copy()->timezone($tz)->locale('id');
        $selesaiWib = $transaksi->waktu_selesai?->copy()->timezone($tz)->locale('id');
        $createdWib = $transaksi->tanggal_dibuat?->copy()->timezone($tz)->locale('id');
        $seatCodes = $transaksi->detailKursi->map(fn ($dk) => $dk->kursi?->kode_kursi)->filter()->implode(', ');
        $statusLabel = strtoupper(str_replace('_', ' ', (string) $transaksi->status_transaksi));
        $scheduleText = ($mulaiWib?->translatedFormat('d M Y') . ', ' . ($mulaiWib?->format('H:i') ?? '-') . ' – ' . ($selesaiWib?->format('H:i') ?? '-') . ' WIB');
        $createdText = $createdWib ? $createdWib->translatedFormat('d M Y, H:i') . ' WIB' : '-';
        $paymentText = $pembayaran
            ? strtoupper((string) ($pembayaran->metode_pembayaran ?? $pembayaran->penyedia_pembayaran))
            : null;
        $notes = (string) ($transaksi->catatan ?? '');

        $receiptExportData = [
            'is_menu_order' => $isMenuOrder,
            'receipt_title' => $isMenuOrder ? 'Struk Pesanan' : 'Struk Booking',
            'code_label' => $isMenuOrder ? 'NOMOR PESANAN' : 'KODE BOOKING',
            'nomor_pesanan' => $transaksi->orderNumber(),
            'kode_transaksi' => (string) $transaksi->kode_transaksi,
            'nomor_invoice' => $transaksi->nomor_invoice ? (string) $transaksi->nomor_invoice : null,
            'waktu_transaksi' => $createdText,
            'status' => $statusLabel,
            'nama_pemesan' => (string) ($transaksi->nama_tamu ?? $transaksi->pelanggan?->nama ?? '-'),
            'lokasi_antar' => $menuLokasiAntar . ($menuKodeKursi !== '' ? ' · ' . $menuKodeKursi : ''),
            'ruangan' => (string) ($transaksi->ruangan?->nama_ruangan ?? '-'),
            'jadwal' => $scheduleText,
            'kursi' => $seatCodes !== '' ? $seatCodes : null,
            'metode_bayar' => $paymentText,
            'items' => $transaksi->detailMenu->map(fn ($item): array => [
                'label' => $item->jumlah . '× ' . $item->nama_item_saat_pesan,
                'sub' => ((int) $item->subtotal === 0 && (int) $item->jumlah_gratis > 0)
                    ? 'Gratis (Bonus Ruangan)'
                    : ((int) $item->harga_satuan_saat_pesan > 0 ? '@ Rp ' . number_format((int) $item->harga_satuan_saat_pesan, 0, ',', '.') : ''),
                'value' => (int) $item->subtotal === 0
                    ? 'Gratis Rp 0'
                    : 'Rp ' . number_format((int) $item->subtotal, 0, ',', '.'),
            ])->values()->all(),
            'subtotal_ruangan_num' => (int) $transaksi->subtotal_ruangan,
            'subtotal_menu_num' => (int) $transaksi->subtotal_menu,
            'subtotal_ruangan' => 'Rp ' . number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.'),
            'subtotal_menu' => 'Rp ' . number_format((int) $transaksi->subtotal_menu, 0, ',', '.'),
            'diskon_poin_label' => (int) $transaksi->nilai_diskon_poin > 0
                ? 'Diskon Poin (' . (int) $transaksi->poin_digunakan . ' poin)'
                : null,
            'diskon_poin' => (int) $transaksi->nilai_diskon_poin > 0
                ? '- Rp ' . number_format((int) $transaksi->nilai_diskon_poin, 0, ',', '.')
                : null,
            'pajak' => (int) $transaksi->pajak > 0
                ? 'Rp ' . number_format((int) $transaksi->pajak, 0, ',', '.')
                : null,
            'total_bayar' => 'Rp ' . number_format((int) $transaksi->total_bayar, 0, ',', '.'),
            'poin_didapatkan' => (int) $transaksi->poin_didapatkan,
        ];
    @endphp

    <script type="application/json" id="receipt-export-data">@json($receiptExportData)</script>

    {{-- Alert Tengah: Ceklis + "Struk berhasil dicetak" (hanya tampil 1x setelah bayar) --}}
    @if (!empty($showPrintedAlert))
        <div
            id="receipt-printed-alert"
            role="alert"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/20 transition-opacity duration-200 print:hidden"
        >
            <div class="w-full max-w-[290px] sm:max-w-xs rounded-2xl bg-white border border-slate-200 shadow-xl px-6 py-7 flex flex-col items-center text-center gap-3.5">
                <div class="w-14 h-14 rounded-full bg-emerald-50 border-2 border-emerald-200 text-emerald-600 flex items-center justify-center">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
                <p class="text-base font-bold text-[#1B3800]" style="font-family:'Plus Jakarta Sans',sans-serif;">
                    Struk berhasil dicetak
                </p>
            </div>
        </div>
    @endif

    <div class="max-w-lg mx-auto space-y-4">
        {{-- Baris Tombol Kembali di Atas & Badge Struk Tercetak --}}
        <div class="flex items-center justify-between gap-3 print:hidden">
            <a
                href="{{ route('customer.orders') }}"
                class="group inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-[#1B3800] text-xs font-bold shadow-2xs transition-all duration-200 active:scale-95 whitespace-nowrap"
            >
                <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover:-translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
                    </svg>
                </span>
                <span>Kembali</span>
            </a>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold whitespace-nowrap">
                <span>&#10003;</span>
                <span>Struk Tercetak</span>
            </span>
        </div>

        {{-- Kartu Struk Utama --}}
        <div class="receipt-shell relative bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-[#1B3800]/5 overflow-hidden print:shadow-none">
            {{-- Header Brand --}}
            <div class="relative bg-gradient-to-br from-[#1B3800] via-[#1B3800] to-[#274F03] px-5 sm:px-7 py-5 text-white print:bg-none print:bg-white print:text-[#1B3800] print:border-b print:border-slate-300">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl bg-white p-1.5 shadow-sm shrink-0 flex items-center justify-center print:border print:border-slate-200">
                            <img src="{{ asset('images/logo-dark.png') }}" alt="Pangrango Space" class="w-full h-full object-contain">
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#94DD22] print:text-[#5b8e09]">
                                Pangrango Space &bull; Coffee &amp; Work
                            </p>
                            <h1 class="mt-0.5 text-lg sm:text-xl font-extrabold tracking-tight leading-tight" style="font-family:'Plus Jakarta Sans',sans-serif;">
                                {{ $isMenuOrder ? 'Struk Pesanan' : 'Struk Booking' }}
                            </h1>
                            <p class="mt-0.5 text-[11px] text-white/75 print:text-slate-500 truncate">
                                Jl. Pinus Tinggi No. 27, Bogor
                            </p>
                        </div>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#94DD22] text-[#1B3800] text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wide shrink-0 shadow-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#1B3800]"></span>
                        <span>{{ str_replace('_', ' ', $transaksi->status_transaksi) }}</span>
                    </span>
                </div>
            </div>

            {{-- Kotak Nomor Pesanan & Kode Tiket + Perforasi --}}
            <div class="relative px-5 sm:px-7 pt-5 pb-4 bg-white">
                <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] px-4 sm:px-5 py-4 text-center">
                    <p class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-[#5b8e09]">
                        {{ $isMenuOrder ? 'Nomor Pesanan' : 'Kode Booking' }}
                    </p>
                    <p class="mt-0.5 font-mono text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-wider select-all">
                        {{ $transaksi->orderNumber() }}
                    </p>
                    @if ($transaksi->kode_transaksi !== $transaksi->orderNumber())
                        <p class="mt-1.5 text-[11px] font-semibold text-slate-500">
                            <span>{{ $isMenuOrder ? 'Kode Pesanan' : 'Kode Booking' }}:</span>
                            <span class="font-mono font-bold text-[#1B3800] break-all select-all">{{ $transaksi->kode_transaksi }}</span>
                        </p>
                    @endif
                    <div class="mt-2.5 flex flex-wrap items-center justify-center gap-2 text-[11px] text-slate-600">
                        @if ($transaksi->nomor_invoice)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-white border border-slate-200 font-mono text-[10px] font-semibold text-slate-600 break-all">
                                Invoice: {{ $transaksi->nomor_invoice }}
                            </span>
                        @endif
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] font-medium text-slate-600">
                            {{ $createdText }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Garis Perforasi Tiket --}}
            <div class="relative flex items-center px-5 sm:px-7">
                <span class="receipt-notch -ml-8 w-5 h-5 rounded-full bg-[#F4F6EE] border-r border-slate-200/90 shrink-0"></span>
                <div class="flex-1 border-t-2 border-dashed border-slate-200"></div>
                <span class="receipt-notch -mr-8 w-5 h-5 rounded-full bg-[#F4F6EE] border-l border-slate-200/90 shrink-0"></span>
            </div>

            <div class="px-5 sm:px-7 py-5 space-y-5">
                {{-- Metadata Transaksi --}}
                <div class="rounded-2xl bg-slate-50/80 border border-slate-200/75 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="block text-[11px] text-slate-500">Nomor Pesanan</span>
                        <span class="font-mono font-extrabold text-[#1B3800]">{{ $transaksi->orderNumber() }}</span>
                    </div>
                    @if ($transaksi->kode_transaksi !== $transaksi->orderNumber())
                        <div>
                            <span class="block text-[11px] text-slate-500">Kode Transaksi</span>
                            <span class="font-mono font-bold text-[#1B3800] break-all">{{ $transaksi->kode_transaksi }}</span>
                        </div>
                    @endif
                    <div>
                        <span class="block text-[11px] text-slate-500">Nama Pemesan</span>
                        <span class="font-bold text-[#1B3800]">{{ $transaksi->nama_tamu ?? $transaksi->pelanggan?->nama }}</span>
                    </div>

                    @if ($isMenuOrder)
                        <div>
                            <span class="block text-[11px] text-slate-500">Tipe Pesanan</span>
                            <span class="font-bold text-[#1B3800]">Pesanan Menu F&amp;B</span>
                        </div>
                        <div>
                            <span class="block text-[11px] text-slate-500">Lokasi Antar</span>
                            <span class="font-bold text-[#1B3800]">
                                {{ $menuLokasiAntar }}{{ $menuKodeKursi !== '' ? ' · ' . $menuKodeKursi : '' }}
                            </span>
                        </div>
                    @else
                        <div>
                            <span class="block text-[11px] text-slate-500">Ruangan</span>
                            <span class="font-bold text-[#1B3800]">{{ $transaksi->ruangan?->nama_ruangan }}</span>
                        </div>
                        <div>
                            <span class="block text-[11px] text-slate-500">Kapasitas / Tamu</span>
                            <span class="font-bold text-[#1B3800]">{{ (int) ($transaksi->jumlah_orang ?? 1) }} {{ $transaksi->ruangan?->jenis_ruangan === 'shared' ? 'kursi' : 'orang' }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="block text-[11px] text-slate-500">Jadwal Penggunaan</span>
                            <span class="font-bold text-[#1B3800]">{{ $scheduleText }}</span>
                        </div>
                        @if ($seatCodes !== '')
                            <div class="sm:col-span-2">
                                <span class="block text-[11px] text-slate-500">Kursi Terkunci</span>
                                <span class="font-mono font-bold text-[#1B3800]">{{ $seatCodes }}</span>
                            </div>
                        @endif
                    @endif

                    @if ($paymentText)
                        <div class="sm:col-span-2 pt-2 border-t border-slate-200/70 flex items-center justify-between">
                            <span class="text-[11px] text-slate-500">Metode Bayar</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 font-bold text-[11px] text-[#1B3800] uppercase">
                                {{ $paymentText }}
                            </span>
                        </div>
                    @endif
                </div>

                {{-- Rincian Pembelian --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-slate-500" style="font-family:'Plus Jakarta Sans',sans-serif;">
                            Rincian Pembelian
                        </h2>
                        <span class="text-[11px] text-slate-400">
                            {{ ($isMenuOrder ? 0 : 1) + $transaksi->detailMenu->count() }} item
                        </span>
                    </div>

                    <div class="divide-y divide-slate-100 rounded-2xl border border-slate-200/80 px-4 text-xs">
                        @if (! $isMenuOrder || (int) $transaksi->subtotal_ruangan > 0)
                            <div class="py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#1B3800]">Sewa {{ $transaksi->ruangan?->nama_ruangan ?? 'Ruangan' }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $scheduleText }}{{ $seatCodes !== '' ? ' · Kursi ' . $seatCodes : '' }}
                                    </p>
                                </div>
                                <span class="font-mono font-bold text-[#1B3800] tabular-nums shrink-0">
                                    Rp {{ number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif

                        @foreach ($transaksi->detailMenu as $item)
                            @php
                                $isBonusFree = (int) $item->subtotal === 0 && (int) $item->jumlah_gratis > 0;
                            @endphp
                            <div class="py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#1B3800]">{{ $item->jumlah }}&times; {{ $item->nama_item_saat_pesan }}</p>
                                    @if ($isBonusFree)
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] text-[10px] font-bold">
                                            Gratis · Bonus Ruangan
                                        </span>
                                    @elseif ((int) $item->harga_satuan_saat_pesan > 0)
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            @ Rp {{ number_format((int) $item->harga_satuan_saat_pesan, 0, ',', '.') }}
                                        </p>
                                    @endif
                                </div>
                                <span class="font-mono font-bold tabular-nums shrink-0 {{ $isBonusFree ? 'text-[#5b8e09]' : 'text-[#1B3800]' }}">
                                    {{ (int) $item->subtotal === 0 ? 'Rp 0' : 'Rp ' . number_format((int) $item->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Ringkasan Biaya --}}
                <div class="space-y-2 text-xs pt-1">
                    @if (! $isMenuOrder || (int) $transaksi->subtotal_ruangan > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal Ruangan</span>
                            <span class="font-mono font-semibold tabular-nums text-[#1B3800]">Rp {{ number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ($isMenuOrder || (int) $transaksi->subtotal_menu > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal F&amp;B</span>
                            <span class="font-mono font-semibold tabular-nums text-[#1B3800]">Rp {{ number_format((int) $transaksi->subtotal_menu, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ($transaksi->nilai_diskon_poin > 0)
                        <div class="flex justify-between text-[#5b8e09] font-medium">
                            <span>Diskon Poin ({{ $transaksi->poin_digunakan }} poin)</span>
                            <span class="font-mono font-bold tabular-nums">- Rp {{ number_format((int) $transaksi->nilai_diskon_poin, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ($transaksi->pajak > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Pajak</span>
                            <span class="font-mono font-semibold tabular-nums text-[#1B3800]">Rp {{ number_format((int) $transaksi->pajak, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="mt-3 rounded-2xl bg-[#1B3800] text-white px-4 py-3.5 flex items-center justify-between gap-3 print:bg-[#F4F6EE] print:text-[#1B3800] print:border print:border-[#1B3800]">
                        <span class="text-sm font-extrabold" style="font-family:'Plus Jakarta Sans',sans-serif;">Total Dibayar</span>
                        <span class="font-mono text-lg sm:text-xl font-extrabold tabular-nums">Rp {{ number_format((int) $transaksi->total_bayar, 0, ',', '.') }}</span>
                    </div>

                    @if ((int) $transaksi->poin_didapatkan > 0)
                        <div class="rounded-xl bg-[#F4F6EE] border border-[#C3E69A] px-3.5 py-2 flex items-center justify-between text-[11px] font-bold text-[#1B3800]">
                            <span>Poin Loyalitas Diperoleh</span>
                            <span class="text-[#5b8e09]">+{{ number_format((int) $transaksi->poin_didapatkan, 0, ',', '.') }} Poin</span>
                        </div>
                    @endif

                    @if ($notes !== '')
                        <div class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-[11px] text-slate-600">
                            <span class="font-bold text-[#1B3800]">Catatan:</span> {{ $notes }}
                        </div>
                    @endif
                </div>

                {{-- Tombol Unduh Struk PNG --}}
                <div class="pt-2 flex justify-center print:hidden">
                    <button
                        id="btn-download-receipt-image"
                        type="button"
                        class="w-full sm:w-auto sm:min-w-[240px] inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-extrabold text-xs cursor-pointer transition-all shadow-xs active:scale-[0.98] whitespace-nowrap"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                        </svg>
                        <span>Unduh Struk</span>
                    </button>
                </div>

                {{-- Footer Struk --}}
                <div class="pt-3 border-t border-dashed border-slate-200 text-center space-y-1">
                    <p class="text-[11px] font-semibold text-[#1B3800]">Terima kasih telah berkunjung ke Pangrango Space!</p>
                    <p class="text-[10px] text-slate-400">Tunjukkan struk ini kepada barista atau kasir saat check-in maupun pengambilan pesanan.</p>
                </div>

                {{-- Fallback Preview Gambar untuk iPhone / WebView HP jika browser menahan unduhan otomatis --}}
                <div id="receipt-mobile-preview" class="hidden pt-4 border-t border-slate-200 text-center space-y-2.5 print:hidden">
                    <p class="text-[11px] font-semibold text-[#1B3800]">
                        Gambar struk siap! Jika tidak otomatis tersimpan, tekan &amp; tahan gambar di bawah lalu pilih <strong>Simpan ke Foto / Unduh Gambar</strong>.
                    </p>
                    <img id="receipt-preview-img" alt="Gambar Struk Booking" class="w-full rounded-2xl border border-slate-200 shadow-xs">
                </div>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const alertOverlay = document.getElementById('receipt-printed-alert');
            if (alertOverlay) {
                let alertTimer = setTimeout(() => {
                    alertOverlay.classList.add('hidden');
                }, 2200);
                const closeAlert = () => {
                    alertOverlay.classList.add('hidden');
                    if (alertTimer) {
                        clearTimeout(alertTimer);
                        alertTimer = null;
                    }
                };
                alertOverlay.addEventListener('click', closeAlert);
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') closeAlert();
                });
            }

            const btn = document.getElementById('btn-download-receipt-image');
            const dataEl = document.getElementById('receipt-export-data');
            if (!btn || !dataEl) return;

            const roundRectPath = (ctx, x, y, w, h, r) => {
                const rad = typeof r === 'number' ? { tl: r, tr: r, br: r, bl: r } : r;
                ctx.beginPath();
                ctx.moveTo(x + rad.tl, y);
                ctx.lineTo(x + w - rad.tr, y);
                ctx.quadraticCurveTo(x + w, y, x + w, y + rad.tr);
                ctx.lineTo(x + w, y + h - rad.br);
                ctx.quadraticCurveTo(x + w, y + h, x + w - rad.br, y + h);
                ctx.lineTo(x + rad.bl, y + h);
                ctx.quadraticCurveTo(x, y + h, x, y + h - rad.bl);
                ctx.lineTo(x, y + rad.tl);
                ctx.quadraticCurveTo(x, y, x + rad.tl, y);
                ctx.closePath();
            };

            const drawReceiptCanvas = (data) => {
                const scale = 2;
                const outerW = 600;
                const pad = 28;
                const cardW = outerW - pad * 2;
                const innerPad = 28;

                const detailRows = [
                    ['Nomor Pesanan', data.nomor_pesanan || data.kode_transaksi, true],
                    ...(data.kode_transaksi && data.kode_transaksi !== data.nomor_pesanan ? [['Kode Transaksi', data.kode_transaksi, true]] : []),
                    ['Nama Pemesan', data.nama_pemesan, false],
                    ['Waktu', data.waktu_transaksi || '-', false],
                ];
                if (data.is_menu_order) {
                    detailRows.push(['Tipe Pesanan', 'Pesanan Menu F&B', false]);
                    detailRows.push(['Lokasi Antar', data.lokasi_antar, false]);
                } else {
                    detailRows.push(['Ruangan', data.ruangan, false]);
                    detailRows.push(['Jadwal', data.jadwal, false]);
                    if (data.kursi) detailRows.push(['Kursi Terkunci', data.kursi, false]);
                }
                if (data.metode_bayar) detailRows.push(['Metode Bayar', data.metode_bayar, false]);

                const fnbItems = Array.isArray(data.items) ? data.items : [];
                const costRows = [];
                if (!data.is_menu_order || Number(data.subtotal_ruangan_num || 0) > 0) {
                    costRows.push(['Subtotal Ruangan', data.subtotal_ruangan, '#1B3800']);
                }
                if (data.is_menu_order || Number(data.subtotal_menu_num || 0) > 0) {
                    costRows.push(['Subtotal F&B', data.subtotal_menu, '#1B3800']);
                }
                if (data.diskon_poin_label && data.diskon_poin) {
                    costRows.push([data.diskon_poin_label, data.diskon_poin, '#5b8e09']);
                }
                if (data.pajak) {
                    costRows.push(['Pajak', data.pajak, '#1B3800']);
                }

                const hasRoomItem = !data.is_menu_order || Number(data.subtotal_ruangan_num || 0) > 0;
                const itemCount = (hasRoomItem ? 1 : 0) + fnbItems.length;

                let cardH = 0;
                const headerH = 104;
                const codeBoxH = data.nomor_invoice ? 92 : 74;
                cardH += headerH + 22 + codeBoxH + 28;
                cardH += detailRows.length * 26 + 20;
                if (itemCount > 0) {
                    cardH += 20 + 26 + itemCount * 36 + 10;
                }
                cardH += 20 + costRows.length * 24 + 14 + 52;
                if (Number(data.poin_didapatkan || 0) > 0) cardH += 36;
                cardH += 64;

                const outerH = cardH + pad * 2;
                const canvas = document.createElement('canvas');
                canvas.width = outerW * scale;
                canvas.height = outerH * scale;
                const ctx = canvas.getContext('2d');
                ctx.scale(scale, scale);

                ctx.fillStyle = '#F4F6EE';
                ctx.fillRect(0, 0, outerW, outerH);

                ctx.save();
                ctx.shadowColor = 'rgba(27, 56, 0, 0.10)';
                ctx.shadowBlur = 22;
                ctx.shadowOffsetY = 8;
                roundRectPath(ctx, pad, pad, cardW, cardH, 24);
                ctx.fillStyle = '#FFFFFF';
                ctx.fill();
                ctx.restore();

                roundRectPath(ctx, pad, pad, cardW, cardH, 24);
                ctx.strokeStyle = '#E2E8F0';
                ctx.lineWidth = 1;
                ctx.stroke();

                // Header hijau gelap
                ctx.save();
                roundRectPath(ctx, pad, pad, cardW, headerH, { tl: 24, tr: 24, br: 0, bl: 0 });
                ctx.fillStyle = '#1B3800';
                ctx.fill();
                ctx.restore();

                ctx.fillStyle = '#94DD22';
                ctx.font = '700 10.5px "Plus Jakarta Sans", Inter, sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText('PANGRANGO SPACE • COFFEE & WORK', pad + innerPad, pad + 34);

                ctx.fillStyle = '#FFFFFF';
                ctx.font = '800 22px "Plus Jakarta Sans", Inter, sans-serif';
                ctx.fillText(data.receipt_title || 'Struk Booking', pad + innerPad, pad + 62);

                ctx.fillStyle = 'rgba(255,255,255,0.75)';
                ctx.font = '500 11px Inter, sans-serif';
                ctx.fillText('Jl. Pinus Tinggi No. 27, Bogor', pad + innerPad, pad + 82);

                // Badge status
                ctx.font = '800 10.5px "Plus Jakarta Sans", Inter, sans-serif';
                const badgeText = data.status || 'TERKONFIRMASI';
                const badgeW = Math.max(96, ctx.measureText(badgeText).width + 26);
                const badgeH = 26;
                const badgeX = pad + cardW - innerPad - badgeW;
                const badgeY = pad + 38;
                roundRectPath(ctx, badgeX, badgeY, badgeW, badgeH, 13);
                ctx.fillStyle = '#94DD22';
                ctx.fill();
                ctx.fillStyle = '#1B3800';
                ctx.textAlign = 'center';
                ctx.fillText(badgeText, badgeX + badgeW / 2, badgeY + 17);

                // Kotak Kode
                let y = pad + headerH + 22;
                roundRectPath(ctx, pad + innerPad, y, cardW - innerPad * 2, codeBoxH, 16);
                ctx.fillStyle = '#F7FAF1';
                ctx.fill();
                ctx.strokeStyle = '#C3E69A';
                ctx.lineWidth = 1;
                ctx.stroke();

                const centerX = pad + cardW / 2;
                ctx.textAlign = 'center';
                ctx.fillStyle = '#5b8e09';
                ctx.font = '800 10.5px Inter, sans-serif';
                ctx.fillText(data.code_label || 'KODE BOOKING', centerX, y + 24);

                ctx.fillStyle = '#1B3800';
                ctx.font = '800 20px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
                ctx.fillText(data.kode_transaksi, centerX, y + 52);

                if (data.nomor_invoice) {
                    ctx.fillStyle = '#64748B';
                    ctx.font = '500 11.5px Inter, sans-serif';
                    ctx.fillText('Invoice: ' + data.nomor_invoice, centerX, y + 74);
                }

                // Garis perforasi + takik kiri kanan
                y += codeBoxH + 16;
                const leftX = pad + innerPad;
                const rightX = pad + cardW - innerPad;
                ctx.save();
                ctx.setLineDash([5, 4]);
                ctx.strokeStyle = '#CBD5E1';
                ctx.beginPath();
                ctx.moveTo(pad + 12, y);
                ctx.lineTo(pad + cardW - 12, y);
                ctx.stroke();
                ctx.restore();

                ctx.fillStyle = '#F4F6EE';
                ctx.beginPath();
                ctx.arc(pad, y, 9, 0, Math.PI * 2);
                ctx.fill();
                ctx.beginPath();
                ctx.arc(pad + cardW, y, 9, 0, Math.PI * 2);
                ctx.fill();

                y += 24;
                for (const [label, val, isMono] of detailRows) {
                    ctx.textAlign = 'left';
                    ctx.fillStyle = '#64748B';
                    ctx.font = '500 12.5px Inter, sans-serif';
                    ctx.fillText(label, leftX, y);

                    ctx.textAlign = 'right';
                    ctx.fillStyle = '#1B3800';
                    ctx.font = isMono
                        ? '700 12.5px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace'
                        : '700 12.5px Inter, sans-serif';
                    ctx.fillText(String(val ?? '-'), rightX, y);
                    y += 26;
                }

                const drawDivider = (posY) => {
                    ctx.beginPath();
                    ctx.moveTo(leftX, posY);
                    ctx.lineTo(rightX, posY);
                    ctx.strokeStyle = '#E2E8F0';
                    ctx.lineWidth = 1;
                    ctx.stroke();
                };

                if (itemCount > 0) {
                    y += 4;
                    drawDivider(y);
                    y += 22;
                    ctx.textAlign = 'left';
                    ctx.fillStyle = '#64748B';
                    ctx.font = '800 10.5px "Plus Jakarta Sans", Inter, sans-serif';
                    ctx.fillText('RINCIAN PEMBELIAN', leftX, y);
                    y += 22;

                    if (hasRoomItem) {
                        ctx.textAlign = 'left';
                        ctx.fillStyle = '#1B3800';
                        ctx.font = '700 12.5px Inter, sans-serif';
                        ctx.fillText(`Sewa ${data.ruangan}`, leftX, y);
                        ctx.textAlign = 'right';
                        ctx.fillText(data.subtotal_ruangan, rightX, y);
                        ctx.textAlign = 'left';
                        ctx.fillStyle = '#64748B';
                        ctx.font = '400 11px Inter, sans-serif';
                        ctx.fillText(`${data.jadwal}${data.kursi ? ' · Kursi ' + data.kursi : ''}`, leftX, y + 15);
                        y += 36;
                    }

                    for (const item of fnbItems) {
                        ctx.textAlign = 'left';
                        ctx.fillStyle = '#1B3800';
                        ctx.font = '700 12.5px Inter, sans-serif';
                        ctx.fillText(item.label, leftX, y);

                        ctx.textAlign = 'right';
                        ctx.fillStyle = '#1B3800';
                        ctx.fillText(item.value, rightX, y);

                        if (item.sub) {
                            ctx.textAlign = 'left';
                            ctx.fillStyle = item.sub.startsWith('Gratis') ? '#5b8e09' : '#64748B';
                            ctx.font = '500 11px Inter, sans-serif';
                            ctx.fillText(item.sub, leftX, y + 15);
                        }
                        y += 36;
                    }
                }

                y += 4;
                drawDivider(y);
                y += 22;

                for (const [label, val, color] of costRows) {
                    ctx.textAlign = 'left';
                    ctx.fillStyle = color === '#5b8e09' ? '#5b8e09' : '#64748B';
                    ctx.font = '500 12.5px Inter, sans-serif';
                    ctx.fillText(label, leftX, y);

                    ctx.textAlign = 'right';
                    ctx.fillStyle = color;
                    ctx.font = '700 12.5px Inter, sans-serif';
                    ctx.fillText(val, rightX, y);
                    y += 24;
                }

                // Blok Total Dibayar
                y += 6;
                roundRectPath(ctx, leftX, y, rightX - leftX, 46, 14);
                ctx.fillStyle = '#1B3800';
                ctx.fill();

                ctx.textAlign = 'left';
                ctx.fillStyle = '#FFFFFF';
                ctx.font = '800 14px "Plus Jakarta Sans", Inter, sans-serif';
                ctx.fillText('Total Dibayar', leftX + 16, y + 28);

                ctx.textAlign = 'right';
                ctx.fillStyle = '#94DD22';
                ctx.font = '800 17px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
                ctx.fillText(data.total_bayar, rightX - 16, y + 28);
                y += 62;

                if (Number(data.poin_didapatkan || 0) > 0) {
                    roundRectPath(ctx, leftX, y - 6, rightX - leftX, 28, 10);
                    ctx.fillStyle = '#F4F6EE';
                    ctx.fill();
                    ctx.textAlign = 'left';
                    ctx.fillStyle = '#1B3800';
                    ctx.font = '700 11.5px Inter, sans-serif';
                    ctx.fillText('Poin Loyalitas Diperoleh', leftX + 12, y + 12);
                    ctx.textAlign = 'right';
                    ctx.fillStyle = '#5b8e09';
                    ctx.fillText(`+${data.poin_didapatkan} Poin`, rightX - 12, y + 12);
                    y += 34;
                }

                ctx.textAlign = 'center';
                ctx.fillStyle = '#1B3800';
                ctx.font = '700 11.5px Inter, sans-serif';
                ctx.fillText('Terima kasih telah berkunjung ke Pangrango Space!', centerX, y + 10);
                ctx.fillStyle = '#94A3B8';
                ctx.font = '500 10.5px Inter, sans-serif';
                ctx.fillText('Jl. Pinus Tinggi No. 27, Bogor · Simpan struk ini sebagai bukti transaksi', centerX, y + 26);

                return canvas;
            };

            btn.addEventListener('click', async () => {
                const originalText = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Menyiapkan gambar...';

                try {
                    if (document.fonts && document.fonts.ready) {
                        await document.fonts.ready;
                    }
                    const data = JSON.parse(dataEl.textContent || '{}');
                    const canvas = drawReceiptCanvas(data);
                    const fileName = `Struk-${data.kode_transaksi || 'Booking'}.png`;
                    const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '')
                        || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches);

                    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
                    if (!blob) return;

                    if (isMobile && typeof File !== 'undefined' && navigator.share && navigator.canShare) {
                        const file = new File([blob], fileName, { type: 'image/png' });
                        if (navigator.canShare({ files: [file] })) {
                            try {
                                await navigator.share({
                                    title: `Struk Booking ${data.kode_transaksi || ''}`.trim(),
                                    files: [file],
                                });
                                return;
                            } catch (err) {
                                if (err && err.name === 'AbortError') return;
                            }
                        }
                    }

                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = fileName;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    setTimeout(() => URL.revokeObjectURL(url), 1500);

                    if (isMobile) {
                        const previewBox = document.getElementById('receipt-mobile-preview');
                        const previewImg = document.getElementById('receipt-preview-img');
                        if (previewBox && previewImg) {
                            previewImg.src = canvas.toDataURL('image/png');
                            previewBox.classList.remove('hidden');
                            previewBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    }
                } finally {
                    btn.disabled = false;
                    btn.textContent = originalText;
                }
            });
        })();
    </script>
</body>
</html>
