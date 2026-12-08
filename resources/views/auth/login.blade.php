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