@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.superadmin'))

@php
    $roleColumns = $roleColumns ?? \App\Services\RolePermissionService::ROLE_COLUMNS;
    $matrix = $matrix ?? [];
    $permissionsConfig = [
        'roleColumns' => $roleColumns,
        'matrix'      => $matrix,
        'currentRole' => (string) (auth()->user()?->peran ?? ''),
        'lockedModules' => \App\Services\RolePermissionService::REQUIRED_SUPERADMIN_MODULES,
        'updateUrl'   => $updateUrl ?? route('superadmin.permissions.update'),
        'resetUrl'    => $resetUrl ?? route('superadmin.permissions.reset'),
    ];
@endphp

@section('title', 'Manajemen Hak Akses Akun — Pangrango Space')

@push('styles')
    <style>
        .perm-table-wrap {
            max-height: calc(100dvh - 13.5rem);
            overflow-x: auto;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior-x: contain;
        }
        .perm-table-wrap thead th {
            position: sticky;
            top: 0;
            z-index: 20;
            background-color: #F4F6EE;
            box-shadow: inset 0 -1px 0 #e2e8f0;
        }
        @media (min-width: 1024px) {
            .perm-table-wrap {
                max-height: none;
                overflow: visible;
            }
            .perm-table-wrap thead th {
                top: var(--perm-sticky-top, 59px);
            }
            .perm-table-wrap thead th:first-child {
                border-top-left-radius: 1rem;
            }
            .perm-table-wrap thead th:last-child {
                border-top-right-radius: 1rem;
            }
            .perm-table-wrap.is-pinned thead th {
                box-shadow: inset 0 -1px 0 #cbd5e1, 0 8px 16px -10px rgba(27, 56, 0, 0.22);
            }
        }
    </style>
@endpush

