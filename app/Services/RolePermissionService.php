<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use InvalidArgumentException;

class RolePermissionService
{
    public const SETTING_KEY = 'matriks_hak_akses';

    public const CRUDA_ORDER = ['C', 'R', 'U', 'D', 'A'];

    /**
     * Modul yang wajib tetap aktif untuk Superadmin agar tidak terkunci dari sistem.
     *
     * @var list<string>
     */
    public const REQUIRED_SUPERADMIN_MODULES = ['manajemen_hak_akses'];

    /**
     * Izin wajib Superadmin pada modul wajib (`manajemen_hak_akses`).
     *
     * @var list<string>
     */
    public const REQUIRED_SUPERADMIN_SYSTEM_PERMS = ['R', 'U'];

    public static function isLockedPermission(string $moduleCode, string $role): bool
    {
        return $role === Pengguna::PERAN_SUPERADMIN
            && in_array($moduleCode, self::REQUIRED_SUPERADMIN_MODULES, true);
    }

    /**
     * Kolom peran pada matriks hak akses, disinkronkan dengan `pengguna.peran`.
     *
     * @var list<array{key: string, label: string}>
     */
    public const ROLE_COLUMNS = [
        ['key' => Pengguna::PERAN_PELANGGAN,  'label' => 'Customer'],
        ['key' => Pengguna::PERAN_KASIR,      'label' => 'Kasir'],
        ['key' => Pengguna::PERAN_FINANCE,    'label' => 'Finance'],
        ['key' => Pengguna::PERAN_ADMIN,      'label' => 'Admin'],
        ['key' => Pengguna::PERAN_SUPERADMIN, 'label' => 'Superadmin'],
        ['key' => Pengguna::PERAN_OWNER,      'label' => 'Owner'],
    ];

