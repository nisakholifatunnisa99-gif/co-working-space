<div id="price-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div id="price-modal-box" class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl transform scale-95 opacity-0 transition-all duration-200">
        <div class="relative h-52">
            <img id="modal-image" src="" alt="" class="w-full h-full object-cover">
            <button
                type="button"
                data-close-modal
                class="absolute top-3 right-3 w-9 h-9 rounded-full bg-white/90 text-slate-800 flex items-center justify-center hover:bg-white shadow cursor-pointer"
                aria-label="Tutup Modal"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-6">
            <span id="modal-category" class="text-xs font-bold uppercase tracking-wider text-[#5b8e09]"></span>
            <h3 id="modal-title" class="mt-1 text-2xl font-extrabold text-[#1A3C0E]"></h3>
            <p id="modal-desc" class="mt-2 text-sm text-slate-600 leading-relaxed"></p>

            <div class="mt-5 p-4 rounded-2xl bg-lime-50 border border-[#C3E69A] flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-700">Harga</span>
                <span id="modal-price" class="text-xl font-extrabold text-[#1A3C0E]"></span>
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