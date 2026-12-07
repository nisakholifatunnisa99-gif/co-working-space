@extends('layouts.admin')

@php
    $submissions = $submissions ?? [
        (object) ['date' => '1 Des 2026',  'type' => 'Ruangan Baru', 'item' => 'Pod Salak (Private)', 'status' => 'Menunggu',  'note' => '-',                 'image' => asset('images/private.jpg')],
        (object) ['date' => '1 Des 2026',  'type' => 'Menu Baru',    'item' => 'Matcha Latte Oat',    'status' => 'Menunggu',  'note' => '-',                 'image' => asset('images/lctea.jpg')],
        (object) ['date' => '28 Nov 2026', 'type' => 'Paket Baru',   'item' => 'Paket Brain Fuel',    'status' => 'Disetujui', 'note' => 'Boleh, saya setuju', 'image' => asset('images/katsu.jpg')],
    ];
@endphp

@section('title', 'Riwayat Pengajuan Perubahan — Admin Pangrango Space')

@section('content')
    <div class="space-y-6">
        <div class="pb-4 border-b border-slate-200">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Riwayat Pengajuan Perubahan</h1>
            <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Pantau status pengajuan ruangan baru, menu baru, dan paket baru ke Owner</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[650px]">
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
                    @foreach ($submissions as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5">
                                <img src="{{ $row->image }}" alt="{{ $row->item }}" class="w-9 h-9 rounded-xl object-cover">
                            </td>
                            <td class="py-4 px-4 font-mono text-[11px] text-slate-600">{{ $row->date }}</td>
                            <td class="py-4 px-4 text-[#1B3800]">{{ $row->type }}</td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]">{{ $row->item }}</td>
                            <td class="py-4 px-4">
                                <span class="px-3 py-1 rounded-full text-[11px] font-bold {{ $row->status === 'Disetujui' ? 'bg-[#94DD22] text-[#1B3800]' : 'bg-orange-100 text-orange-800' }}">
                                    {{ $row->status }}
                                </span>
                            </td>
                            <td class="py-4 px-5 text-slate-600">{{ $row->note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection