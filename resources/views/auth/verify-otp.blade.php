@extends('layouts.auth')

@section('title', 'Verifikasi OTP — Pangrango Space')

@section('content')
    <div
        x-data="{
            cooldown: {{ session('success') ? 60 : 0 }},
            init() {
                if (this.cooldown > 0) {
                    const timer = setInterval(() => {
                        this.cooldown--;
                        if (this.cooldown <= 0) clearInterval(timer);
                    }, 1000);
                }
            }
        }"
        class="w-full max-w-[400px] mx-auto bg-white rounded-3xl p-6 sm:p-8 shadow-2xl animate-auth-card"
    >
        {{-- Garis Aksen Hijau --}}
        <span class="block w-8 h-1 rounded-full bg-[#94DD22] mb-3"></span>

        <h1 class="font-sans text-2xl sm:text-[26px] font-extrabold text-[#1B3800] tracking-tight">
            Verifikasi Kode OTP
        </h1>
        <p class="mt-1.5 font-body text-xs text-[#333333] leading-[1.5]">
            Masukkan kode OTP 6 digit yang telah dikirim ke email Anda. Kode berlaku 10 menit dan maksimal 5 kali percobaan.
        </p>

        @if (session('success'))
            <div class="mt-4 p-3 rounded-xl border border-[#C3E69A] bg-lime-50 text-xs font-body text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="mt-4 p-3 rounded-xl border border-amber-300 bg-amber-50 text-xs font-body text-amber-900">
                {{ session('warning') }}
            </div>
        @endif

        <form action="{{ route('password.otp.verify') }}" method="POST" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="verify-email" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                    Alamat Email
                </label>
                <input
                    id="verify-email"
                    name="email"
                    type="email"
                    value="{{ old('email', $email) }}"
                    required
                    placeholder="nama@email.com"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                @error('email')
                    <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="otp-code" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                    Kode OTP (6 Digit)
                </label>
                <input
                    id="otp-code"
                    name="otp"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    autocomplete="one-time-code"
                    required
                    autofocus
                    placeholder="000000"
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 font-mono text-center text-lg tracking-[0.4em] font-bold text-[#1B3800] placeholder:text-slate-300 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                @error('otp')
                    <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full py-3 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-sm shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95 cursor-pointer"
            >
                Verifikasi Kode OTP
            </button>
        </form>

        {{-- Kirim Ulang OTP --}}
        @if (!empty($email))
            <form action="{{ route('password.email') }}" method="POST" class="mt-4 text-center">
                @csrf
                <input type="hidden" name="email" value="{{ old('email', $email) }}">
                <button
                    type="submit"
                    :disabled="cooldown > 0"
                    :class="cooldown > 0 ? 'text-slate-400 cursor-not-allowed' : 'text-[#1B3800] hover:text-[#5b8e09] hover:underline cursor-pointer'"
                    class="font-body text-xs font-semibold transition-colors"
                >
                    <span x-show="cooldown > 0" x-cloak>Kirim ulang kode dalam <span x-text="cooldown"></span> detik</span>
                    <span x-show="cooldown <= 0">Belum menerima kode? Kirim Ulang OTP</span>
                </button>
            </form>
        @endif

        <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs">
            <a
                href="{{ route('password.request') }}"
                wire:navigate
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-slate-200 bg-slate-50 hover:bg-[#F4F6EE] hover:border-[#C3E69A] font-sans font-semibold text-slate-700 hover:text-[#1B3800] transition-all"
            >
                <iconify-icon icon="lucide:mail" width="12" height="12" class="block"></iconify-icon>
                <span>Ganti Email</span>
            </a>
            <a
                href="{{ route('login') }}"
                wire:navigate
                class="group inline-flex items-center gap-2 pl-1.5 pr-3.5 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] font-sans font-bold text-[#1B3800] shadow-2xs transition-all duration-200 active:scale-95"
            >
                <span class="w-5 h-5 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <iconify-icon icon="lucide:arrow-left" width="12" height="12" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                </span>
                <span>Kembali ke Masuk</span>
            </a>
        </div>
    </div>
@endsection
