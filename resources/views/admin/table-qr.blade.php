@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@section('title', 'QR Code Meja — Dashboard Admin Pangrango Space')

@push('styles')
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        body {
            background: #ffffff !important;
        }

        .qr-print-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 12px !important;
        }

        .qr-print-card {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
            border: 1.5px solid #1B3800 !important;
            box-shadow: none !important;
            padding: 12px !important;
        }
    }

    .qr-svg-holder svg {
        width: 100%;
        height: 100%;
        display: block;
    }
</style>
@endpush

@section('content')
    <div
        x-data="{
            filter: 'all',
            search: '',
            copiedCode: '',
            matches(type, text) {
                const q = this.search.trim().toLowerCase();
                return (this.filter === 'all' || this.filter === type) && (!q || text.includes(q));
            },
            async copyUrl(code, url) {
                try {
                    await navigator.clipboard.writeText(url);
                    this.copiedCode = code;
                    setTimeout(() => {
                        if (this.copiedCode === code) this.copiedCode = '';
                    }, 2200);
                } catch (e) {
                    window.prompt('Salin tautan scan QR meja ini:', url);
                }
            },
            printSheet() {
                window.print();
            }
        }"
        class="space-y-6"
    >
        {{-- ================= HEADER & AKSI CETAK ================= --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 print:hidden">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#E2F4C7] text-[#1B3800] text-[11px] font-bold uppercase tracking-wide">
                    <iconify-icon icon="lucide:qr-code" width="14" height="14"></iconify-icon>
                    <span>Sistem Scan Meja &amp; Kursi</span>
                </div>
                <h1 class="mt-2 font-sans text-2xl sm:text-[28px] font-extrabold text-[#1B3800] tracking-tight">
                    QR Code Meja &amp; Kursi Pemesanan
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                    Cetak dan tempelkan QR Code di setiap meja Cafe maupun kursi Shared Workspace. Saat pelanggan memindai QR, nomor meja akan otomatis terkunci pada pesanan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ $scannerUrl }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full border border-[#1B3800]/25 bg-white hover:border-[#94DD22] hover:bg-[#F7FAF1] text-[#1B3800] font-sans text-xs font-bold transition-all"
                >
                    <iconify-icon icon="lucide:scan-line" width="15" height="15"></iconify-icon>
                    <span>Buka Scanner</span>
                </a>

                <button
                    type="button"
                    @click="printSheet()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#17361F] text-[#94DD22] font-sans text-xs font-extrabold shadow-xs transition-all active:scale-95 cursor-pointer"
                >
                    <iconify-icon icon="lucide:printer" width="15" height="15"></iconify-icon>
                    <span>Cetak Semua QR Meja</span>
                </button>
            </div>
        </div>

        {{-- ================= RINGKASAN METRIK ================= --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 print:hidden">
            <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] p-4 flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-[#1B3800] text-[#94DD22] flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:qr-code" width="20" height="20"></iconify-icon>
                </span>
                <div>
                    <p class="font-body text-xs text-slate-600">Total QR Siap Cetak</p>
                    <p class="font-sans text-2xl font-extrabold text-[#1B3800]">{{ $totalTables }}</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-[#E2F4C7] text-[#1B3800] flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:coffee" width="20" height="20"></iconify-icon>
                </span>
                <div>
                    <p class="font-body text-xs text-slate-600">Meja Area Cafe</p>
                    <p class="font-sans text-2xl font-extrabold text-[#1B3800]">{{ count($cafeTables) }}</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-[#E2F4C7] text-[#1B3800] flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:armchair" width="20" height="20"></iconify-icon>
                </span>
                <div>
                    <p class="font-body text-xs text-slate-600">Kursi Shared Workspace</p>
                    <p class="font-sans text-2xl font-extrabold text-[#1B3800]">{{ count($coworkSeats) }}</p>
                </div>
            </div>
        </div>

        {{-- ================= FILTER & PENCARIAN ================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 print:hidden">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="filter = 'all'"
                    :class="filter === 'all' ? 'bg-[#1B3800] text-white font-bold' : 'bg-[#F4F6EE] text-[#1B3800] hover:bg-[#E2F4C7] font-semibold'"
                    class="px-4 py-2 rounded-full text-xs transition-all cursor-pointer"
                >
                    Semua ({{ $totalTables }})
                </button>
                <button
                    type="button"
                    @click="filter = 'cafe'"
                    :class="filter === 'cafe' ? 'bg-[#1B3800] text-white font-bold' : 'bg-[#F4F6EE] text-[#1B3800] hover:bg-[#E2F4C7] font-semibold'"
                    class="px-4 py-2 rounded-full text-xs transition-all cursor-pointer"
                >
                    Area Cafe ({{ count($cafeTables) }})
                </button>
                <button
                    type="button"
                    @click="filter = 'cowork'"
                    :class="filter === 'cowork' ? 'bg-[#1B3800] text-white font-bold' : 'bg-[#F4F6EE] text-[#1B3800] hover:bg-[#E2F4C7] font-semibold'"
                    class="px-4 py-2 rounded-full text-xs transition-all cursor-pointer"
                >
                    Kursi Coworking ({{ count($coworkSeats) }})
                </button>
            </div>

            <div class="relative w-full sm:w-64">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="15" height="15"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    type="text"
                    placeholder="Cari kode meja / kursi..."
                    class="w-full pl-9 pr-4 py-2 rounded-full border border-slate-300 bg-white font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]"
                >
            </div>
        </div>

        {{-- ================= HEADER KHUSUS SAAT PRINT ================= --}}
        <div class="hidden print:block text-center pb-3 border-b border-[#1B3800]">
            <h2 class="font-sans text-xl font-extrabold text-[#1B3800]">PANGRANGO SPACE — LEMBAR QR CODE MEJA &amp; KURSI</h2>
            <p class="font-body text-xs text-slate-600 mt-0.5">Pindai QR Code untuk memesan menu langsung ke meja / kursi Anda</p>
        </div>

        {{-- ================= GRID KARTU QR MEJA CAFE ================= --}}
        @php
            $allItems = array_merge($cafeTables, $coworkSeats);
        @endphp

        <div class="qr-print-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            @foreach ($allItems as $item)
                @php
                    $searchText = \Illuminate\Support\Str::lower($item['code'].' '.$item['label'].' '.$item['area'].' '.$item['zone']);
                @endphp
                <article
                    x-show="matches(@js($item['service_type']), @js($searchText))"
                    class="qr-print-card rounded-2xl border border-slate-200 hover:border-[#94DD22] bg-white p-5 shadow-2xs transition-all flex flex-col items-center text-center"
                >
                    {{-- Header Brand Kartu --}}
                    <div class="w-full flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <span class="font-sans text-[11px] font-extrabold tracking-tight text-[#1B3800]">
                            Pangrango Space
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $item['service_type'] === 'cafe' ? 'bg-[#E2F4C7] text-[#1B3800]' : 'bg-[#1B3800] text-[#94DD22]' }}">
                            {{ $item['service_type'] === 'cafe' ? $item['zone'] : 'Shared Seat' }}
                        </span>
                    </div>

                    {{-- QR Code SVG Holder --}}
                    <div class="mt-4 p-3 rounded-2xl border border-[#C3E69A] bg-white">
                        <div
                            class="qr-svg-holder w-40 h-40 mx-auto flex items-center justify-center bg-white"
                            data-qr-url="{{ $item['scan_url'] }}"
                            aria-label="QR Code {{ $item['code'] }}"
                        >
                            <span class="font-mono text-[10px] text-slate-400">Memuat QR...</span>
                        </div>
                    </div>

                    {{-- Info Meja --}}
                    <div class="mt-4 w-full">
                        <p class="font-sans text-lg font-extrabold text-[#1B3800] leading-tight">
                            {{ $item['label'] }}
                        </p>
                        <p class="mt-0.5 font-mono text-xs font-bold text-[#5b8e09]">
                            {{ $item['code'] }}
                        </p>
                        <p class="mt-1 font-body text-[11px] text-slate-500">
                            {{ $item['area'] }}
                            @if ($item['service_type'] === 'cowork' && filled($item['zone']))
                                &middot; {{ $item['zone'] }}
                            @endif
                        </p>
                        <p class="mt-1.5 font-body text-[10px] text-slate-400 break-all leading-snug">
                            Scan untuk pesan menu di meja ini
                        </p>
                    </div>

                    {{-- Tombol Aksi Admin (Disembunyikan saat Print) --}}
                    <div class="mt-4 pt-3 border-t border-slate-100 w-full flex items-center gap-2 print:hidden">
                        <a
                            href="{{ $item['scan_url'] }}"
                            target="_blank"
                            rel="noopener"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-[11px] font-extrabold transition-all"
                        >
                            <iconify-icon icon="lucide:external-link" width="13" height="13"></iconify-icon>
                            <span>Uji Scan</span>
                        </a>

                        <button
                            type="button"
                            @click="copyUrl(@js($item['code']), @js($item['scan_url']))"
                            class="inline-flex items-center justify-center gap-1 px-3 py-2 rounded-xl border border-slate-200 hover:border-[#1B3800] bg-white text-[#1B3800] font-sans text-[11px] font-bold transition-all cursor-pointer"
                        >
                            <iconify-icon icon="lucide:copy" width="13" height="13"></iconify-icon>
                            <span x-text="copiedCode === @js($item['code']) ? 'Disalin' : 'Salin'"></span>
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js" onload="window.renderPangrangoTableQrs && window.renderPangrangoTableQrs()"></script>
    <script>
        window.renderPangrangoTableQrs = function () {
            if (typeof window.qrcode !== 'function') {
                return;
            }

            document.querySelectorAll('.qr-svg-holder[data-qr-url]').forEach((holder) => {
                if (holder.dataset.qrRendered === '1') {
                    return;
                }

                const url = holder.dataset.qrUrl || '';
                if (!url) {
                    return;
                }

                try {
                    const qr = window.qrcode(0, 'M');
                    qr.addData(url);
                    qr.make();
                    holder.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
                    holder.dataset.qrRendered = '1';
                } catch (err) {
                    holder.textContent = url;
                }
            });
        };

        document.addEventListener('DOMContentLoaded', window.renderPangrangoTableQrs);
        document.addEventListener('livewire:navigated', window.renderPangrangoTableQrs);
        window.renderPangrangoTableQrs();
    </script>
@endpush
