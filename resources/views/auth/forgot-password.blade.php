@extends('layouts.auth')

@section('title', 'Lupa Password — Pangrango Space')

@section('content')
    <div class="w-full max-w-[400px] mx-auto bg-white rounded-3xl p-6 sm:p-8 shadow-2xl animate-auth-card">
        {{-- Garis Aksen Hijau --}}
        <span class="block w-8 h-1 rounded-full bg-[#94DD22] mb-3"></span>

        <h1 class="font-sans text-2xl sm:text-[26px] font-extrabold text-[#1B3800] tracking-tight">
            Lupa Password?
        </h1>
        <p class="mt-1.5 font-body text-xs text-[#333333] leading-[1.5]">
            Masukkan alamat email yang terdaftar pada akun Anda. Kami akan mengirimkan kode OTP 6 digit yang berlaku selama 10 menit.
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

        <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="forgot-email" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                    Alamat Email
                </label>
                <input
                    id="forgot-email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="nama@email.com"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                >
                @error('email')
                    <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full py-3 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-sm shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95 cursor-pointer"
            >
                Kirim Kode OTP
            </button>
        </form>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-2 text-xs font-body text-[#333333]">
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
            <a
                href="{{ route('password.otp.form') }}"
                wire:navigate
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-slate-200 bg-slate-50 hover:bg-[#F4F6EE] hover:border-[#C3E69A] font-sans font-semibold text-slate-700 hover:text-[#1B3800] transition-all"
            >
                <span>Sudah punya kode?</span>
            </a>
        </div>
    </div>
@endsection
