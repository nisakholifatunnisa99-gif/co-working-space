@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.superadmin'))

@section('title', 'Shift Kasir — Pangrango Space')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-sans text-xs font-bold uppercase tracking-[0.16em] text-[#5b8e09]">Operasional</p>
            <h1 class="mt-1 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">Manajemen Shift Kasir</h1>
            <p class="mt-2 max-w-2xl font-body text-sm text-slate-600">Atur shift untuk setiap akun kasir. Perubahan langsung tersimpan pada akun dan tercatat di audit log.</p>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold text-slate-500">Total akun kasir</p>
                <p class="mt-2 text-2xl font-extrabold text-[#1B3800]">{{ number_format($summary['total'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] p-5">
                <p class="text-xs font-semibold text-[#1B3800]">Shift sudah diatur</p>
                <p class="mt-2 text-2xl font-extrabold text-[#1B3800]">{{ number_format($summary['assigned'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold text-slate-500">Belum diatur</p>
                <p class="mt-2 text-2xl font-extrabold text-[#1B3800]">{{ number_format($summary['unassigned'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Daftar Shift Kasir</h2>
                <p class="mt-1 text-xs text-slate-500">Pilih shift lalu tekan Simpan untuk memperbarui jadwal.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left">
                    <thead class="bg-[#F4F6EE] text-xs font-bold text-[#1B3800]">
                        <tr>
                            <th class="px-5 py-3">Nama Kasir</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Shift</th>
                            <th class="px-5 py-3">Jadwal</th>
                            <th class="px-5 py-3">Status Akun</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($cashiers as $cashier)
                            <tr>
                                <td class="px-5 py-4 font-bold text-[#1B3800]">{{ $cashier->nama }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $cashier->email }}</td>
                                <td class="px-5 py-4">
                                    <form id="shift-form-{{ $cashier->id_pengguna }}" method="POST" action="{{ route('superadmin.accounts.shift', $cashier) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="shift_kasir" class="w-full max-w-48 rounded-xl border border-slate-200 bg-[#F4F6EE] px-3 py-2 font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                                            <option value="">Belum diatur</option>
                                            @foreach ($shiftOptions as $option)
                                                <option value="{{ $option['value'] }}" @selected($cashier->shift_kasir === $option['value'])>{{ $option['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $cashier->shiftScheduleLabel() ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 font-bold {{ $cashier->status_aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">{{ $cashier->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <button type="submit" form="shift-form-{{ $cashier->id_pengguna }}" class="rounded-full bg-[#1B3800] px-4 py-2 font-bold text-white transition hover:bg-[#2b5600]">Simpan</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Belum ada akun kasir yang terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Pilihan jadwal</h2>
            <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($shiftOptions as $option)
                    <div class="rounded-xl bg-[#F4F6EE] px-3 py-2.5">
                        <p class="text-xs font-bold text-[#1B3800]">{{ $option['label'] }}</p>
                        <p class="mt-1 text-[11px] text-slate-600">{{ $option['schedule'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
