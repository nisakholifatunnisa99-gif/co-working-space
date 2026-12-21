<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
    <title>Struk Booking {{ $transaksi->kode_transaksi }} — Pangrango Space</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-[#F7F9F5] text-[#333333] antialiased py-8 px-4 print:bg-white print:p-0" style="font-family:'Inter',sans-serif;">
    @php
        $isMenuOrder = (($transaksi->snapshot_harga['tipe_pesanan'] ?? null) === 'menu')
            || ((int) $transaksi->subtotal_ruangan === 0 && (int) $transaksi->subtotal_menu > 0);
        $menuLokasiAntar = (string) ($transaksi->snapshot_harga['lokasi_antar'] ?? ($transaksi->ruangan?->nama_ruangan ?? 'Area Cafe'));
        $menuKodeKursi = (string) ($transaksi->snapshot_harga['kode_kursi'] ?? '');
        $autoPrint = (bool) ($autoPrint ?? false);
        $mulaiWib = $transaksi->waktu_mulai?->copy()->timezone('Asia/Jakarta');
        $selesaiWib = $transaksi->waktu_selesai?->copy()->timezone('Asia/Jakarta');
        $seatCodes = $transaksi->detailKursi->map(fn ($dk) => $dk->kursi?->kode_kursi)->filter()->implode(', ');
        $statusLabel = strtoupper(str_replace('_', ' ', (string) $transaksi->status_transaksi));
        $scheduleText = ($mulaiWib?->format('d M Y, H:i') ?? '-') . ' – ' . ($selesaiWib?->format('H:i') ?? '-') . ' WIB';
        $paymentText = $pembayaran
            ? strtoupper((string) ($pembayaran->metode_pembayaran ?? $pembayaran->penyedia_pembayaran))
            : null;
        $autoPrint = request()->boolean('auto_print');

        $receiptExportData = [
            'is_menu_order' => $isMenuOrder,
            'kode_transaksi' => (string) $transaksi->kode_transaksi,
            'nomor_invoice' => $transaksi->nomor_invoice ? (string) $transaksi->nomor_invoice : null,
            'status' => $statusLabel,
            'nama_pemesan' => (string) ($transaksi->nama_tamu ?? $transaksi->pelanggan?->nama ?? '-'),
            'lokasi_antar' => $menuLokasiAntar . ($menuKodeKursi !== '' ? ' · ' . $menuKodeKursi : ''),
            'ruangan' => (string) ($transaksi->ruangan?->nama_ruangan ?? '-'),
            'jadwal' => $scheduleText,
            'kursi' => $seatCodes !== '' ? $seatCodes : null,
            'metode_bayar' => $paymentText,
            'items' => $transaksi->detailMenu->map(fn ($item): array => [
                'label' => $item->jumlah . '× ' . $item->nama_item_saat_pesan,
                'value' => (int) $item->subtotal === 0
                    ? 'Gratis Rp 0'
                    : 'Rp ' . number_format((int) $item->subtotal, 0, ',', '.'),
            ])->values()->all(),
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
        ];
    @endphp

    <script type="application/json" id="receipt-export-data">@json($receiptExportData)</script>

    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden print:shadow-none print:border-0">
        <div class="bg-[#1B3800] px-5 sm:px-6 py-5 text-white flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-[#94DD22]">Pangrango Space &bull; Coffee &amp; Work</p>
                <h1 class="mt-1 text-lg sm:text-xl font-extrabold" style="font-family:'Plus Jakarta Sans',sans-serif;">
                    {{ $isMenuOrder ? 'Struk Pesanan' : 'Struk Booking' }}
                </h1>
            </div>
            <span class="px-3 py-1 rounded-full bg-[#94DD22] text-[#1B3800] text-[11px] sm:text-xs font-extrabold uppercase shrink-0">
                {{ str_replace('_', ' ', $transaksi->status_transaksi) }}
            </span>
        </div>

        <div class="p-5 sm:p-6 space-y-5">
            <div class="rounded-2xl border border-[#C3E69A] bg-[#F4F6EE] px-4 sm:px-5 py-4 text-center">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5b8e09]">
                    {{ $isMenuOrder ? 'Kode Pesanan' : 'Kode Booking' }}
                </p>
                <p class="mt-1 font-mono text-base sm:text-lg font-extrabold text-[#1B3800] tracking-wider break-all">
                    {{ $transaksi->kode_transaksi }}
                </p>
                @if ($transaksi->nomor_invoice)
                    <p class="text-xs text-slate-500 mt-0.5 break-all">Invoice: {{ $transaksi->nomor_invoice }}</p>
                @endif
            </div>

            <div class="space-y-2.5 text-xs sm:text-sm">
                <div class="flex justify-between items-start gap-3">
                    <span class="text-slate-500 shrink-0">Kode Transaksi</span>
                    <span class="font-mono font-bold text-[#1B3800] text-right break-all">{{ $transaksi->kode_transaksi }}</span>
                </div>
                <div class="flex justify-between items-start gap-3">
                    <span class="text-slate-500 shrink-0">Nama Pemesan</span>
                    <span class="font-bold text-[#1B3800] text-right">{{ $transaksi->nama_tamu ?? $transaksi->pelanggan?->nama }}</span>
                </div>
                @if ($isMenuOrder)
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-slate-500 shrink-0">Tipe Pesanan</span>
                        <span class="font-bold text-[#1B3800] text-right">Pesanan Menu F&amp;B</span>
                    </div>
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-slate-500 shrink-0">Lokasi Antar</span>
                        <span class="font-bold text-[#1B3800] text-right">
                            {{ $menuLokasiAntar }}{{ $menuKodeKursi !== '' ? ' · ' . $menuKodeKursi : '' }}
                        </span>
                    </div>
                @else
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-slate-500 shrink-0">Ruangan</span>
                        <span class="font-bold text-[#1B3800] text-right">{{ $transaksi->ruangan?->nama_ruangan }}</span>
                    </div>
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-slate-500 shrink-0">Jadwal</span>
                        <span class="font-bold text-[#1B3800] text-right">
                            {{ $scheduleText }}
                        </span>
                    </div>
                    @if ($seatCodes !== '')
                        <div class="flex justify-between items-start gap-3">
                            <span class="text-slate-500 shrink-0">Kursi Terkunci</span>
                            <span class="font-bold text-[#1B3800] text-right">{{ $seatCodes }}</span>
                        </div>
                    @endif
                @endif
                @if ($paymentText)
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-slate-500 shrink-0">Metode Bayar</span>
                        <span class="font-bold text-[#1B3800] uppercase text-right">
                            {{ $paymentText }}
                        </span>
                    </div>
                @endif
            </div>

            @if ($transaksi->detailMenu->isNotEmpty())
                <div class="pt-3 border-t border-slate-200 space-y-1.5 text-xs">
                    <p class="font-bold text-[#1B3800]">Rincian F&amp;B:</p>
                    @foreach ($transaksi->detailMenu as $item)
                        <div class="flex justify-between">
                            <span>{{ $item->jumlah }}× {{ $item->nama_item_saat_pesan }}</span>
                            <span class="font-semibold text-[#1B3800]">
                                {{ (int) $item->subtotal === 0 ? 'Gratis Rp 0' : 'Rp ' . number_format((int) $item->subtotal, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="pt-3 border-t border-slate-200 space-y-1.5 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal Ruangan</span>
                    <span class="font-semibold">Rp {{ number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal F&amp;B</span>
                    <span class="font-semibold">Rp {{ number_format((int) $transaksi->subtotal_menu, 0, ',', '.') }}</span>
                </div>
                @if ($transaksi->nilai_diskon_poin > 0)
                    <div class="flex justify-between text-[#5b8e09]">
                        <span>Diskon Poin ({{ $transaksi->poin_digunakan }} poin)</span>
                        <span class="font-semibold">- Rp {{ number_format((int) $transaksi->nilai_diskon_poin, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ($transaksi->pajak > 0)
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pajak</span>
                        <span class="font-semibold">Rp {{ number_format((int) $transaksi->pajak, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="pt-2 border-t border-slate-200 flex justify-between text-base font-extrabold text-[#1B3800]">
                    <span>Total Dibayar</span>
                    <span>Rp {{ number_format((int) $transaksi->total_bayar, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="pt-3 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5 sm:gap-3 print:hidden">
                <button
                    onclick="window.print()"
                    type="button"
                    class="min-h-[44px] px-6 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-bold text-xs cursor-pointer transition-colors"
                >
                    Cetak Struk
                </button>
                <button
                    id="btn-download-receipt-image"
                    type="button"
                    class="min-h-[44px] px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs cursor-pointer transition-colors"
                >
                    Simpan Gambar Struk (PNG)
                </button>
                <a
                    href="{{ route('customer.orders') }}"
                    class="min-h-[44px] px-5 py-2.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] text-[#1B3800] font-bold text-xs inline-flex items-center justify-center"
                >
                    Kembali
                </a>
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

    <script>
        (() => {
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
                const outerW = 580;
                const pad = 28;
                const cardW = outerW - pad * 2;
                const innerPad = 28;

                const detailRows = [
                    ['Kode Transaksi', data.kode_transaksi, true],
                    ['Nama Pemesan', data.nama_pemesan, false],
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
                const costRows = [
                    ['Subtotal Ruangan', data.subtotal_ruangan, '#333333'],
                    ['Subtotal F&B', data.subtotal_menu, '#333333'],
                ];
                if (data.diskon_poin_label && data.diskon_poin) {
                    costRows.push([data.diskon_poin_label, data.diskon_poin, '#5b8e09']);
                }
                if (data.pajak) {
                    costRows.push(['Pajak', data.pajak, '#333333']);
                }

                // Hitung tinggi kartu secara dinamis
                let cardH = 0;
                const headerH = 96;
                const codeBoxH = data.nomor_invoice ? 92 : 74;
                cardH += headerH + 24 + codeBoxH + 24;
                cardH += detailRows.length * 28 + 14;
                if (fnbItems.length > 0) {
                    cardH += 18 + 24 + fnbItems.length * 24 + 14;
                }
                cardH += 18 + costRows.length * 24 + 18 + 38 + 46;

                const outerH = cardH + pad * 2;

                const canvas = document.createElement('canvas');
                canvas.width = outerW * scale;
                canvas.height = outerH * scale;
                const ctx = canvas.getContext('2d');
                ctx.scale(scale, scale);

                // Background luar
                ctx.fillStyle = '#F7F9F5';
                ctx.fillRect(0, 0, outerW, outerH);

                // Kartu putih utama
                ctx.save();
                ctx.shadowColor = 'rgba(27, 56, 0, 0.10)';
                ctx.shadowBlur = 20;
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
                ctx.font = '700 11px "Plus Jakarta Sans", Inter, sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText('PANGRANGO SPACE • COFFEE & WORK', pad + innerPad, pad + 36);

                ctx.fillStyle = '#FFFFFF';
                ctx.font = '800 22px "Plus Jakarta Sans", Inter, sans-serif';
                ctx.fillText('Struk Booking', pad + innerPad, pad + 68);

                // Status badge
                ctx.font = '800 11px "Plus Jakarta Sans", Inter, sans-serif';
                const badgeText = data.status || 'TERKONFIRMASI';
                const badgeW = Math.max(96, ctx.measureText(badgeText).width + 26);
                const badgeH = 26;
                const badgeX = pad + cardW - innerPad - badgeW;
                const badgeY = pad + 35;
                roundRectPath(ctx, badgeX, badgeY, badgeW, badgeH, 13);
                ctx.fillStyle = '#94DD22';
                ctx.fill();
                ctx.fillStyle = '#1B3800';
                ctx.textAlign = 'center';
                ctx.fillText(badgeText, badgeX + badgeW / 2, badgeY + 17);

                // Kotak Kode Booking
                let y = pad + headerH + 24;
                roundRectPath(ctx, pad + innerPad, y, cardW - innerPad * 2, codeBoxH, 16);
                ctx.fillStyle = '#F4F6EE';
                ctx.fill();
                ctx.strokeStyle = '#C3E69A';
                ctx.lineWidth = 1;
                ctx.stroke();

                const centerX = pad + cardW / 2;
                ctx.textAlign = 'center';
                ctx.fillStyle = '#5b8e09';
                ctx.font = '700 11px Inter, sans-serif';
                ctx.fillText('KODE BOOKING', centerX, y + 24);

                ctx.fillStyle = '#1B3800';
                ctx.font = '800 20px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
                ctx.fillText(data.kode_transaksi, centerX, y + 52);

                if (data.nomor_invoice) {
                    ctx.fillStyle = '#64748B';
                    ctx.font = '500 12px Inter, sans-serif';
                    ctx.fillText('Invoice: ' + data.nomor_invoice, centerX, y + 74);
                }

                // Detail Transaksi
                y += codeBoxH + 28;
                const leftX = pad + innerPad;
                const rightX = pad + cardW - innerPad;

                for (const [label, val, isMono] of detailRows) {
                    ctx.textAlign = 'left';
                    ctx.fillStyle = '#64748B';
                    ctx.font = '500 13px Inter, sans-serif';
                    ctx.fillText(label, leftX, y);

                    ctx.textAlign = 'right';
                    ctx.fillStyle = '#1B3800';
                    ctx.font = isMono
                        ? '700 13px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace'
                        : '700 13px Inter, sans-serif';
                    ctx.fillText(String(val ?? '-'), rightX, y);
                    y += 28;
                }

                const drawDivider = (posY) => {
                    ctx.beginPath();
                    ctx.moveTo(leftX, posY);
                    ctx.lineTo(rightX, posY);
                    ctx.strokeStyle = '#E2E8F0';
                    ctx.lineWidth = 1;
                    ctx.stroke();
                };

                // Rincian F&B
                if (fnbItems.length > 0) {
                    y += 4;
                    drawDivider(y);
                    y += 24;
                    ctx.textAlign = 'left';
                    ctx.fillStyle = '#1B3800';
                    ctx.font = '700 13px Inter, sans-serif';
                    ctx.fillText('Rincian F&B:', leftX, y);
                    y += 24;

                    for (const item of fnbItems) {
                        ctx.textAlign = 'left';
                        ctx.fillStyle = '#334155';
                        ctx.font = '500 12.5px Inter, sans-serif';
                        ctx.fillText(item.label, leftX, y);

                        ctx.textAlign = 'right';
                        ctx.fillStyle = '#1B3800';
                        ctx.font = '600 12.5px Inter, sans-serif';
                        ctx.fillText(item.value, rightX, y);
                        y += 24;
                    }
                    y += 4;
                }

                // Rincian Biaya
                y += 4;
                drawDivider(y);
                y += 24;

                for (const [label, val, color] of costRows) {
                    ctx.textAlign = 'left';
                    ctx.fillStyle = color === '#5b8e09' ? '#5b8e09' : '#64748B';
                    ctx.font = '500 12.5px Inter, sans-serif';
                    ctx.fillText(label, leftX, y);

                    ctx.textAlign = 'right';
                    ctx.fillStyle = color;
                    ctx.font = '600 12.5px Inter, sans-serif';
                    ctx.fillText(val, rightX, y);
                    y += 24;
                }

                // Total Dibayar
                y += 4;
                drawDivider(y);
                y += 28;
                ctx.textAlign = 'left';
                ctx.fillStyle = '#1B3800';
                ctx.font = '800 16px "Plus Jakarta Sans", Inter, sans-serif';
                ctx.fillText('Total Dibayar', leftX, y);

                ctx.textAlign = 'right';
                ctx.fillText(data.total_bayar, rightX, y);

                // Footer
                y += 30;
                ctx.textAlign = 'center';
                ctx.fillStyle = '#94A3B8';
                ctx.font = '500 11px Inter, sans-serif';
                ctx.fillText('Terima kasih telah berkunjung ke Pangrango Space · Bogor', centerX, y);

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

                    // 1. Di HP (Android/iOS), prioritaskan native Share Sheet (bisa langsung "Simpan ke Galeri" atau kirim WA)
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
                                // User membatalkan share sheet -> tidak perlu paksa download
                                if (err && err.name === 'AbortError') return;
                            }
                        }
                    }

                    // 2. Fallback standar: unduh langsung sebagai PNG
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = fileName;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    setTimeout(() => URL.revokeObjectURL(url), 1500);

                    // 3. Di HP / in-app browser (mis. WhatsApp/IG/iOS lama), tampilkan juga pratinjau <img> agar bisa tekan-tahan & simpan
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

    @if ($autoPrint)
        <script data-auto-print-receipt="1">
            (() => {
                try {
                    const cleanUrl = new URL(window.location.href);
                    if (cleanUrl.searchParams.has('autoprint')) {
                        cleanUrl.searchParams.delete('autoprint');
                        window.history.replaceState({}, '', cleanUrl.toString());
                    }
                } catch (_) {}

                const triggerAutoPrint = () => {
                    const fontsReady = document.fonts && document.fonts.ready
                        ? document.fonts.ready.catch(() => {})
                        : Promise.resolve();
                    fontsReady.then(() => {
                        setTimeout(() => window.print(), 250);
                    });
                };

                if (document.readyState === 'complete') {
                    triggerAutoPrint();
                } else {
                    window.addEventListener('load', triggerAutoPrint, { once: true });
                }
            })();
        </script>
    @endif
</body>
</html>
