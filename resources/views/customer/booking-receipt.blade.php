<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Struk &amp; E-Ticket {{ $transaksi->kode_transaksi }} — Pangrango Space</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
</head>
<body class="bg-[#F7F9F5] text-[#333333] antialiased py-8 px-4 print:bg-white print:p-0" style="font-family:'Inter',sans-serif;">
    @php
        $mulaiWib = $transaksi->waktu_mulai?->copy()->timezone('Asia/Jakarta');
        $selesaiWib = $transaksi->waktu_selesai?->copy()->timezone('Asia/Jakarta');
        $seatCodes = $transaksi->detailKursi->map(fn ($dk) => $dk->kursi?->kode_kursi)->filter()->implode(', ');
        $showQr = $transaksi->sumber_transaksi === 'online'
            && in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true);
    @endphp

    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden print:shadow-none print:border-0">
        <div class="bg-[#1B3800] px-6 py-5 text-white flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-[#94DD22]">Pangrango Space &bull; Coffee &amp; Work</p>
                <h1 class="mt-1 text-xl font-extrabold" style="font-family:'Plus Jakarta Sans',sans-serif;">
                    Struk &amp; E-Ticket Booking
                </h1>
            </div>
            <span class="px-3 py-1 rounded-full bg-[#94DD22] text-[#1B3800] text-xs font-extrabold uppercase">
                {{ str_replace('_', ' ', $transaksi->status_transaksi) }}
            </span>
        </div>

        <div class="p-6 space-y-5">
            @if ($showQr)
                <div class="rounded-2xl border-2 border-dashed border-[#94DD22] bg-[#F4F6EE] p-5 text-center">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5b8e09] mb-3">
                        Scan QR Check-in di Kasir
                    </p>
                    <div id="eticket-qr" class="inline-block bg-white p-3 rounded-xl shadow-xs"></div>
                    <p class="mt-3 font-mono text-base font-extrabold text-[#1B3800] tracking-wider">
                        {{ $transaksi->kode_transaksi }}
                    </p>
                    @if ($transaksi->nomor_invoice)
                        <p class="text-xs text-slate-500 mt-0.5">Invoice: {{ $transaksi->nomor_invoice }}</p>
                    @endif
                </div>
            @endif

            <div class="space-y-2 text-xs sm:text-sm">
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Kode Transaksi</span>
                    <span class="font-mono font-bold text-[#1B3800]">{{ $transaksi->kode_transaksi }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Nama Pemesan</span>
                    <span class="font-bold text-[#1B3800]">{{ $transaksi->nama_tamu ?? $transaksi->pelanggan?->nama }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Ruangan</span>
                    <span class="font-bold text-[#1B3800]">{{ $transaksi->ruangan?->nama_ruangan }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Jadwal</span>
                    <span class="font-bold text-[#1B3800]">
                        {{ $mulaiWib?->format('d M Y, H:i') }} – {{ $selesaiWib?->format('H:i') }} WIB
                    </span>
                </div>
                @if ($seatCodes !== '')
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Kursi Terkunci</span>
                        <span class="font-bold text-[#1B3800]">{{ $seatCodes }}</span>
                    </div>
                @endif
                @if ($pembayaran)
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Metode Bayar</span>
                        <span class="font-bold text-[#1B3800] uppercase">
                            {{ $pembayaran->metode_pembayaran ?? $pembayaran->penyedia_pembayaran }}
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
                                {{ (int) $item->subtotal === 0 ? 'Gratis Rp0' : 'Rp' . number_format((int) $item->subtotal, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="pt-3 border-t border-slate-200 space-y-1.5 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal Ruangan</span>
                    <span class="font-semibold">Rp{{ number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal F&amp;B</span>
                    <span class="font-semibold">Rp{{ number_format((int) $transaksi->subtotal_menu, 0, ',', '.') }}</span>
                </div>
                @if ($transaksi->nilai_diskon_poin > 0)
                    <div class="flex justify-between text-[#5b8e09]">
                        <span>Diskon Poin ({{ $transaksi->poin_digunakan }} poin)</span>
                        <span class="font-semibold">- Rp{{ number_format((int) $transaksi->nilai_diskon_poin, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ($transaksi->pajak > 0)
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pajak</span>
                        <span class="font-semibold">Rp{{ number_format((int) $transaksi->pajak, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="pt-2 border-t border-slate-200 flex justify-between text-base font-extrabold text-[#1B3800]">
                    <span>Total Dibayar</span>
                    <span>Rp{{ number_format((int) $transaksi->total_bayar, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="pt-3 flex items-center justify-center gap-3 print:hidden">
                <button
                    type="button"
                    onclick="window.print()"
                    class="px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs cursor-pointer"
                >
                    Cetak Struk / Simpan PDF
                </button>
                <a
                    href="{{ route('customer.orders') }}"
                    class="px-5 py-2.5 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-[#1B3800] font-bold text-xs"
                >
                    Kembali
                </a>
            </div>
        </div>
    </div>

    @if ($showQr)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const container = document.getElementById('eticket-qr');
                if (container && typeof QRCode !== 'undefined') {
                    new QRCode(container, {
                        text: @json($transaksi->kode_transaksi),
                        width: 156,
                        height: 156,
                        colorDark: '#1B3800',
                        colorLight: '#ffffff',
                    });
                }
            });
        </script>
    @endif
</body>
</html>
