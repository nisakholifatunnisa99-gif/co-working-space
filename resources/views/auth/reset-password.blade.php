@extends('layouts.auth')

@section('title', 'Buat Password Baru — Pangrango Space')

@section('content')
    <div class="w-full max-w-[400px] mx-auto bg-white rounded-3xl p-6 sm:p-8 shadow-2xl animate-auth-card">
        {{-- Garis Aksen Hijau --}}
        <span class="block w-8 h-1 rounded-full bg-[#94DD22] mb-3"></span>

        <h1 class="font-sans text-2xl sm:text-[26px] font-extrabold text-[#1B3800] tracking-tight">
            Buat Password Baru
        </h1>
        <p class="mt-1.5 font-body text-xs text-[#333333] leading-[1.5]">
            Buat password baru untuk akun <strong class="text-[#1B3800]">{{ $email }}</strong>. Minimal 8 karakter dengan kombinasi huruf dan angka.
        </p>

        @if (session('success'))
            <div class="mt-4 p-3 rounded-xl border border-[#C3E69A] bg-lime-50 text-xs font-body text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="reset-password" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                    Password Baru
                </label>
                <div x-data="{ show: false }" class="relative">
                    <input
                        id="reset-password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        autofocus
                        placeholder="Minimal 8 karakter (huruf & angka)"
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
                <label for="reset-password-confirm" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                    Konfirmasi Password Baru
                </label>
                <div x-data="{ show: false }" class="relative">
                    <input
                        id="reset-password-confirm"
                        name="password_confirmation"
                        :type="show ? 'text' : 'password'"
                        required
                        placeholder="Ulangi password baru Anda"
                        class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-slate-300 font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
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

            <button
                type="submit"
                class="w-full py-3 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-sm shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95 cursor-pointer"
            >
                Simpan Password Baru
            </button>
        </form>

        <div class="mt-5 flex justify-center">
            <a
                href="{{ route('login') }}"
                wire:navigate
                class="group inline-flex items-center gap-2 pl-1.5 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] font-sans text-xs font-bold text-[#1B3800] shadow-2xs transition-all duration-200 active:scale-95"
            >
                <span class="w-5 h-5 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <iconify-icon icon="lucide:arrow-left" width="12" height="12" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                </span>
                <span>Kembali ke Halaman Masuk</span>
            </a>
        </div>
    </div>
@endsection
