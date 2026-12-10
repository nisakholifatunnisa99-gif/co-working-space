@extends('layouts.admin')

@php
    $counts = $counts ?? ['all' => 0, 'menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0];
    $filters = $filters ?? ['status' => 'all', 'search' => ''];
    $hasFilter = ($filters['status'] ?? 'all') !== 'all' || ($filters['search'] ?? '') !== '';
@endphp

@section('title', 'Riwayat Pengajuan Perubahan — Admin Pangrango Space')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Riwayat Pengajuan Perubahan</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Pantau status pengajuan ruangan baru, menu baru, dan paket baru ke Owner</p>
            </div>
            <span class="self-start sm:self-auto px-4 py-1.5 rounded-full bg-orange-100 text-amber-800 font-sans text-xs font-bold shrink-0">
                {{ number_format((int) $counts['menunggu']) }} Menunggu Owner
            </span>
        </div>

        {{-- Filter & Pencarian --}}
        <form action="{{ route('admin.submissions') }}" method="GET" class="rounded-2xl border border-slate-200 bg-white p-3 flex flex-wrap items-center gap-2.5">
            <div class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input
                    name="search"
                    type="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari nama item usulan, jenis aksi, atau catatan Owner..."
                    class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F8FAF4] border border-slate-200 text-xs focus:outline-none focus:border-[#94DD22]"
                >
            </div>

            <select name="status" class="px-4 py-2 rounded-full bg-[#F4F6EE] border border-slate-200 text-xs font-semibold text-[#1B3800] cursor-pointer">
                <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>Semua Status ({{ $counts['all'] }})</option>
                <option value="menunggu" @selected(($filters['status'] ?? '') === 'menunggu')>Menunggu ({{ $counts['menunggu'] }})</option>
                <option value="disetujui" @selected(($filters['status'] ?? '') === 'disetujui')>Disetujui ({{ $counts['disetujui'] }})</option>
                <option value="ditolak" @selected(($filters['status'] ?? '') === 'ditolak')>Ditolak ({{ $counts['ditolak'] }})</option>
            </select>

            <button type="submit" class="px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer">
                Filter
            </button>

            @if ($hasFilter)
                <a href="{{ route('admin.submissions') }}" wire:navigate class="px-4 py-2 rounded-full border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 font-sans text-xs font-bold">
                    Reset
                </a>
            @endif
        </form>

        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[680px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-5 w-16"></th>
                            <th class="py-3.5 px-4">Tanggal</th>
                            <th class="py-3.5 px-4">Jenis Aksi</th>
                            <th class="py-3.5 px-4">Item Usulan</th>
                            <th class="py-3.5 px-4">Status Owner</th>
                            <th class="py-3.5 px-5">Catatan Owner</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        @forelse ($submissions as $row)
                            @php
                                $statusBadge = match ($row->status_raw ?? $row->status) {
                                    'disetujui', 'Disetujui' => 'bg-[#94DD22] text-[#1B3800]',
                                    'ditolak', 'Ditolak' => 'bg-red-100 text-red-700',
                                    default => 'bg-orange-100 text-orange-800',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-5">
                                    <img src="{{ $row->image }}" alt="{{ $row->item }}" class="w-9 h-9 rounded-xl object-cover">
                                </td>
                                <td class="py-4 px-4 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                    <span class="block font-bold text-[#1B3800]">{{ $row->id }}</span>
                                    <span>{{ $row->date }}</span>
                                </td>
                                <td class="py-4 px-4 text-[#1B3800] whitespace-nowrap">{{ $row->type }}</td>
                                <td class="py-4 px-4">
                                    <p class="font-sans font-bold text-[#1B3800]">{{ $row->item }}</p>
                                    @if (!empty($row->reason))
                                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $row->reason }}</p>
                                    @endif
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="px-3 py-1 rounded-full text-[11px] font-bold {{ $statusBadge }}">
                                        {{ $row->status }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 text-slate-600">
                                    {{ $row->note }}
                                    @if (!empty($row->reviewer))
                                        <span class="block text-[10px] text-slate-400 mt-0.5">Oleh: {{ $row->reviewer }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-5 text-center text-slate-500">
                                    @if ($hasFilter)
                                        Tidak ada riwayat pengajuan yang cocok dengan filter pencarian Anda.
                                    @else
                                        Belum ada riwayat pengajuan perubahan data ke Owner.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($submissions instanceof \Illuminate\Pagination\LengthAwarePaginator && $submissions->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-200 bg-[#F9FAF6] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs font-body text-slate-600">
                    <p>
                        Menampilkan <strong>{{ $submissions->firstItem() }}&ndash;{{ $submissions->lastItem() }}</strong> dari <strong>{{ $submissions->total() }}</strong> pengajuan
                    </p>
                    <div class="flex items-center gap-2">
                        @if ($submissions->onFirstPage())
                            <span class="px-3 py-1.5 rounded-full border border-slate-200 text-slate-400 cursor-not-allowed">Sebelumnya</span>
                        @else
                            <a href="{{ $submissions->previousPageUrl() }}" wire:navigate class="px-3 py-1.5 rounded-full border border-slate-300 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-semibold">Sebelumnya</a>
                        @endif
                        <span class="px-2 font-mono text-[11px]">Hal {{ $submissions->currentPage() }} / {{ $submissions->lastPage() }}</span>
                        @if ($submissions->hasMorePages())
                            <a href="{{ $submissions->nextPageUrl() }}" wire:navigate class="px-3 py-1.5 rounded-full border border-slate-300 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-semibold">Berikutnya</a>
                        @else
                            <span class="px-3 py-1.5 rounded-full border border-slate-200 text-slate-400 cursor-not-allowed">Berikutnya</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
