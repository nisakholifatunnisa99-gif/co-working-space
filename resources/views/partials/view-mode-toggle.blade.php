@props([
    'model' => 'viewMode',
    'label' => 'Tampilan',
])

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5 p-1 rounded-xl bg-[#F4F6EE] border border-slate-200/90 shrink-0']) }} role="group" aria-label="{{ $label }}">
    <button
        type="button"
        @click="{{ $model }} = 'table'"
        :aria-pressed="({{ $model }} === 'table').toString()"
        :class="{{ $model }} === 'table' ? 'bg-[#1B3800] text-[#94DD22] shadow-2xs' : 'text-slate-600 hover:text-[#1B3800] hover:bg-white/80'"
        title="Tampilan Tabel"
        aria-label="Tampilan Tabel"
        class="h-8 px-2.5 rounded-lg inline-flex items-center gap-1.5 font-sans text-[11px] font-bold transition-all active:scale-95 cursor-pointer"
    >
        <iconify-icon icon="lucide:list" width="15" height="15" class="block shrink-0"></iconify-icon>
        <span class="hidden sm:inline">Tabel</span>
    </button>
    <button
        type="button"
        @click="{{ $model }} = 'grid'"
        :aria-pressed="({{ $model }} === 'grid').toString()"
        :class="{{ $model }} === 'grid' ? 'bg-[#1B3800] text-[#94DD22] shadow-2xs' : 'text-slate-600 hover:text-[#1B3800] hover:bg-white/80'"
        title="Tampilan Kartu"
        aria-label="Tampilan Kartu"
        class="h-8 px-2.5 rounded-lg inline-flex items-center gap-1.5 font-sans text-[11px] font-bold transition-all active:scale-95 cursor-pointer"
    >
        <iconify-icon icon="lucide:layout-grid" width="15" height="15" class="block shrink-0"></iconify-icon>
        <span class="hidden sm:inline">Kartu</span>
    </button>
</div>
