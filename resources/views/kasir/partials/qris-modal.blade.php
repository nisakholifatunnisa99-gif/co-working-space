<template x-teleport="body">
    <div
        x-cloak
        x-show="qrisModal.open"
        x-transition.opacity.duration.200ms
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-xs"
    >
        <div
            @click.stop
            class="w-full max-w-lg rounded-3xl bg-white border border-slate-200 shadow-2xl overflow-hidden"
        >
            {{-- Header Modal --}}
            <div class="px-6 py-4 bg-[#1B3800] text-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-[#94DD22] text-[#1B3800] flex items-center justify-center shrink-0">
                        <iconify-icon icon="lucide:qr-code" width="22" height="22" class="block"></iconify-icon>
                    </span>
                    <div>
                        <p class="font-sans text-[11px] font-bold uppercase tracking-wider text-[#D7F59E]">QRIS Dinamis Midtrans</p>
                        <h3 class="font-sans text-base font-extrabold" x-text="qrisModal.kode_transaksi || 'Menunggu Scan'"></h3>
                    </div>
                </div>
                <span
                    class="px-3 py-1 rounded-full bg-white/10 text-[#D7F59E] font-sans text-xs font-extrabold tabular-nums"
                    x-text="qrisModal.countdownText"
                ></span>
            </div>

            <div class="p-6 space-y-5">
                {{-- Nominal Tagihan --}}
                <div class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A]/70 p-4 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-body text-xs text-slate-600">Total Tagihan QRIS</p>
                        <p class="font-sans text-2xl font-extrabold text-[#1B3800] mt-0.5" x-text="formatRupiah(qrisModal.total_bayar)"></p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-extrabold">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            <span x-text="qrisModal.paid ? 'Pembayaran Lunas!' : 'Live di QR Display'"></span>
                        </span>
                    </div>
                </div>

                {{-- QR Code Area --}}
                <div class="flex flex-col items-center justify-center gap-3">
                    <div class="w-60 h-60 rounded-3xl border-2 border-[#1B3800]/15 bg-white p-3.5 shadow-sm flex items-center justify-center overflow-hidden">
                        <template x-if="qrisModal.qrHtml">
                            <div class="w-full h-full" x-html="qrisModal.qrHtml"></div>
                        </template>
                        <template x-if="!qrisModal.qrHtml && qrisModal.qr_image_url">
                            <img :src="qrisModal.qr_image_url" alt="QRIS Dinamis" class="w-full h-full object-contain">
                        </template>
                        <template x-if="!qrisModal.qrHtml && !qrisModal.qr_image_url">
                            <div class="text-center text-xs text-slate-400">Menyiapkan kode QRIS...</div>
                        </template>
                    </div>

                    <p class="font-body text-xs text-slate-500 text-center max-w-sm">
                        Pelanggan dapat memindai QRIS dari layar ini atau langsung melalui <strong class="text-[#1B3800]">Device QR Display</strong> di meja kasir.
                    </p>
                </div>

                <div x-show="qrisModal.statusText !== ''" class="rounded-xl bg-[#F7FAF1] border border-[#C3E69A] px-3.5 py-2.5 text-center font-sans text-xs font-bold text-[#1B3800]" x-text="qrisModal.statusText"></div>
                <div x-show="qrisModal.error !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-center font-sans text-xs font-semibold text-red-700" x-text="qrisModal.error"></div>

                {{-- Aksi Kasir --}}
                <div class="space-y-2.5 pt-1">
                    <div class="grid grid-cols-2 gap-2.5">
                        <a
                            href="{{ route('kasir.qr-display') }}"
                            target="_blank"
                            rel="noopener"
                            class="py-2.5 px-3 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-colors"
                        >
                            <iconify-icon icon="lucide:monitor" width="15" height="15"></iconify-icon>
                            <span>Buka QR Display</span>
                        </a>

                        <button
                            @click="checkQrisStatusNow()"
                            :disabled="qrisModal.busy || qrisModal.paid"
                            type="button"
                            class="py-2.5 px-3 rounded-full border border-[#C3E69A] bg-[#F7FAF1] hover:bg-[#D7F59E] disabled:opacity-50 text-[#1B3800] font-sans text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:refresh-cw" width="15" height="15"></iconify-icon>
                            <span>Cek Status Midtrans</span>
                        </button>
                    </div>

                    <template x-if="qrisModal.simulate_url && !qrisModal.paid">
                        <button
                            @click="simulateQrisPayment()"
                            :disabled="qrisModal.busy"
                            type="button"
                            class="w-full py-2.5 px-4 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-50 text-[#1B3800] font-sans text-xs font-extrabold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:check-circle-2" width="16" height="16"></iconify-icon>
                            <span x-text="qrisModal.busy ? 'Memverifikasi Pembayaran...' : 'Simulasikan Pembayaran Lunas (Sandbox)'"></span>
                        </button>
                    </template>

                    <button
                        @click="cancelQrisPayment()"
                        :disabled="qrisModal.busy || qrisModal.paid"
                        type="button"
                        class="w-full py-2.5 px-4 rounded-full border border-red-200 hover:bg-red-50 disabled:opacity-40 text-red-600 font-sans text-xs font-bold transition-colors cursor-pointer"
                    >
                        Batalkan Tagihan QRIS
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
