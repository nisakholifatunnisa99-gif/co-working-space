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
                        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg x-cloak x-show="show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.58 10.58a2 2 0 0 0 2.83 2.83M9.88 5.09A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a17.3 17.3 0 0 1-3.18 4.18M6.61 6.61A17.4 17.4 0 0 0 2 12s3.5 7 10 7a10.4 10.4 0 0 0 5.39-1.61"/>
                        </svg>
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
                        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg x-cloak x-show="show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.58 10.58a2 2 0 0 0 2.83 2.83M9.88 5.09A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a17.3 17.3 0 0 1-3.18 4.18M6.61 6.61A17.4 17.4 0 0 0 2 12s3.5 7 10 7a10.4 10.4 0 0 0 5.39-1.61"/>
                        </svg>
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
            <a href="{{ route('login') }}" class="font-bold text-[#1B3800] hover:text-[#5b8e09] underline-offset-2 hover:underline">
                Masuk
            </a>
        </p>
    </div>
@endsection