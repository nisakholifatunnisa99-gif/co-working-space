@extends('layouts.admin')

@section('title', 'Tambah Fasilitas — Admin Pangrango Space')

@section('content')
    <div x-data="{ savedMsg: '' }" class="max-w-3xl space-y-6">
        <div class="pb-4 border-b border-slate-200">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">Tambah Fasilitas</h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">Lengkapi informasi fasilitas baru yang akan tersedia untuk ruangan coworking.</p>
        </div>

        <form @submit.prevent="savedMsg = 'Fasilitas berhasil disimpan ke daftar.'" class="space-y-5">
            <div>
                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Fasilitas</label>
                <input type="text" required placeholder="Contoh: WiFi" class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]">
            </div>

            <div>
                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Deskripsi Fasilitas</label>
                <textarea rows="4" required placeholder="Masukkan deskripsi fasilitas..." class="w-full px-4 py-3 rounded-2xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"></textarea>
            </div>

            <div x-cloak x-show="savedMsg" class="p-3.5 rounded-xl bg-lime-50 border border-[#C3E69A] text-xs font-semibold text-[#1B3800]" x-text="savedMsg"></div>

            <div class="grid grid-cols-2 gap-4 pt-2 max-w-md ml-auto">
                <a href="{{ route('admin.facilities') }}" class="py-2.5 rounded-full border border-slate-300 text-center font-sans text-xs font-bold text-[#1B3800] hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer">
                    Simpan Fasilitas
                </button>
            </div>
        </form>
    </div>
@endsection