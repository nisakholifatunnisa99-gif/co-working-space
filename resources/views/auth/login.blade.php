@extends('layouts.auth')

@section('title', 'Masuk — Pangrango Space')

@section('content')
    <div class="w-full max-w-[400px] mx-auto bg-white rounded-3xl p-6 sm:p-8 shadow-2xl animate-auth-card">
        {{-- Garis Aksen Hijau --}}
        <span class="block w-8 h-1 rounded-full bg-[#94DD22] mb-3"></span>

        <h1 class="font-sans text-2xl sm:text-[26px] font-extrabold text-[#1B3800] tracking-tight">
            Selamat Datang Kembali!
        </h1>
        <p class="mt-1.5 font-body text-xs text-[#333333] leading-[1.45]">
            Masuk ke akun Anda dan lanjutkan pengalaman bekerja serta menikmati suasana nyaman di Pangrango.
        </p>

        {{-- Alert Sukses Setelah Daftar --}}
        @if (session('success'))
            <div class="mt-4 p-3 rounded-xl border border-[#C3E69A] bg-lime-50 text-xs font-body text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        {{-- Banner Pesanan Tamu Menunggu Pembayaran --}}
        @if (!empty($pendingGuestOrder))
            <div class="mt-4 p-3.5 rounded-2xl border-2 border-[#94DD22] bg-[#F4F6EE] text-xs font-body text-[#1B3800] space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 font-sans text-[11px] font-extrabold text-[#1B3800]">
                        <iconify-icon icon="lucide:shopping-bag" width="14" height="14" class="text-[#5b8e09] shrink-0"></iconify-icon>
                        <span>{{ $pendingGuestOrder['badge'] }}</span>
                    </span>
                    <span class="font-sans text-xs font-extrabold text-[#1B3800]">
                        {{ $pendingGuestOrder['formatted_total'] }}
                    </span>
                </div>
                <div class="text-[11px] text-slate-700 leading-snug">
                    <p class="font-semibold text-[#1B3800]">{{ $pendingGuestOrder['title'] }}</p>
                    @if (!empty($pendingGuestOrder['subtitle']))
                        <p class="text-slate-600">{{ $pendingGuestOrder['subtitle'] }}</p>
                    @endif
                    @if (!empty($pendingGuestOrder['table_locked']) && !empty($pendingGuestOrder['locked_table_label']))
                        <p class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] text-[10px] font-bold">
                            <iconify-icon icon="lucide:lock" width="11" height="11"></iconify-icon>
                            <span>{{ $pendingGuestOrder['locked_table_label'] }} (Terkunci via QR)</span>
                        </p>
                    @endif
                    @if (!empty($pendingGuestOrder['items_preview']))
                        <p class="mt-1 text-slate-600 line-clamp-2">
                            {{ implode(', ', $pendingGuestOrder['items_preview']) }}
                        </p>
                    @endif
                </div>
                <div class="pt-1 border-t border-[#C3E69A]/80 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[11px] font-medium text-[#5b8e09]">
                        Masuk atau daftar untuk melanjutkan pembayaran.
                    </p>
                    <form action="{{ route('guest.order.cancel-draft') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="redirect_to" value="login">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-red-200 bg-white hover:bg-red-50 text-red-600 font-sans text-[10px] font-bold transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:x" width="11" height="11"></iconify-icon>
                            <span>Batalkan &amp; Login Biasa</span>
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Alert Peringatan Jika Tamu Mencoba Pesan Sebelum Login --}}
        @if (session('warning'))
            <div class="mt-4 p-3 rounded-xl border border-amber-300 bg-amber-50 text-xs font-body text-amber-900">
                {{ session('warning') }}
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-4">
            @csrf

            {{-- Email --}}
            <div>
                <label for="email" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                    Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="Masukkan alamat email Anda"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                @error('email')
                    <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password + Lupa Password --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="login-password" class="font-body text-xs font-semibold text-[#1B3800]">
                        Password
                    </label>
                    <a href="{{ route('password.request') }}" wire:navigate class="font-body text-[11px] font-semibold text-[#1B3800] hover:text-[#5b8e09] hover:underline">
                        Lupa Password?
                    </a>
                </div>
                <div x-data="{ show: false }" class="relative">
                    <input
                        id="login-password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        placeholder="Masukkan password Anda"
                        class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-slate-300 font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                    >
                    <button
                        type="button"
                        @click="show = !show"
                        aria-label="Tampilkan password"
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

            @if (!empty($pendingGuestOrder))
                <div class="rounded-xl border border-[#C3E69A] bg-[#F7FAF1] px-3 py-2">
                    <input type="hidden" name="continue_guest_order" value="0">
                    <label class="flex items-start gap-2 font-body text-[11px] text-[#1B3800] cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="continue_guest_order"
                            value="1"
                            {{ old('continue_guest_order', '1') ? 'checked' : '' }}
                            class="mt-0.5 rounded border-slate-300 text-[#1B3800] focus:ring-[#94DD22]"
                        >
                        <span>Lanjutkan pesanan di atas ke akun yang masuk <span class="text-slate-500">(hapus centang jika ingin login biasa tanpa pesanan)</span></span>
                    </label>
                </div>
            @endif

            {{-- Ingat Saya --}}
            <label class="inline-flex items-center gap-2 font-body text-xs text-slate-600 cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    {{ old('remember') ? 'checked' : '' }}
                    class="rounded border-slate-300 text-[#1B3800] focus:ring-[#94DD22]"
                >
                <span>Ingat saya di perangkat ini</span>
            </label>

            {{-- Tombol Submit --}}
            <button
                type="submit"
                class="mt-2 w-full py-3 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-sm shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95 cursor-pointer"
            >
                Masuk
            </button>
        </form>

        <p class="mt-5 text-center font-body text-xs text-[#333333]">
            Belum punya akun?
            <a href="{{ route('register') }}" wire:navigate class="font-bold text-[#1B3800] hover:text-[#5b8e09] underline-offset-2 hover:underline">
                Daftar Sekarang
            </a>
        </p>
    </div>
@endsection