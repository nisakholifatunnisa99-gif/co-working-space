<div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
    @if ($successMessage)
        <div class="mb-5 p-3.5 rounded-xl border border-[#C3E69A] bg-lime-50 text-xs sm:text-sm font-body text-[#1B3800] flex items-start gap-2.5">
            <iconify-icon icon="lucide:check-circle-2" width="18" height="18" class="shrink-0 mt-0.5 text-[#5b8e09]"></iconify-icon>
            <span>{{ $successMessage }}</span>
        </div>
    @endif

    <form wire:submit="updatePassword" class="space-y-4">
        <div>
            <label for="current_password" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                Password Saat Ini
            </label>
            <div x-data="{ show: false }" class="relative">
                <input
                    id="current_password"
                    wire:model="current_password"
                    :type="show ? 'text' : 'password'"
                    required
                    placeholder="Masukkan password saat ini"
                    class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-slate-300 font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                <button
                    type="button"
                    @click="show = !show"
                    aria-label="Tampilkan password saat ini"
                    class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-[#1B3800] cursor-pointer"
                >
                    <iconify-icon x-show="!show" icon="lucide:eye" width="16" height="16" class="block"></iconify-icon>
                    <iconify-icon x-cloak x-show="show" icon="lucide:eye-off" width="16" height="16" class="block"></iconify-icon>
                </button>
            </div>
            @error('current_password')
                <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="new_password" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                Password Baru
            </label>
            <div x-data="{ show: false }" class="relative">
                <input
                    id="new_password"
                    wire:model="password"
                    :type="show ? 'text' : 'password'"
                    required
                    placeholder="Minimal 8 karakter dengan huruf dan angka"
                    class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-slate-300 font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                <button
                    type="button"
                    @click="show = !show"
                    aria-label="Tampilkan password baru"
                    class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-[#1B3800] cursor-pointer"
                >
                    <iconify-icon x-show="!show" icon="lucide:eye" width="16" height="16" class="block"></iconify-icon>
                    <iconify-icon x-cloak x-show="show" icon="lucide:eye-off" width="16" height="16" class="block"></iconify-icon>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="new_password_confirmation" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                Konfirmasi Password Baru
            </label>
            <div x-data="{ show: false }" class="relative">
                <input
                    id="new_password_confirmation"
                    wire:model="password_confirmation"
                    :type="show ? 'text' : 'password'"
                    required
                    placeholder="Masukkan kembali password baru"
                    class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-slate-300 font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                <button
                    type="button"
                    @click="show = !show"
                    aria-label="Tampilkan konfirmasi password baru"
                    class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-[#1B3800] cursor-pointer"
                >
                    <iconify-icon x-show="!show" icon="lucide:eye" width="16" height="16" class="block"></iconify-icon>
                    <iconify-icon x-cloak x-show="show" icon="lucide:eye-off" width="16" height="16" class="block"></iconify-icon>
                </button>
            </div>
        </div>

        <div class="pt-2 flex items-center justify-end">
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm shadow-xs transition-all hover:scale-[1.01] active:scale-95 cursor-pointer disabled:opacity-60"
            >
                <iconify-icon icon="lucide:shield-check" width="16" height="16" class="shrink-0"></iconify-icon>
                <span wire:loading.remove wire:target="updatePassword">Simpan Password Baru</span>
                <span wire:loading wire:target="updatePassword">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
