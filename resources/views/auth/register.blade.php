@extends('layouts.auth')

@section('title', 'Buat Akun — Pangrango Space')

@section('content')
    <div class="w-full max-w-[390px] mx-auto bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-6 shadow-2xl animate-auth-card">
        {{-- Garis Aksen Hijau --}}
        <span class="block w-7 h-1 rounded-full bg-[#94DD22] mb-2.5"></span>

        <h1 class="font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800] tracking-tight">
            Buat Akun
        </h1>
        <p class="mt-1 font-body text-[11px] sm:text-xs text-[#333333] leading-snug">
            Bergabunglah bersama Pangrango dan nikmati pengalaman bekerja serta bersantai dalam suasana yang nyaman.
        </p>

        {{-- Banner Pesanan Tamu Menunggu Pembayaran --}}
        @if (!empty($pendingGuestOrder))
            <div class="mt-3 p-3 rounded-2xl border-2 border-[#94DD22] bg-[#F4F6EE] text-[11px] font-body text-[#1B3800] space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 font-sans font-extrabold text-[#1B3800]">
                        <iconify-icon icon="lucide:shopping-bag" width="13" height="13" class="text-[#5b8e09] shrink-0"></iconify-icon>
                        <span>{{ $pendingGuestOrder['badge'] }}</span>
                    </span>
                    <span class="font-sans font-extrabold text-[#1B3800]">
                        {{ $pendingGuestOrder['formatted_total'] }}
                    </span>
                </div>
                <p class="font-semibold text-[#1B3800] leading-snug">
                    {{ $pendingGuestOrder['title'] }}
                    @if (!empty($pendingGuestOrder['subtitle']))
                        <span class="font-normal text-slate-600">&middot; {{ $pendingGuestOrder['subtitle'] }}</span>
                    @endif
                </p>
                @if (!empty($pendingGuestOrder['table_locked']) && !empty($pendingGuestOrder['locked_table_label']))
                    <p class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] text-[10px] font-bold">
                        <iconify-icon icon="lucide:lock" width="10" height="10"></iconify-icon>
                        <span>{{ $pendingGuestOrder['locked_table_label'] }} (Terkunci via QR)</span>
                    </p>
                @endif
                <div class="pt-1 border-t border-[#C3E69A]/80 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[#5b8e09] font-medium">
                        Daftar akun untuk melanjutkan pembayaran.
                    </p>
                    <form action="{{ route('guest.order.cancel-draft') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="redirect_to" value="register">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-red-200 bg-white hover:bg-red-50 text-red-600 font-sans text-[10px] font-bold transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:x" width="11" height="11"></iconify-icon>
                            <span>Batalkan Pesanan</span>
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <form action="{{ route('register') }}" method="POST" class="mt-3.5 space-y-2.5">
            @csrf

            {{-- Nama Lengkap --}}
            <div>
                <label for="name" class="block font-body text-[11px] font-semibold text-[#1B3800] mb-1">
                    Nama Lengkap
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    placeholder="Masukkan nama lengkap Anda"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                @error('name')
                    <p class="mt-0.5 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="block font-body text-[11px] font-semibold text-[#1B3800] mb-1">
                    Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="Masukkan alamat email aktif Anda"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                @error('email')
                    <p class="mt-0.5 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Nomor HP --}}
            <div>
                <label for="phone" class="block font-body text-[11px] font-semibold text-[#1B3800] mb-1">
                    Nomor HP
                </label>
                <input
                    id="phone"
                    name="phone"
                    type="tel"
                    value="{{ old('phone') }}"
                    required
                    placeholder="Masukkan nomor HP Anda"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                @error('phone')
                    <p class="mt-0.5 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password --}}
            <div>
                <label for="register-password" class="block font-body text-[11px] font-semibold text-[#1B3800] mb-1">
                    Password
                </label>
                <div x-data="{ show: false }" class="relative">
                    <input
                        id="register-password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        placeholder="Buat password akun Anda"
                        class="w-full pl-3.5 pr-10 py-2 rounded-xl border border-slate-300 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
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
                    <p class="mt-0.5 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Konfirmasi Password --}}
            <div>
                <label for="register-password-confirm" class="block font-body text-[11px] font-semibold text-[#1B3800] mb-1">
                    Konfirmasi Password
                </label>
                <div x-data="{ show: false }" class="relative">
                    <input
                        id="register-password-confirm"
                        name="password_confirmation"
                        :type="show ? 'text' : 'password'"
                        required
                        placeholder="Masukkan kembali password Anda"
                        class="w-full pl-3.5 pr-10 py-2 rounded-xl border border-slate-300 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                    >
                    <button
                        type="button"
                        @click="show = !show"
                        aria-label="Tampilkan konfirmasi password"
                        class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-[#1B3800] cursor-pointer"
                    >
                        <iconify-icon x-show="!show" icon="lucide:eye" width="16" height="16" class="block"></iconify-icon>
                        <iconify-icon x-cloak x-show="show" icon="lucide:eye-off" width="16" height="16" class="block"></iconify-icon>
                    </button>
                </div>
            </div>

            {{-- Tombol Submit (Warna sama dengan tombol Masuk) --}}
            <button
                type="submit"
                class="mt-1.5 w-full py-2.5 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95 cursor-pointer"
            >
                Daftar Sekarang
            </button>
        </form>

        <p class="mt-3.5 text-center font-body text-[11px] sm:text-xs text-[#333333]">
            Sudah punya akun?
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-[#1B3800] hover:text-[#5b8e09] underline-offset-2 hover:underline">
                Masuk
            </a>
        </p>
    </div>
@endsection