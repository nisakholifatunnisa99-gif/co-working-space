@extends('layouts.superadmin')

@php
    $superAdmin = $superAdmin ?? (object) ['name' => auth()->user()?->nama ?? 'Super Admin'];

    $summary = $summary ?? [
        'total_users'  => 0,
        'super_admins' => 0,
        'customers'    => 0,
        'admins'       => 0,
    ];
@endphp

@section('title', 'Beranda Super Admin — Pangrango Space')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Beranda Super Admin</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Ringkasan akun pengguna, hak akses, dan pengaturan pajak &amp; poin Pangrango Space</p>
            </div>
            <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 sm:py-1.5 rounded-full bg-white border border-[#C3E69A] hover:bg-[#F4F6EE] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold transition-all shadow-2xs"
                >
                    <iconify-icon icon="lucide:globe" width="14" height="14" class="shrink-0"></iconify-icon>
                    <span>Jelajahi Website</span>
                </a>
                <span class="pg-status-pulse inline-flex items-center justify-center px-4 py-2 sm:py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold text-center">
                    Sistem Aktif
                </span>
            </div>
        </div>

        {{-- Banner Sambutan Super Admin --}}
        <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-8 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-sm">
            <div class="max-w-xl">
                <span class="block font-sans text-[10px] font-bold tracking-widest uppercase text-[#94DD22]">
                    KONTROL SISTEM &middot; SUPER ADMIN
                </span>
                <h2 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold">
                    Selamat Datang, {{ $superAdmin->name }}!
                </h2>
                <p class="mt-2 font-body text-xs sm:text-sm text-slate-200/90 leading-relaxed">
                    Kelola seluruh akun pengguna, atur matriks hak akses per peran, dan perbarui tarif PPN serta aturan poin dari panel ini.
                </p>
            </div>

            <a
                href="{{ route('superadmin.accounts') }}"
                class="w-full sm:w-auto text-center lg:self-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0"
            >
                Kelola Pengguna
            </a>
        </div>

        {{-- 4 Kartu Ringkasan Akun --}}
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Total Pengguna</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:users" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['total_users'], 0, ',', '.') }} Akun
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Super Admin</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:shield" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['super_admins'], 0, ',', '.') }} Akun
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Customer</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:user" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['customers'], 0, ',', '.') }} Akun
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Admin</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:id-card" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['admins'], 0, ',', '.') }} Akun
                </p>
            </div>
        </div>

        {{-- 2 Kartu Pintasan Cepat --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 flex flex-col justify-between gap-5">
                <div>
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Manajemen Akun Pengguna</h3>
                    <p class="mt-1.5 font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Tambah akun baru, ubah peran, atau nonaktifkan akun staf maupun customer secara cepat.
                    </p>
                </div>

                <div>
                    <a
                        href="{{ route('superadmin.accounts') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all"
                    >
                        <span>Buka Manajemen Akun</span>
                        <iconify-icon icon="lucide:arrow-right" width="15" height="15" class="block"></iconify-icon>
                    </a>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 flex flex-col justify-between gap-5">
                <div>
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Manajemen Hak Akses Akun</h3>
                    <p class="mt-1.5 font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Atur izin fungsi tiap peran (Super Admin, Owner, Admin, Finance, Kasir, Customer) dalam tabel kontrol.
                    </p>
                </div>

                <div>
                    <a
                        href="{{ route('superadmin.permissions') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-extrabold transition-all"
                    >
                        <span>Atur Hak Akses</span>
                        <iconify-icon icon="lucide:arrow-right" width="15" height="15" class="block"></iconify-icon>
                    </a>
                </div>
            </div>
        </div>

    </div>
@endsection