@section('content')
    <script type="application/json" id="superadmin-permissions-config">@json($permissionsConfig)</script>

    <div
        x-data="{
            roleColumns: [],
            matrix: [],
            currentRole: '',
            lockedModules: [],
            updateUrl: '',
            resetUrl: '',
            savingCell: null,
            moduleHints: {
                pesan_menu_pelanggan: 'Halaman Pesan Menu alur pelanggan',
                pesan_ruangan_pelanggan: 'Halaman Pesan Ruangan alur pelanggan',
                beranda_pelanggan: 'Halaman Beranda / Dashboard Pelanggan',
                riwayat_pesanan_pribadi: 'Riwayat Pesanan, Pembayaran & Struk pribadi pelanggan',
                riwayat_poin_pribadi: 'Riwayat Poin pribadi pelanggan',
                ubah_password: 'Halaman Ubah Password akun sendiri',
                beranda_admin: 'Halaman Beranda / Dashboard Admin',
                manajemen_ruangan: 'CRUD Ruangan & Fasilitas ruangan',
                manajemen_menu_paket: 'CRUD Menu, Kategori & Paket Menu',
                riwayat_transaksi: 'Riwayat Transaksi terpadu (Admin, Finance & Owner)',
                riwayat_transaksi_kasir: 'Riwayat Transaksi Kasir terpisah per shift (Pagi / Sore)',
                poin_member: 'Halaman daftar, riwayat mutasi & penyesuaian Poin Member',
                qr_code_meja: 'Halaman QR Code Meja dan Kursi',
                riwayat_pengajuan: 'Halaman Riwayat Pengajuan perubahan Admin',
                beranda_kasir: 'Halaman Beranda / Dashboard Kasir',
                transaksi_menu_kasir: 'Transaksi Menu & Checkout (POS Kasir)',
                transaksi_ruangan_kasir: 'Transaksi Ruangan (POS Kasir)',
                perubahan_status_transaksi: 'Halaman Perubahan Status Transaksi seperti di Kasir',
                daftar_refund: 'Halaman Daftar Refund & Persetujuan Refund',
                ekspor_riwayat_transaksi_excel: 'Tombol & unduhan Ekspor Riwayat Transaksi Excel',
                ekspor_riwayat_transaksi_pdf: 'Tombol & unduhan Ekspor Riwayat Transaksi PDF',
                beranda_owner: 'Halaman Beranda / Dashboard Owner',
                persetujuan_perubahan: 'Halaman Persetujuan Perubahan data Admin',
                audit_log: 'Halaman Audit Log aktivitas sistem',
                laporan_keuangan: 'Halaman Laporan Keuangan (Finance & Owner)',
                laporan_operasional: 'Halaman Laporan Operasional',
                ekspor_laporan_keuangan_excel: 'Tombol & unduhan Ekspor Laporan Keuangan Excel',
                ekspor_laporan_keuangan_pdf: 'Tombol & unduhan Ekspor Laporan Keuangan PDF',
                ekspor_laporan_operasional_pdf: 'Tombol & unduhan Ekspor Laporan Operasional PDF',
                ekspor_laporan_operasional_excel: 'Tombol & unduhan Ekspor Laporan Operasional Excel',
                ekspor_laporan_produktivitas_excel: 'Tombol & unduhan Ekspor Laporan Produktivitas Excel',
                ekspor_laporan_produktivitas_pdf: 'Tombol & unduhan Ekspor Laporan Produktivitas PDF',
                manajemen_akun: 'Halaman & CRUD Manajemen Akun pengguna',
                manajemen_hak_akses: 'Halaman & pengaturan Manajemen Hak Akses (Superadmin wajib aktif)',
                manajemen_shift: 'Pengaturan, penambahan & penghapusan jadwal Shift Kasir',
            },
            resetModalOpen: false,
            resetting: false,
            isHeaderPinned: false,
            viewMode: 'table',
            errorMsg: '',
            toast: '',
            init() {
                const el = document.getElementById('superadmin-permissions-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.roleColumns = Array.isArray(cfg.roleColumns) ? cfg.roleColumns : [];
                    this.matrix = Array.isArray(cfg.matrix) ? cfg.matrix : [];
                    this.currentRole = cfg.currentRole || '';
                    this.lockedModules = Array.isArray(cfg.lockedModules) ? cfg.lockedModules : ['manajemen_hak_akses'];
                    this.updateUrl = cfg.updateUrl || '';
                    this.resetUrl = cfg.resetUrl || '';
                }
                const syncStickyMetrics = () => {
                    const headerEl = document.querySelector('body > div > header');
                    const headerH = headerEl ? Math.round(headerEl.getBoundingClientRect().height) : 59;
                    document.documentElement.style.setProperty('--perm-sticky-top', `${headerH}px`);
                    const wrap = this.$refs.permTableWrap;
                    if (wrap) {
                        this.isHeaderPinned = window.innerWidth >= 1024 && wrap.getBoundingClientRect().top <= headerH + 2;
                    }
                };
                this.$nextTick(syncStickyMetrics);
                window.addEventListener('scroll', syncStickyMetrics, { passive: true });
                window.addEventListener('resize', syncStickyMetrics, { passive: true });
            },
            hasAccess(row, roleKey) {
                const list = row?.perms?.[roleKey];
                return Array.isArray(list) && list.length > 0;
            },
            isLocked(row, roleKey) {
                return roleKey === 'superadmin' && this.lockedModules.includes(row?.code);
            },
            isSaving(rowCode, roleKey) {
                return this.savingCell === `${rowCode}:${roleKey}`;
            },
            async toggleAccess(rowIdx, roleKey, roleLabel, checked) {
                const row = this.matrix[rowIdx];
                if (!row || this.isLocked(row, roleKey) || this.savingCell !== null || !this.updateUrl) return;

                const prevPerms = Array.isArray(row.perms?.[roleKey]) ? [...row.perms[roleKey]] : [];
                const nextPerms = checked ? ['C', 'R', 'U', 'D', 'A'] : [];

                this.errorMsg = '';
                this.savingCell = `${row.code}:${roleKey}`;
                this.matrix[rowIdx].perms = {
                    ...this.matrix[rowIdx].perms,
                    [roleKey]: nextPerms,
                };

                try {
                    const res = await fetch(this.updateUrl, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            module_code: row.code,
                            role: roleKey,
                            perms: nextPerms
                        })
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        this.matrix[rowIdx].perms = {
                            ...this.matrix[rowIdx].perms,
                            [roleKey]: prevPerms,
                        };
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.errorMsg = firstErr || data.message || 'Gagal menyimpan perubahan hak akses.';
                        return;
                    }

                    const updatedPerms = Array.isArray(data.perms) ? data.perms : nextPerms;
                    this.matrix[rowIdx].perms = {
                        ...this.matrix[rowIdx].perms,
                        [roleKey]: updatedPerms,
                    };
                    if (roleKey === this.currentRole) {
                        window.location.reload();
                        return;
                    }
                    this.toast = data.message || `Hak akses ${roleLabel} pada '${row.module}' berhasil disimpan.`;
                    setTimeout(() => { this.toast = ''; }, 3500);
                } catch (e) {
                    this.matrix[rowIdx].perms = {
                        ...this.matrix[rowIdx].perms,
                        [roleKey]: prevPerms,
                    };
                    this.errorMsg = 'Terjadi kesalahan jaringan saat menyimpan hak akses.';
                } finally {
                    this.savingCell = null;
                }
            },
            async confirmResetDefault() {
                if (this.resetting || !this.resetUrl) return;
                this.resetting = true;
                this.errorMsg = '';
                try {
                    const res = await fetch(this.resetUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ok && Array.isArray(data.matrix)) {
                        window.location.reload();
                        return;
                    } else {
                        this.errorMsg = data.message || 'Gagal mereset hak akses.';
                    }
                } finally {
                    this.resetting = false;
                }
            }
        }"
        @keydown.escape.window="if (!resetting) resetModalOpen = false"
        class="space-y-5"
    >

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Hak Akses Akun</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Centang kotak untuk memberikan atau mencabut akses modul bagi setiap role secara langsung</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    @click="resetModalOpen = true"
                    type="button"
                    class="px-4 py-2.5 rounded-full border border-slate-200 bg-[#F4F6EE] hover:bg-[#D7F59E]/60 text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                >
                    <iconify-icon icon="lucide:rotate-ccw" width="14" height="14" class="block"></iconify-icon>
                    <span>Reset Default</span>
                </button>
                <a
                    href="{{ route('superadmin.accounts', ['tambah' => 1]) }}"
                    class="px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs"
                >
                    + Tambah Akun
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="p-3.5 rounded-2xl bg-lime-50 border border-[#C3E69A] text-xs font-semibold text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        <div x-cloak x-show="errorMsg !== ''" class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="errorMsg"></div>

        {{-- Keterangan Centang --}}
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <span class="font-sans font-bold text-[#1B3800]">Keterangan:</span>
                <span class="inline-flex items-center gap-2">
                    <span class="w-4 h-4 rounded bg-[#1B3800] text-[#94DD22] inline-flex items-center justify-center">
                        <iconify-icon icon="lucide:check" width="12" height="12" class="block"></iconify-icon>
                    </span>
                    Memiliki Akses
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="w-4 h-4 rounded border border-slate-300 bg-white inline-flex items-center justify-center"></span>
                    Tidak Memiliki Akses
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 ml-auto">
                <span x-show="viewMode === 'table'" class="lg:hidden inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#5b8e09]">
                    <iconify-icon icon="lucide:move-horizontal" width="14" height="14" class="block shrink-0"></iconify-icon>
                    <span>Geser tabel ke samping untuk melihat kolom role</span>
                </span>
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan matriks hak akses'])
            </div>
        </div>

        {{-- Tabel Matriks Centang Hak Akses --}}
        <div
            x-show="viewMode === 'table'"
            x-ref="permTableWrap"
            :class="{ 'is-pinned': isHeaderPinned }"
            class="perm-table-wrap w-full max-w-full rounded-2xl border border-slate-200 bg-white"
        >
            <table class="w-full text-left border-separate border-spacing-0 min-w-[760px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-4 sm:px-5 w-48 sm:w-64 lg:w-80 bg-[#F4F6EE]">Modul / Fitur</th>
                        @foreach ($roleColumns as $col)
                            <th class="py-3.5 px-3 text-center bg-[#F4F6EE]">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="font-body text-xs">
                    <template x-for="(row, rowIdx) in matrix" :key="row.code">
                        <tr class="group hover:bg-slate-50/90 transition-colors">
                            <td class="py-3.5 px-5 border-b border-slate-200 bg-white group-hover:bg-slate-50/90">
                                <p class="font-sans text-xs font-bold text-[#1B3800]" x-text="row.module"></p>
                                <p x-show="moduleHints[row.code]" class="mt-0.5 text-[10px] text-slate-400" x-text="moduleHints[row.code]"></p>
                            </td>

                            <template x-for="col in roleColumns" :key="col.key">
                                <td class="py-3 px-3 text-center border-b border-slate-200">
                                    <label
                                        :class="isLocked(row, col.key) ? 'cursor-not-allowed opacity-75' : (savingCell !== null ? 'cursor-wait' : 'cursor-pointer')"
                                        :title="isLocked(row, col.key) ? 'Wajib aktif agar Superadmin tidak terkunci dari sistem' : `${col.label} — ${row.module}`"
                                        class="inline-flex flex-col items-center justify-center gap-0.5 min-w-9 min-h-9 px-1 py-1 rounded-xl transition-colors hover:bg-[#F4F6EE]"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="hasAccess(row, col.key)"
                                            :disabled="isLocked(row, col.key) || savingCell !== null"
                                            @change="toggleAccess(rowIdx, col.key, col.label, $event.target.checked)"
                                            class="w-5 h-5 accent-[#1B3800] rounded cursor-pointer disabled:cursor-not-allowed"
                                        >
                                        <span x-show="isLocked(row, col.key)" class="text-[9px] font-bold text-[#5b8e09] leading-none">Wajib</span>
                                    </label>
                                </td>
                            </template>
                        </tr>
                    </template>

                    <tr x-cloak x-show="matrix.length === 0">
                        <td colspan="{{ count($roleColumns) + 1 }}" class="py-10 px-5 text-center text-slate-400">
                            Belum ada data hak akses di database.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid Hak Akses (Sangat nyaman di Mobile) --}}
        <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <template x-for="(row, rowIdx) in matrix" :key="`card-${row.code}`">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 space-y-3 shadow-2xs hover:border-[#C3E69A] transition-colors">
                    <div>
                        <h3 class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="row.module"></h3>
                        <p x-show="moduleHints[row.code]" class="mt-0.5 font-body text-[11px] text-slate-400" x-text="moduleHints[row.code]"></p>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100">
                        <template x-for="col in roleColumns" :key="`card-chk-${row.code}-${col.key}`">
                            <label
                                :class="isLocked(row, col.key) ? 'cursor-not-allowed opacity-75' : (savingCell !== null ? 'cursor-wait' : 'cursor-pointer hover:bg-[#F4F6EE]')"
                                class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200/80 bg-[#F9FAF6]/70 text-xs transition-colors"
                            >
                                <span class="font-sans font-bold text-[#1B3800] truncate">
                                    <span x-text="col.label"></span>
                                    <span x-show="isLocked(row, col.key)" class="ml-1 text-[9px] font-bold text-[#5b8e09]">(Wajib)</span>
                                </span>
                                <input
                                    type="checkbox"
                                    :checked="hasAccess(row, col.key)"
                                    :disabled="isLocked(row, col.key) || savingCell !== null"
                                    @change="toggleAccess(rowIdx, col.key, col.label, $event.target.checked)"
                                    class="w-4 h-4 accent-[#1B3800] rounded shrink-0 cursor-pointer disabled:cursor-not-allowed"
                                >
                            </label>
                        </template>
                    </div>
                </article>
            </template>
            <div x-cloak x-show="matrix.length === 0" class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-5 text-center text-xs text-slate-400">
                Belum ada data hak akses di database.
            </div>
        </div>

        {{-- Modal Konfirmasi Reset Default --}}
        <template x-teleport="body">
            <div x-cloak x-show="resetModalOpen" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div x-show="resetModalOpen" x-transition.scale.95.duration.220ms @click.outside="if (!resetting) resetModalOpen = false" class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-xl space-y-4">
                    <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Reset Hak Akses ke Default?</h3>
                    <p class="font-body text-xs text-slate-600 leading-relaxed">
                        Seluruh centang hak akses pada <span x-text="matrix.length"></span> modul untuk semua role akan dikembalikan ke konfigurasi standar sistem.
                    </p>
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button @click="resetModalOpen = false" :disabled="Boolean(resetting)" type="button" class="px-4 py-2 rounded-full border border-slate-200 text-slate-600 font-sans text-xs font-bold hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button @click="confirmResetDefault()" :disabled="Boolean(resetting)" type="button" class="px-5 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold disabled:opacity-50 cursor-pointer" x-text="resetting ? 'Mereset...' : 'Ya, Reset Default'">Ya, Reset Default</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Toast Notifikasi --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="toast !== ''"
                x-transition
                class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2"
            >
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
                <span x-text="toast"></span>
            </div>
        </template>
    </div>
@endsection
