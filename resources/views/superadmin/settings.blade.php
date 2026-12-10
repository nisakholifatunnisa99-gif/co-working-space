@extends('layouts.superadmin')

@php
    $settings = $settings ?? [
        'ppn_room'               => 0,
        'ppn_menu'               => 0,
        'nilai_rupiah_per_poin'  => 100,
        'nominal_per_poin'       => 10000,
        'poin_diperoleh'         => 1,
        'minimal_tukar_poin'     => 10,
        'maksimal_persen_potong' => 30,
        'aturan_versi'           => 1,
    ];

    $settingsConfig = [
        'settings'  => $settings,
        'updateUrl' => route('superadmin.settings.update'),
    ];
@endphp

@section('title', 'Pengaturan Poin dan Pajak — Pangrango Space')

@section('content')
    <script type="application/json" id="superadmin-settings-config">@json($settingsConfig)</script>

    <div
        x-data="{
            form: {
                ppn_room: 0,
                ppn_menu: 0,
                nilai_rupiah_per_poin: 100,
                nominal_per_poin: 10000,
                poin_diperoleh: 1,
                minimal_tukar_poin: 10,
                maksimal_persen_potong: 30,
                aturan_versi: 1
            },
            updateUrl: '',
            submitting: false,
            errorMsg: '',
            toast: '',
            init() {
                const el = document.getElementById('superadmin-settings-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    if (cfg.settings) this.form = { ...this.form, ...cfg.settings };
                    this.updateUrl = cfg.updateUrl || '';
                }
            },
            formatDot(val) {
                const num = Number(val);
                return Number.isFinite(num) && num > 0 ? new Intl.NumberFormat('id-ID').format(num) : '';
            },
            parseDot(val) {
                const digits = String(val ?? '').replace(/\D+/g, '');
                return digits ? parseInt(digits, 10) : 0;
            },
            async saveSettings() {
                if (this.submitting || !this.updateUrl) return;
                this.submitting = true;
                this.errorMsg = '';
                try {
                    const res = await fetch(this.updateUrl, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            ppn_room: Number(this.form.ppn_room) || 0,
                            ppn_menu: Number(this.form.ppn_menu) || 0,
                            nilai_rupiah_per_poin: Number(this.form.nilai_rupiah_per_poin) || 0,
                            nominal_per_poin: Number(this.form.nominal_per_poin) || 0,
                            poin_diperoleh: Number(this.form.poin_diperoleh) || 0,
                            minimal_tukar_poin: Number(this.form.minimal_tukar_poin) || 0,
                            maksimal_persen_potong: Number(this.form.maksimal_persen_potong) || 0
                        })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.errorMsg = firstErr || data.message || 'Gagal menyimpan pengaturan poin dan pajak.';
                        return;
                    }
                    if (data.settings) {
                        this.form = { ...this.form, ...data.settings };
                    }
                    this.toast = data.message || 'Pengaturan poin dan pajak berhasil disimpan ke database.';
                    setTimeout(() => { this.toast = ''; }, 4000);
                } catch (e) {
                    this.errorMsg = 'Terjadi kesalahan jaringan saat menyimpan pengaturan.';
                } finally {
                    this.submitting = false;
                }
            }
        }"
        class="space-y-6"
    >

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Pengaturan Poin dan Pajak</h1>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-mono text-[11px] font-bold" x-text="`Aturan Poin v${form.aturan_versi}`"></span>
                </div>
                <p class="mt-0.5 font-body text-xs text-slate-500">Atur PPN ruangan, PPN menu, rasio reward poin, serta aturan perolehan &amp; penukaran poin di database</p>
            </div>

            <button
                @click="saveSettings()"
                :disabled="submitting"
                type="button"
                class="self-start sm:self-auto px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-60 text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs cursor-pointer shrink-0"
                x-text="submitting ? 'Menyimpan...' : 'Simpan Pengaturan'"
            >
                Simpan Pengaturan
            </button>
        </div>

        @if (session('success'))
            <div class="p-3.5 rounded-2xl bg-lime-50 border border-[#C3E69A] text-xs font-semibold text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        <div x-cloak x-show="errorMsg !== ''" class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="errorMsg"></div>

        {{-- Form Pengaturan --}}
        <form @submit.prevent="saveSettings()" action="{{ route('superadmin.settings.update') }}" method="POST" class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- PPN Ruangan (%) --}}
                <div>
                    <label for="ppn_room" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        PPN Ruangan (%)
                    </label>
                    <input
                        id="ppn_room"
                        name="ppn_room"
                        x-model.number="form.ppn_room"
                        type="number"
                        min="0"
                        max="100"
                        step="0.5"
                        required
                        class="w-full px-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                    <p class="mt-2 font-body text-xs text-slate-500">Persentase pajak untuk transaksi booking ruangan (disinkronkan ke <code>persen_pajak</code>)</p>
                </div>

                {{-- PPN Menu (%) --}}
                <div>
                    <label for="ppn_menu" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        PPN Menu (%)
                    </label>
                    <input
                        id="ppn_menu"
                        name="ppn_menu"
                        x-model.number="form.ppn_menu"
                        type="number"
                        min="0"
                        max="100"
                        step="0.5"
                        required
                        class="w-full px-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                    <p class="mt-2 font-body text-xs text-slate-500">Persentase PB1 / pajak untuk pesanan makanan &amp; minuman</p>
                </div>

                {{-- Rasio Reward Poin (Rp per 1 Poin) --}}
                <div>
                    <label for="nilai_rupiah_per_poin" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Rasio Reward Poin (Rp per 1 Poin)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-4 flex items-center font-sans text-xs font-bold text-[#1B3800]">Rp</span>
                        <input
                            id="nilai_rupiah_per_poin"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            data-rupiah-input
                            :value="formatDot(form.nilai_rupiah_per_poin)"
                            @input="form.nilai_rupiah_per_poin = parseDot($event.target.value)"
                            class="w-full pl-11 pr-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                        <input type="hidden" name="nilai_rupiah_per_poin" :value="form.nilai_rupiah_per_poin">
                    </div>
                    <p class="mt-2 font-body text-xs text-slate-500">Nilai tukar 1 poin saat digunakan sebagai potongan pembayaran</p>
                </div>

                {{-- Minimal Nominal Transaksi per Poin --}}
                <div>
                    <label for="nominal_per_poin" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Nominal Transaksi per Perolehan Poin
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-4 flex items-center font-sans text-xs font-bold text-[#1B3800]">Rp</span>
                        <input
                            id="nominal_per_poin"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            data-rupiah-input
                            :value="formatDot(form.nominal_per_poin)"
                            @input="form.nominal_per_poin = parseDot($event.target.value)"
                            class="w-full pl-11 pr-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                        <input type="hidden" name="nominal_per_poin" :value="form.nominal_per_poin">
                    </div>
                    <p class="mt-2 font-body text-xs text-slate-500">Setiap kelipatan nominal transaksi ini, pelanggan mendapatkan poin</p>
                </div>

                {{-- Poin Diperoleh per Kelipatan --}}
                <div>
                    <label for="poin_diperoleh" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Poin Diperoleh per Kelipatan
                    </label>
                    <input
                        id="poin_diperoleh"
                        name="poin_diperoleh"
                        x-model.number="form.poin_diperoleh"
                        type="number"
                        min="1"
                        step="1"
                        required
                        class="w-full px-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                    <p class="mt-2 font-body text-xs text-slate-500">Jumlah poin yang diperoleh untuk setiap kelipatan nominal transaksi</p>
                </div>

                {{-- Minimal Tukar Poin --}}
                <div>
                    <label for="minimal_tukar_poin" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Minimal Tukar Poin
                    </label>
                    <input
                        id="minimal_tukar_poin"
                        name="minimal_tukar_poin"
                        x-model.number="form.minimal_tukar_poin"
                        type="number"
                        min="0"
                        step="1"
                        required
                        class="w-full px-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                    <p class="mt-2 font-body text-xs text-slate-500">Batas minimal saldo poin agar pelanggan dapat menukarkan poin</p>
                </div>

                {{-- Maksimal Potongan Poin (%) --}}
                <div>
                    <label for="maksimal_persen_potong" class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Maksimal Potongan Poin (%)
                    </label>
                    <input
                        id="maksimal_persen_potong"
                        name="maksimal_persen_potong"
                        x-model.number="form.maksimal_persen_potong"
                        type="number"
                        min="0"
                        max="100"
                        step="1"
                        required
                        class="w-full px-4 py-3 rounded-2xl bg-[#F4F6EE] border border-slate-200/80 font-mono text-sm font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                    <p class="mt-2 font-body text-xs text-slate-500">Batas persentase maksimal diskon dari subtotal saat menukar poin</p>
                </div>

            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <p>
                    Simulasi saat ini: belanja <strong class="text-[#1B3800]" x-text="`Rp${formatDot(form.nominal_per_poin) || '0'}`"></strong>
                    mendapat <strong class="text-[#1B3800]" x-text="`${form.poin_diperoleh} Poin`"></strong>
                    (1 Poin = <strong class="text-[#1B3800]" x-text="`Rp${formatDot(form.nilai_rupiah_per_poin) || '0'}`"></strong>).
                </p>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="self-start sm:self-auto px-6 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-60 text-white font-sans text-xs font-extrabold transition-all cursor-pointer shrink-0"
                    x-text="submitting ? 'Menyimpan...' : 'Simpan Pengaturan'"
                >
                    Simpan Pengaturan
                </button>
            </div>
        </form>

        {{-- Toast Notifikasi --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="toast !== ''"
                x-transition
                class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2"
            >
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
                <span x-text="toast"></span>
            </div>
        </template>
    </div>
@endsection
