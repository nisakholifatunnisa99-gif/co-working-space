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
                    <a href="#" class="font-body text-[11px] font-semibold text-[#1B3800] hover:text-[#5b8e09] hover:underline">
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
                    <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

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
            <a href="{{ route('register') }}" class="font-bold text-[#1B3800] hover:text-[#5b8e09] underline-offset-2 hover:underline">
                Daftar Sekarang
            </a>
        </p>
    </div>
@endsection