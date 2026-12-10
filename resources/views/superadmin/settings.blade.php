@extends('layouts.superadmin')

@php
    $settings = $settings ?? [
        'ppn_room'           => 11,
        'ppn_menu'           => 10,
        'point_value_rupiah' => 100,
        'point_earn_percent' => 5,
        'min_transaction'    => 10000,
    ];
@endphp

@section('title', 'Pengaturan Poin dan Pajak — Pangrango Space')

@section('content')
    <div x-data="superAdminSettings()" class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Pengaturan Poin dan Pajak</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Atur PPN ruangan, PPN menu, rasio reward poin, dan persentase pendapatan poin</p>
            </div>

            <button
                @click="saveSettings()"
                type="button"
                class="self-start sm:self-auto px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs cursor-pointer shrink-0"
            >
                Simpan Pengaturan
            </button>
        </div>

        {{-- Form Pengaturan --}}
        <form @submit.prevent="saveSettings()" class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- PPN Ruangan (%) --}}
                <div>
                    <label for="ppn_room" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        PPN Ruangan (%)
                    </label>
                    <input
                        id="ppn_room"
                        x-model.number="form.ppn_room"
                        type="number"
                        min="0"
                        max="100"
                        step="0.5"
                        class="w-full px-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                    <p class="mt-2 font-body text-xs text-slate-500">Persentase pajak untuk transaksi booking ruangan</p>
                </div>

                {{-- PPN Menu (%) --}}
                <div>
                    <label for="ppn_menu" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        PPN Menu (%)
                    </label>
                    <input
                        id="ppn_menu"
                        x-model.number="form.ppn_menu"
                        type="number"
                        min="0"
                        max="100"
                        step="0.5"
                        class="w-full px-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                    <p class="mt-2 font-body text-xs text-slate-500">Persentase PB1 / pajak untuk pesanan makanan &amp; minuman</p>
                </div>

                {{-- Rasio Reward Poin (Rp per 1 Poin) --}}
                <div>
                    <label for="point_value_rupiah" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Rasio Reward Poin (Rp per 1 Poin)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-4 flex items-center font-sans text-xs font-bold text-[#1B3800]">Rp</span>
                        <input
                            id="point_value_rupiah"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            data-rupiah-input
                            :value="formatDot(form.point_value_rupiah)"
                            @input="form.point_value_rupiah = parseDot($event.target.value)"
                            class="w-full pl-11 pr-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                    </div>
                    <p class="mt-2 font-body text-xs text-slate-500">Nilai tukar 1 poin saat digunakan sebagai potongan pembayaran</p>
                </div>

                {{-- Persenan Pendapatan Poin (%) --}}
                <div>
                    <label for="point_earn_percent" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Persenan Pendapatan Poin (%)
                    </label>
                    <input
                        id="point_earn_percent"
                        x-model.number="form.point_earn_percent"
                        type="number"
                        min="0"
                        max="100"
                        step="0.5"
                        class="w-full px-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                    <p class="mt-2 font-body text-xs text-slate-500">Persentase cashback poin dari total transaksi yang dibayar</p>
                </div>

                {{-- Minimal Nominal Transaksi --}}
                <div>
                    <label for="min_transaction" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Minimal Nominal Transaksi
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-4 flex items-center font-sans text-xs font-bold text-[#1B3800]">Rp</span>
                        <input
                            id="min_transaction"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            data-rupiah-input
                            :value="formatDot(form.min_transaction)"
                            @input="form.min_transaction = parseDot($event.target.value)"
                            class="w-full pl-11 pr-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                    </div>
                    <p class="mt-2 font-body text-xs text-slate-500">Minimal nominal transaksi untuk mendapatkan poin</p>
                </div>

            </div>
        </form>

        {{-- Toast Notifikasi --}}
        <div
            x-cloak
            x-show="toast !== ''"
            x-transition
            class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2"
        >
            <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
            <span x-text="toast"></span>
        </div>
    </div>

    <script>
        function superAdminSettings() {
            return {
                form: @js($settings),
                toast: '',
                formatDot(val) {
                    const num = Number(val);
                    return Number.isFinite(num) && num > 0 ? new Intl.NumberFormat('id-ID').format(num) : '';
                },
                parseDot(val) {
                    const digits = String(val ?? '').replace(/\D+/g, '');
                    return digits ? parseInt(digits, 10) : 0;
                },
                saveSettings() {
                    this.toast = 'Pengaturan poin dan pajak berhasil disimpan';
                    setTimeout(() => { this.toast = ''; }, 3000);
                },
            };
        }
    </script>
@endsection
