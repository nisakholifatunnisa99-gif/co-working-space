<div
    id="price-modal"
    x-data="{
        open: false,
        item: { image: '', name: '', category: '', desc: '', price: '' },
        openFromBtn(btn) {
            const d = btn.dataset;
            const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(Number(d.price) || 0);
            this.item = {
                image: d.image || '',
                name: d.name || '',
                category: d.categoryLabel || d.category || 'Pangrango Space',
                desc: d.desc || '',
                price: rupiah + (d.unit ? ` / ${d.unit}` : '')
            };
            this.open = true;
        },
        handleWindowClick(e) {
            const btn = e.target.closest('.btn-lihat-harga');
            if (btn) this.openFromBtn(btn);
        }
    }"
    @click.window="handleWindowClick($event)"
    @keydown.escape.window="open = false"
    x-cloak
    x-show="open"
    x-transition.opacity
    @click.self="open = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="scale-95 opacity-0"
        x-transition:enter-end="scale-100 opacity-100"
        class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl"
    >
        <div class="relative h-52">
            <img :src="item.image" :alt="item.name" class="w-full h-full object-cover">
            <button
                type="button"
                @click="open = false"
                class="absolute top-3 right-3 w-9 h-9 rounded-full bg-white/90 text-slate-800 flex items-center justify-center hover:bg-white shadow cursor-pointer"
                aria-label="Tutup Modal"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-6">
            <span x-text="item.category" class="text-xs font-bold uppercase tracking-wider text-[#5b8e09]"></span>
            <h3 x-text="item.name" class="mt-1 text-2xl font-extrabold text-[#1A3C0E]"></h3>
            <p x-text="item.desc" class="mt-2 text-sm text-slate-600 leading-relaxed"></p>

            <div class="mt-5 p-4 rounded-2xl bg-lime-50 border border-[#C3E69A] flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-700">Harga</span>
                <span x-text="item.price" class="text-xl font-extrabold text-[#1A3C0E]"></span>
            </div>

            <a
                href="{{ url('/booking') }}"
                class="mt-5 w-full inline-flex items-center justify-center gap-2 py-3 rounded-full bg-[#94E214] hover:bg-[#83CA10] text-[#1A3C0E] font-bold text-sm transition-colors"
            >
                Pesan / Booking Sekarang
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>
</div>