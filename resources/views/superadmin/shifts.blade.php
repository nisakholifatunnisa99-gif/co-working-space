@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.superadmin'))

@section('title', 'Manajemen Shift — Pangrango Space')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-sans text-xs font-bold uppercase tracking-[0.16em] text-[#5b8e09]">Super Admin</p>
                <h1 class="mt-1 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">Manajemen Shift</h1>
                <p class="mt-2 max-w-2xl font-body text-sm text-slate-600">Atur nama shift, jam mulai, dan jam selesai. Shift yang disimpan tersedia saat membuat atau mengedit akun kasir.</p>
            </div>
            <a href="{{ route('superadmin.accounts') }}?tambah=1" class="inline-flex items-center justify-center gap-2 rounded-full bg-[#1B3800] px-4 py-2.5 font-sans text-xs font-bold text-white hover:bg-[#294f04]">
                <iconify-icon icon="lucide:user-plus" width="15" height="15"></iconify-icon>
                Tambah Akun Kasir
            </a>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <section class="rounded-2xl border border-[#C3E69A] bg-white p-5 shadow-2xs sm:p-6">
            <div class="mb-4">
                <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Tambah Shift Baru</h2>
                <p class="mt-1 text-xs text-slate-500">Isi ketiga kolom untuk membuat pilihan shift baru.</p>
            </div>
            <form action="{{ route('superadmin.shifts.store') }}" method="POST" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                @csrf
                <div class="sm:col-span-2 lg:col-span-1">
                    <label for="new-nama-shift" class="mb-1.5 block text-xs font-bold text-[#1B3800]">Nama Shift</label>
                    <input id="new-nama-shift" name="nama_shift" value="{{ old('nama_shift') }}" maxlength="100" required placeholder="Contoh: Shift Pagi" class="w-full rounded-xl border border-slate-200 bg-[#F8FAF4] px-3.5 py-2.5 text-sm text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
                <div>
                    <label for="new-jam-mulai" class="mb-1.5 block text-xs font-bold text-[#1B3800]">Jam Mulai</label>
                    <input id="new-jam-mulai" name="jam_mulai" type="time" value="{{ old('jam_mulai', '08:00') }}" required class="w-full rounded-xl border border-slate-200 bg-[#F8FAF4] px-3.5 py-2.5 text-sm text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
                <div>
                    <label for="new-jam-akhir" class="mb-1.5 block text-xs font-bold text-[#1B3800]">Jam Selesai</label>
                    <input id="new-jam-akhir" name="jam_akhir" type="time" value="{{ old('jam_akhir', '16:00') }}" required class="w-full rounded-xl border border-slate-200 bg-[#F8FAF4] px-3.5 py-2.5 text-sm text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
                <div class="lg:col-span-1">
                    <button type="submit" class="w-full rounded-full bg-[#94DD22] px-5 py-2.5 font-sans text-xs font-extrabold text-[#1B3800] hover:bg-[#83CA10]">Simpan Shift</button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Daftar Shift Kasir</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ count($shifts) }} shift tersedia untuk dipilih pada akun kasir.</p>
                </div>
                <span class="rounded-full bg-[#F4F6EE] px-3 py-1 text-xs font-bold text-[#1B3800]">{{ count($shifts) }} shift</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left">
                    <thead class="bg-[#F4F6EE] text-xs font-bold text-[#1B3800]">
                        <tr>
                            <th class="px-5 py-3">Nama Shift</th>
                            <th class="px-5 py-3">Jam Mulai</th>
                            <th class="px-5 py-3">Jam Selesai</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($shifts as $shift)
                            <tr>
                                <td class="px-5 py-4">
                                    <span class="font-bold text-[#1B3800]">{{ $shift['nama_shift'] }}</span>
                                    <span class="mt-1 block text-xs text-slate-500">{{ $shift['time_label'] }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <form id="update-shift-{{ $shift['id'] }}" action="{{ $shift['update_url'] }}" method="POST" class="contents">
                                        @csrf
                                        @method('PUT')
                                        <input name="nama_shift" value="{{ $shift['nama_shift'] }}" maxlength="100" required aria-label="Nama shift {{ $shift['nama_shift'] }}" class="w-full max-w-56 rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                                    </form>
                                </td>
                                <td class="px-5 py-4">
                                    <input form="update-shift-{{ $shift['id'] }}" name="jam_mulai" type="time" value="{{ $shift['jam_mulai'] }}" required aria-label="Jam mulai {{ $shift['nama_shift'] }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                                </td>
                                <td class="px-5 py-4">
                                    <input form="update-shift-{{ $shift['id'] }}" name="jam_akhir" type="time" value="{{ $shift['jam_akhir'] }}" required aria-label="Jam selesai {{ $shift['nama_shift'] }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <button form="update-shift-{{ $shift['id'] }}" type="submit" class="rounded-full bg-[#1B3800] px-4 py-2 text-xs font-bold text-white hover:bg-[#294f04]">Simpan</button>
                                        <form action="{{ $shift['delete_url'] }}" method="POST" onsubmit="return confirm('Hapus shift {{ addslashes($shift['nama_shift']) }}? Akun kasir yang memakai shift ini akan kehilangan penetapan shift tersebut.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full border border-red-200 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-12 text-center text-sm text-slate-500">Belum ada shift. Gunakan formulir di atas untuk menambah shift pertama.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