    /**
     * Definisi default matriks hak akses per modul dan peran.
     *
     * @return list<array{code: string, module: string, urutan: int, perms: array<string, list<string>>}>
     */
    public static function defaultMatrixDefinition(): array
    {
        $allRoles = [
            Pengguna::PERAN_PELANGGAN => ['C', 'R', 'U', 'D', 'A'],
            Pengguna::PERAN_KASIR => ['C', 'R', 'U', 'D', 'A'],
            Pengguna::PERAN_FINANCE => ['C', 'R', 'U', 'D', 'A'],
            Pengguna::PERAN_ADMIN => ['C', 'R', 'U', 'D', 'A'],
            Pengguna::PERAN_SUPERADMIN => ['C', 'R', 'U', 'D', 'A'],
            Pengguna::PERAN_OWNER => ['C', 'R', 'U', 'D', 'A'],
        ];

        $only = static function (array $allowedRoles): array {
            $map = [];
            foreach (self::ROLE_COLUMNS as $col) {
                $roleKey = $col['key'];
                $map[$roleKey] = in_array($roleKey, $allowedRoles, true) ? ['C', 'R', 'U', 'D', 'A'] : [];
            }

            return $map;
        };

        return [
            [
                'code' => 'pesan_menu_pelanggan',
                'module' => 'Pesan Menu (Alur Pelanggan)',
                'urutan' => 1,
                'perms' => $only([Pengguna::PERAN_PELANGGAN]),
            ],
            [
                'code' => 'pesan_ruangan_pelanggan',
                'module' => 'Pesan Ruangan (Alur Pelanggan)',
                'urutan' => 2,
                'perms' => $only([Pengguna::PERAN_PELANGGAN]),
            ],
            [
                'code' => 'beranda_pelanggan',
                'module' => 'Beranda Pelanggan',
                'urutan' => 3,
                'perms' => $only([Pengguna::PERAN_PELANGGAN]),
            ],
            [
                'code' => 'riwayat_pesanan_pribadi',
                'module' => 'Riwayat Pesanan Pribadi',
                'urutan' => 4,
                'perms' => $only([Pengguna::PERAN_PELANGGAN]),
            ],
            [
                'code' => 'riwayat_poin_pribadi',
                'module' => 'Riwayat Poin Pribadi',
                'urutan' => 5,
                'perms' => $only([Pengguna::PERAN_PELANGGAN]),
            ],
            [
                'code' => 'ubah_password',
                'module' => 'Ubah Password',
                'urutan' => 6,
                'perms' => $allRoles,
            ],
            [
                'code' => 'beranda_admin',
                'module' => 'Beranda Admin',
                'urutan' => 7,
                'perms' => $only([Pengguna::PERAN_ADMIN]),
            ],
            [
                'code' => 'manajemen_ruangan',
                'module' => 'Manajemen Ruangan (CRUD)',
                'urutan' => 8,
                'perms' => $only([Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'manajemen_menu_paket',
                'module' => 'Manajemen Menu dan Paket (CRUD)',
                'urutan' => 9,
                'perms' => $only([Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'riwayat_transaksi',
                'module' => 'Riwayat Transaksi',
                'urutan' => 10,
                'perms' => $only([Pengguna::PERAN_ADMIN, Pengguna::PERAN_FINANCE, Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'qr_code_meja',
                'module' => 'QR Code Meja dan Kursi',
                'urutan' => 11,
                'perms' => $only([Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'riwayat_pengajuan',
                'module' => 'Riwayat Pengajuan',
                'urutan' => 12,
                'perms' => $only([Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'beranda_kasir',
                'module' => 'Beranda Kasir',
                'urutan' => 13,
                'perms' => $only([Pengguna::PERAN_KASIR]),
            ],
            [
                'code' => 'transaksi_menu_kasir',
                'module' => 'Transaksi Menu (Alur Kasir)',
                'urutan' => 14,
                'perms' => $only([Pengguna::PERAN_KASIR, Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'transaksi_ruangan_kasir',
                'module' => 'Transaksi Ruangan (Alur Kasir)',
                'urutan' => 15,
                'perms' => $only([Pengguna::PERAN_KASIR, Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'riwayat_transaksi_kasir',
                'module' => 'Riwayat Transaksi Kasir (Per Shift)',
                'urutan' => 16,
                'perms' => $only([Pengguna::PERAN_KASIR, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'perubahan_status_transaksi',
                'module' => 'Perubahan Status Transaksi',
                'urutan' => 17,
                'perms' => $only([Pengguna::PERAN_KASIR, Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'poin_member',
                'module' => 'Poin Member',
                'urutan' => 18,
                'perms' => $only([Pengguna::PERAN_KASIR, Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN, Pengguna::PERAN_OWNER]),
            ],
            [
                'code' => 'daftar_refund',
                'module' => 'Daftar Refund',
                'urutan' => 19,
                'perms' => $only([Pengguna::PERAN_FINANCE, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'ekspor_riwayat_transaksi_excel',
                'module' => 'Ekspor Riwayat Transaksi Excel',
                'urutan' => 20,
                'perms' => $only([Pengguna::PERAN_FINANCE, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'ekspor_riwayat_transaksi_pdf',
                'module' => 'Ekspor Riwayat Transaksi PDF',
                'urutan' => 21,
                'perms' => $only([Pengguna::PERAN_FINANCE, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'beranda_owner',
                'module' => 'Beranda Owner',
                'urutan' => 22,
                'perms' => $only([Pengguna::PERAN_OWNER]),
            ],
            [
                'code' => 'persetujuan_perubahan',
                'module' => 'Persetujuan Perubahan',
                'urutan' => 23,
                'perms' => $only([Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'audit_log',
                'module' => 'Audit Log',
                'urutan' => 24,
                'perms' => $only([Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'laporan_keuangan',
                'module' => 'Laporan Keuangan',
                'urutan' => 25,
                'perms' => $only([Pengguna::PERAN_FINANCE, Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'laporan_operasional',
                'module' => 'Laporan Operasional',
                'urutan' => 26,
                'perms' => $only([Pengguna::PERAN_OWNER, Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'ekspor_laporan_keuangan_excel',
                'module' => 'Ekspor Laporan Keuangan Excel',
                'urutan' => 27,
                'perms' => $only([Pengguna::PERAN_FINANCE, Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'ekspor_laporan_keuangan_pdf',
                'module' => 'Ekspor Laporan Keuangan PDF',
                'urutan' => 28,
                'perms' => $only([Pengguna::PERAN_FINANCE, Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'ekspor_laporan_operasional_pdf',
                'module' => 'Ekspor Laporan Operasional PDF',
                'urutan' => 29,
                'perms' => $only([Pengguna::PERAN_OWNER, Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'ekspor_laporan_operasional_excel',
                'module' => 'Ekspor Laporan Operasional Excel',
                'urutan' => 30,
                'perms' => $only([Pengguna::PERAN_OWNER, Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'laporan_produktivitas',
                'module' => 'Laporan Produktivitas Akun',
                'urutan' => 31,
                'perms' => $only([Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'ekspor_laporan_produktivitas_pdf',
                'module' => 'Ekspor Laporan Produktivitas PDF',
                'urutan' => 32,
                'perms' => $only([Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'ekspor_laporan_produktivitas_excel',
                'module' => 'Ekspor Laporan Produktivitas Excel',
                'urutan' => 33,
                'perms' => $only([Pengguna::PERAN_OWNER, Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'manajemen_akun',
                'module' => 'Manajemen Akun',
                'urutan' => 34,
                'perms' => $only([Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'manajemen_hak_akses',
                'module' => 'Manajemen Hak Akses',
                'urutan' => 35,
                'perms' => $only([Pengguna::PERAN_SUPERADMIN]),
            ],
            [
                'code' => 'manajemen_shift',
                'module' => 'Manajemen Shift',
                'urutan' => 36,
                'perms' => $only([Pengguna::PERAN_SUPERADMIN]),
            ],
        ];
    }

    /**
     * Memastikan konfigurasi matriks hak akses tersimpan di tabel `pengaturan_sistem`
     * tanpa menimpa perubahan yang sudah dilakukan Super Admin.
     */
    public static function ensureSeeded(): PengaturanSistem
    {
        return PengaturanSistem::query()->firstOrCreate(
            ['kunci_pengaturan' => self::SETTING_KEY],
            [
                'nilai_pengaturan' => [
                    'modules' => self::defaultMatrixDefinition(),
                ],
                'versi' => 1,
            ]
        );
    }

    /**
     * Mengambil matriks hak akses langsung dari database (`pengaturan_sistem`).
     *
     * @return list<array{code: string, module: string, urutan: int, perms: array<string, list<string>>}>
     */
    public function getMatrix(): array
    {
        $record = self::ensureSeeded();
        $payload = is_array($record->nilai_pengaturan) ? $record->nilai_pengaturan : [];
        $storedModules = is_array($payload['modules'] ?? null) ? $payload['modules'] : [];

        if ($storedModules === []) {
            $storedModules = self::defaultMatrixDefinition();
        }

        return $this->normalizeMatrix($storedModules);
    }

    /**
     * Memperbarui hak akses CRUDA untuk satu pasangan (modul, peran) di database.
     *
     * @param  array<int, string>  $perms
     * @return array{setting_id: int, version: int, module_code: string, module_name: string, role: string, old_perms: list<string>, new_perms: list<string>}
     */
    public function updateRoleModulePermission(string $moduleCode, string $role, array $perms): array
    {
        $record = self::ensureSeeded();

        /** @var PengaturanSistem $locked */
        $locked = PengaturanSistem::query()
            ->where('id_pengaturan', $record->id_pengaturan)
            ->lockForUpdate()
            ->firstOrFail();

        $payload = is_array($locked->nilai_pengaturan) ? $locked->nilai_pengaturan : [];
        $modules = $this->normalizeMatrix(
            is_array($payload['modules'] ?? null) && $payload['modules'] !== []
                ? $payload['modules']
                : self::defaultMatrixDefinition()
        );

        $targetIndex = null;
        foreach ($modules as $idx => $mod) {
            if ($mod['code'] === $moduleCode) {
                $targetIndex = $idx;
                break;
            }
        }

        if ($targetIndex === null) {
            throw new InvalidArgumentException("Modul hak akses '{$moduleCode}' tidak ditemukan.");
        }

        $oldPerms = $modules[$targetIndex]['perms'][$role] ?? [];
        $newPerms = self::normalizeCrudaList($perms);
        $modules[$targetIndex]['perms'][$role] = $newPerms;

        $nextVersion = ((int) $locked->versi) + 1;
        $locked->update([
            'nilai_pengaturan' => ['modules' => $modules],
            'versi' => $nextVersion,
        ]);

        return [
            'setting_id' => (int) $locked->id_pengaturan,
            'version' => $nextVersion,
            'module_code' => $moduleCode,
            'module_name' => $modules[$targetIndex]['module'],
            'role' => $role,
            'old_perms' => $oldPerms,
            'new_perms' => $newPerms,
        ];
    }

    /**
     * @return list<string>
     */
    public function validModuleCodes(): array
    {
        return array_values(array_map(
            static fn (array $mod): string => $mod['code'],
            $this->getMatrix()
        ));
    }

    /**
     * Mengembalikan peta hak akses per kode modul untuk satu peran tertentu.
     *
     * @return array<string, list<string>>
     */
    public function permissionsForRole(string $peran): array
    {
        $map = [];
        foreach ($this->getMatrix() as $mod) {
            $map[$mod['code']] = $mod['perms'][$peran] ?? [];
        }

        return $map;
    }

    /**
     * Memeriksa apakah peran memiliki minimal satu dari daftar aksi pada minimal satu modul.
     *
     * @param  list<string>  $moduleCodes
     * @param  list<string>  $actions
     */
    public function hasAnyPermission(string $peran, array $moduleCodes, array $actions): bool
    {
        $normalizedActions = $this->normalizeActionList($actions);

        if ($normalizedActions === [] || $moduleCodes === []) {
            return false;
        }

        $roleMap = $this->permissionsForRole($peran);
        foreach ($moduleCodes as $moduleCode) {
            $granted = $roleMap[trim($moduleCode)] ?? [];
            foreach ($normalizedActions as $code) {
                if (in_array($code, $granted, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Mengembalikan matriks hak akses ke definisi default di database.
     *
     * @return array{setting_id: int, version: int, matrix: list<array{code: string, module: string, urutan: int, perms: array<string, list<string>>}>}
     */
    public function resetToDefault(): array
    {
        $record = self::ensureSeeded();

        /** @var PengaturanSistem $locked */
        $locked = PengaturanSistem::query()
            ->where('id_pengaturan', $record->id_pengaturan)
            ->lockForUpdate()
            ->firstOrFail();

        $defaults = $this->normalizeMatrix(self::defaultMatrixDefinition());
        $nextVersion = ((int) $locked->versi) + 1;

        $locked->update([
            'nilai_pengaturan' => ['modules' => $defaults],
            'versi' => $nextVersion,
        ]);

        return [
            'setting_id' => (int) $locked->id_pengaturan,
            'version' => $nextVersion,
            'matrix' => $defaults,
        ];
    }

    public function hasPermission(string $peran, string $moduleCode, string $aksi): bool
    {
        return $this->hasAnyPermission($peran, [$moduleCode], [$aksi]);
    }

    /**
     * Mengembalikan izin default untuk satu pasangan (peran, modul).
     *
     * @return list<string>
     */
    public static function defaultPermissionsFor(string $peran, string $moduleCode): array
    {
        foreach (self::defaultMatrixDefinition() as $mod) {
            if ($mod['code'] === $moduleCode) {
                return $mod['perms'][$peran] ?? [];
            }
        }

        return [];
    }

    /**
     * Memeriksa akses lintas-role berdasarkan matriks database:
     * - Jika peran termasuk `$primaryRoles`, cek langsung izin modul terhadap `$primaryActions`.
     * - Jika peran di luar `$primaryRoles`, izinkan bila peran memiliki salah satu `$crossRoleActions`
     *   DAN terdapat hak akses tambahan di luar izin default peran tersebut (mencegah izin `R` pasif
     *   bawaan atau overlap default membuka halaman role lain tanpa sengaja).
     *
     * @param  list<string>  $moduleCodes
     * @param  list<string>  $primaryActions
     * @param  list<string>  $primaryRoles
     * @param  ?list<string>  $crossRoleActions
     */
    public function hasRoutePermission(
        string $peran,
        array $moduleCodes,
        array $primaryActions,
        array $primaryRoles = [],
        ?array $crossRoleActions = null,
        bool $strictDefaultDiff = false,
    ): bool {
        if ($primaryRoles === [] || in_array($peran, $primaryRoles, true)) {
            return $this->hasAnyPermission($peran, $moduleCodes, $primaryActions);
        }

        $targetActions = $crossRoleActions ?? $primaryActions;
        $normalizedActions = $this->normalizeActionList($targetActions);
        if ($normalizedActions === [] || $moduleCodes === []) {
            return false;
        }

        $roleMap = $this->permissionsForRole($peran);
        $skipDefaultDiff = $peran === Pengguna::PERAN_SUPERADMIN && ! $strictDefaultDiff;

        foreach ($moduleCodes as $rawModule) {
            $moduleCode = trim($rawModule);
            $granted = $roleMap[$moduleCode] ?? [];
            $default = self::defaultPermissionsFor($peran, $moduleCode);

            // Harus ada izin baru di luar default agar overlap default tidak bocor
            if (! $skipDefaultDiff && array_diff($granted, $default) === []) {
                continue;
            }

            foreach ($normalizedActions as $code) {
                if (in_array($code, $granted, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $actions
     * @return list<string>
     */
    private function normalizeActionList(array $actions): array
    {
        return array_values(array_filter(array_map(
            static fn (string $aksi): ?string => match (strtoupper(trim($aksi))) {
                'C', 'CREATE' => 'C',
                'R', 'READ' => 'R',
                'U', 'UPDATE' => 'U',
                'D', 'DELETE' => 'D',
                'A', 'APPROVE' => 'A',
                default => null,
            },
            $actions
        )));
    }

    /**
     * Mengembalikan nama layout Blade sesuai peran pengguna yang sedang login.
     */
    public function layoutForRole(string $peran): string
    {
        return match ($peran) {
            Pengguna::PERAN_PELANGGAN => 'layouts.customer',
            Pengguna::PERAN_KASIR => 'layouts.kasir',
            Pengguna::PERAN_FINANCE => 'layouts.finance',
            Pengguna::PERAN_ADMIN => 'layouts.admin',
            Pengguna::PERAN_SUPERADMIN => 'layouts.superadmin',
            Pengguna::PERAN_OWNER => 'layouts.owner',
            default => 'layouts.customer',
        };
    }

    /**
     * Mengembalikan layout Blade milik user yang sedang login (agar halaman lintas-role
     * tetap berada dalam kerangka sidebar peran user tersebut).
     */
    public function layoutForUser(?Pengguna $user = null, string $fallback = 'layouts.admin'): string
    {
        $resolved = $user ?? auth()->user();
        if (! $resolved instanceof Pengguna) {
            return $fallback;
        }

        return $this->layoutForRole((string) $resolved->peran);
    }

    /**
     * Daftar menu sidebar tambahan untuk hak akses lintas-role yang diberikan Super Admin.
     *
     * @return list<array{label: string, href: string, active: bool, icon: string}>
     */
    public function extraSidebarMenusFor(?Pengguna $user = null): array
    {
        $resolved = $user ?? auth()->user();
        if (! $resolved instanceof Pengguna) {
            return [];
        }

        $role = (string) $resolved->peran;
        $definitions = [
            [
                'modules' => ['pesan_menu_pelanggan'],
                'primary' => [Pengguna::PERAN_PELANGGAN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Pesan Menu (Pelanggan)',
                'route' => 'customer.menu',
                'active' => 'customer.menu*',
                'icon' => 'lucide:utensils',
            ],
            [
                'modules' => ['pesan_ruangan_pelanggan'],
                'primary' => [Pengguna::PERAN_PELANGGAN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Pesan Ruangan (Pelanggan)',
                'route' => 'customer.spaces',
                'active' => 'customer.spaces*',
                'icon' => 'lucide:calendar',
            ],
            [
                'modules' => ['beranda_pelanggan'],
                'primary' => [Pengguna::PERAN_PELANGGAN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Beranda Pelanggan',
                'route' => 'dashboard',
                'active' => 'dashboard',
                'icon' => 'lucide:home',
            ],
            [
                'modules' => ['riwayat_pesanan_pribadi'],
                'primary' => [Pengguna::PERAN_PELANGGAN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Riwayat Pesanan Pribadi',
                'route' => 'customer.orders',
                'active' => 'customer.orders*',
                'icon' => 'lucide:receipt-text',
            ],
            [
                'modules' => ['riwayat_poin_pribadi'],
                'primary' => [Pengguna::PERAN_PELANGGAN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Riwayat Poin Pribadi',
                'route' => 'customer.points',
                'active' => 'customer.points*',
                'icon' => 'lucide:award',
            ],
            [
                'modules' => ['beranda_admin'],
                'primary' => [Pengguna::PERAN_ADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Beranda Admin',
                'route' => 'admin.dashboard',
                'active' => 'admin.dashboard',
                'icon' => 'lucide:layout-dashboard',
            ],
            [
                'modules' => ['manajemen_ruangan'],
                'primary' => [Pengguna::PERAN_ADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Manajemen Ruangan',
                'route' => 'admin.spaces',
                'active' => 'admin.spaces*',
                'icon' => 'lucide:building-2',
            ],
            [
                'modules' => ['manajemen_ruangan'],
                'primary' => [Pengguna::PERAN_ADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Manajemen Fasilitas',
                'route' => 'admin.facilities',
                'active' => 'admin.facilities*',
                'icon' => 'lucide:sliders-horizontal',
            ],
            [
                'modules' => ['manajemen_menu_paket'],
                'primary' => [Pengguna::PERAN_ADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Manajemen Menu & Paket',
                'route' => 'admin.menus',
                'active' => ['admin.menus*', 'admin.packages*'],
                'icon' => 'lucide:coffee',
            ],
            [
                'modules' => ['riwayat_transaksi'],
                'primary' => [Pengguna::PERAN_ADMIN, Pengguna::PERAN_FINANCE, Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Riwayat Transaksi',
                'route' => 'finance.transactions',
                'active' => ['finance.transactions*', 'admin.orders*'],
                'icon' => 'lucide:receipt',
            ],
            [
                'modules' => ['riwayat_transaksi_kasir'],
                'primary' => [Pengguna::PERAN_KASIR],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Riwayat Transaksi Kasir',
                'route' => 'kasir.transactions',
                'active' => ['kasir.transactions*', 'kasir.receipt'],
                'icon' => 'lucide:receipt-text',
            ],
            [
                'modules' => ['poin_member'],
                'primary' => [Pengguna::PERAN_KASIR, Pengguna::PERAN_ADMIN, Pengguna::PERAN_SUPERADMIN, Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Poin Member',
                'route' => 'member-points.index',
                'active' => 'member-points.*',
                'icon' => 'lucide:coins',
            ],
            [
                'modules' => ['qr_code_meja'],
                'primary' => [Pengguna::PERAN_ADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'QR Code Meja & Kursi',
                'route' => 'admin.table-qr',
                'active' => 'admin.table-qr*',
                'icon' => 'lucide:qr-code',
            ],
            [
                'modules' => ['riwayat_pengajuan'],
                'primary' => [Pengguna::PERAN_ADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Riwayat Pengajuan',
                'route' => 'admin.submissions',
                'active' => 'admin.submissions*',
                'icon' => 'lucide:history',
            ],
            [
                'modules' => ['beranda_kasir'],
                'primary' => [Pengguna::PERAN_KASIR],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Beranda Kasir',
                'route' => 'kasir.dashboard',
                'active' => 'kasir.dashboard',
                'icon' => 'lucide:store',
            ],
            [
                'modules' => ['transaksi_menu_kasir'],
                'primary' => [Pengguna::PERAN_KASIR],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Transaksi Menu (Kasir)',
                'route' => 'kasir.menu',
                'active' => 'kasir.menu*',
                'icon' => 'lucide:utensils',
            ],
            [
                'modules' => ['transaksi_ruangan_kasir'],
                'primary' => [Pengguna::PERAN_KASIR],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Transaksi Ruangan (Kasir)',
                'route' => 'kasir.rooms',
                'active' => 'kasir.rooms*',
                'icon' => 'lucide:door-open',
            ],
            [
                'modules' => ['perubahan_status_transaksi'],
                'primary' => [Pengguna::PERAN_KASIR],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Perubahan Status Transaksi',
                'route' => 'kasir.status',
                'active' => 'kasir.status*',
                'icon' => 'lucide:arrow-left-right',
            ],
            [
                'modules' => ['daftar_refund'],
                'primary' => [Pengguna::PERAN_FINANCE],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Daftar Refund',
                'route' => 'finance.refunds',
                'active' => 'finance.refunds*',
                'icon' => 'lucide:wallet',
            ],
            [
                'modules' => ['beranda_owner'],
                'primary' => [Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Beranda Owner',
                'route' => 'owner.dashboard',
                'active' => 'owner.dashboard',
                'icon' => 'lucide:layout-dashboard',
            ],
            [
                'modules' => ['persetujuan_perubahan'],
                'primary' => [Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Persetujuan Perubahan',
                'route' => 'owner.approvals',
                'active' => 'owner.approvals*',
                'icon' => 'lucide:clipboard-check',
            ],
            [
                'modules' => ['audit_log'],
                'primary' => [Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Audit Log',
                'route' => 'owner.audit',
                'active' => 'owner.audit*',
                'icon' => 'lucide:history',
            ],
            [
                'modules' => ['laporan_keuangan'],
                'primary' => [Pengguna::PERAN_FINANCE, Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Laporan Keuangan',
                'route' => 'finance.reports',
                'active' => 'finance.reports*',
                'icon' => 'lucide:landmark',
            ],
            [
                'modules' => ['laporan_operasional'],
                'primary' => [Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Laporan Operasional',
                'route' => 'owner.operational',
                'active' => 'owner.operational*',
                'icon' => 'lucide:bar-chart-3',
            ],
            [
                'modules' => ['laporan_keuangan'],
                'primary' => [Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Laporan Keuangan Owner',
                'route' => 'owner.financial',
                'active' => 'owner.financial*',
                'icon' => 'lucide:landmark',
            ],
            [
                'modules' => ['laporan_produktivitas'],
                'primary' => [Pengguna::PERAN_OWNER],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Laporan Produktivitas',
                'route' => 'owner.productivity',
                'active' => 'owner.productivity*',
                'icon' => 'lucide:activity',
            ],
        ];

        $definitions[] = [
                'modules' => ['manajemen_akun'],
                'primary' => [Pengguna::PERAN_SUPERADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Manajemen Akun',
                'route' => 'superadmin.accounts',
                'active' => 'superadmin.accounts*',
                'icon' => 'lucide:user-cog',
            ];
        $definitions[] = [
                'modules' => ['manajemen_shift'],
                'primary' => [Pengguna::PERAN_SUPERADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Manajemen Shift',
                'route' => 'superadmin.shifts.index',
                'active' => 'superadmin.shifts.*',
                'icon' => 'lucide:calendar-clock',
            ];
        $definitions[] = [
                'modules' => ['manajemen_hak_akses'],
                'primary' => [Pengguna::PERAN_SUPERADMIN],
                'actions' => ['R', 'C', 'U', 'D', 'A'],
                'label' => 'Manajemen Hak Akses',
                'route' => 'superadmin.permissions',
                'active' => 'superadmin.permissions*',
                'icon' => 'lucide:shield-check',
            ];

        $items = [];
        foreach ($definitions as $def) {
            if (in_array($role, $def['primary'], true)) {
                continue;
            }

            $moduleList = $def['modules'] ?? [$def['module']];
            $strict = (bool) ($def['strict'] ?? false);
            if (! $this->hasRoutePermission($role, $moduleList, $def['actions'], $def['primary'], $def['actions'], $strict)) {
                continue;
            }

            $activePatterns = (array) $def['active'];
            $items[] = [
                'label' => $def['label'],
                'href' => route($def['route']),
                'active' => request()->routeIs(...$activePatterns),
                'icon' => $def['icon'],
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, string>  $perms
     * @return list<string>
     */
    public static function normalizeCrudaList(array $perms): array
    {
        $upper = array_map(
            static fn ($c): string => strtoupper(trim((string) $c)),
            $perms
        );

        return array_values(array_filter(
            self::CRUDA_ORDER,
            static fn (string $code): bool => in_array($code, $upper, true)
        ));
    }

    public static function normalizeRoleKey(string $role): ?string
    {
        $normalized = strtolower(trim($role));

        return match ($normalized) {
            'customer', 'pelanggan' => Pengguna::PERAN_PELANGGAN,
            'kasir' => Pengguna::PERAN_KASIR,
            'finance' => Pengguna::PERAN_FINANCE,
            'admin' => Pengguna::PERAN_ADMIN,
            'superadmin', 'super admin' => Pengguna::PERAN_SUPERADMIN,
            'owner' => Pengguna::PERAN_OWNER,
            default => null,
        };
    }

    public static function roleDisplayLabel(string $peran): string
    {
        return match ($peran) {
            Pengguna::PERAN_PELANGGAN => 'Customer',
            Pengguna::PERAN_KASIR => 'Kasir',
            Pengguna::PERAN_FINANCE => 'Finance',
            Pengguna::PERAN_ADMIN => 'Admin',
            Pengguna::PERAN_SUPERADMIN => 'Superadmin',
            Pengguna::PERAN_OWNER => 'Owner',
            default => ucfirst($peran),
        };
    }

    /**
     * @param  array<int, mixed>  $rawModules
     * @return list<array{code: string, module: string, urutan: int, perms: array<string, list<string>>}>
     */
    private function normalizeMatrix(array $rawModules): array
    {
        $defaultsByCode = [];
        foreach (self::defaultMatrixDefinition() as $defaultMod) {
            $defaultsByCode[$defaultMod['code']] = $defaultMod;
        }

        $storedByCode = [];
        foreach ($rawModules as $item) {
            if (! is_array($item) || empty($item['code'])) {
                continue;
            }

            $code = (string) $item['code'];
            if (! isset($defaultsByCode[$code])) {
                continue;
            }

            $rawPerms = is_array($item['perms'] ?? null) ? $item['perms'] : [];
            $perms = [];

            foreach (self::ROLE_COLUMNS as $col) {
                $roleKey = $col['key'];
                $roleRaw = $rawPerms[$roleKey]
                    ?? ($roleKey === Pengguna::PERAN_PELANGGAN ? ($rawPerms['customer'] ?? []) : []);

                $perms[$roleKey] = is_array($roleRaw) ? self::normalizeCrudaList($roleRaw) : [];
            }

            $storedByCode[$code] = $perms;
        }

        $normalized = [];
        foreach ($defaultsByCode as $code => $defaultMod) {
            $perms = $storedByCode[$code] ?? $defaultMod['perms'];
            if (self::isLockedPermission($code, Pengguna::PERAN_SUPERADMIN)) {
                $existing = $perms[Pengguna::PERAN_SUPERADMIN] ?? [];
                if (array_diff(self::REQUIRED_SUPERADMIN_SYSTEM_PERMS, $existing) !== []) {
                    $perms[Pengguna::PERAN_SUPERADMIN] = $existing === []
                        ? ['C', 'R', 'U', 'D', 'A']
                        : self::normalizeCrudaList(array_merge($existing, self::REQUIRED_SUPERADMIN_SYSTEM_PERMS));
                }
            }

            $normalized[] = [
                'code' => $code,
                'module' => $defaultMod['module'],
                'urutan' => $defaultMod['urutan'],
                'perms' => $perms,
            ];
        }

        usort($normalized, static fn (array $a, array $b): int => $a['urutan'] <=> $b['urutan']);

        return $normalized;
    }
}
