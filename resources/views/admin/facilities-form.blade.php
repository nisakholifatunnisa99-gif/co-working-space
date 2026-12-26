@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $isEdit = $isEdit ?? false;
    $fasilitas = $fasilitas ?? null;
@endphp

@section('title', ($isEdit ? 'Edit Fasilitas' : 'Tambah Fasilitas') . ' — Admin Pangrango Space')

@section('content')
    <div class="w-full space-y-6">
        <div class="pb-4 border-b border-slate-200">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                {{ $isEdit ? 'Edit Fasilitas' : 'Tambah Fasilitas' }}
            </h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                {{ $isEdit
                    ? 'Perbarui nama dan deskripsi fasilitas ruangan coworking.'
                    : 'Lengkapi informasi fasilitas baru yang akan tersedia untuk ruangan coworking.' }}
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-xs font-body text-red-700 space-y-1">
                <p class="font-sans font-bold text-red-800">Mohon periksa kembali isian berikut:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ $isEdit ? route('admin.facilities.update', $fasilitas) : route('admin.facilities.store') }}"
            method="POST"
            enctype="multipart/form-data"
            class="space-y-5"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label for="nama_fasilitas" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Fasilitas</label>
                <input
                    id="nama_fasilitas"
                    name="nama_fasilitas"
                    type="text"
                    required
                    maxlength="100"
                    value="{{ old('nama_fasilitas', $fasilitas?->nama_fasilitas ?? '') }}"
                    placeholder="Contoh: Smart TV 55 Inch & HDMI"
                    class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                >
            </div>

            <div>
                <label for="logo_file" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                    Logo Fasilitas <span class="font-normal text-slate-500">(opsional — JPG, PNG, WEBP, atau SVG maks 2 MB)</span>
                </label>
                @if ($fasilitas && filled($fasilitas->logo) && \Illuminate\Support\Str::startsWith($fasilitas->logo, ['http://', 'https://', '/']))
                    <div class="mb-2.5 flex items-center gap-3">
                        <img src="{{ $fasilitas->logo }}" alt="{{ $fasilitas->nama_fasilitas }}" class="w-12 h-12 rounded-xl object-cover border border-[#C3E69A] bg-[#F4F6EE]">
                        <span class="font-body text-[11px] text-slate-500">Logo saat ini terpasang. Upload file baru untuk mengganti.</span>
                    </div>
                @endif
                <input
                    id="logo_file"
                    name="logo_file"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.svg,image/*"
                    class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#F4F6EE] file:text-[#1B3800] hover:file:bg-[#D7F59E] cursor-pointer"
                >
            </div>

            <div>
                <label for="deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                    Deskripsi Fasilitas <span class="font-normal text-slate-500">(opsional)</span>
                </label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="4"
                    maxlength="1000"
                    placeholder="Masukkan deskripsi fasilitas..."
                    class="w-full px-4 py-3 rounded-2xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"
                >{{ old('deskripsi', $fasilitas?->deskripsi ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4 pt-2 max-w-md ml-auto">
                <a href="{{ route('admin.facilities') }}" class="py-2.5 rounded-full border border-slate-300 text-center font-sans text-xs font-bold text-[#1B3800] hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Fasilitas' }}
                </button>
            </div>
        </form>
    </div>
@endsection
