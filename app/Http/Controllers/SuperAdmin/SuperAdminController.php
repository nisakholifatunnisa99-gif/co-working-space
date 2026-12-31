<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AturanPoin;
use App\Models\MutasiPoin;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\ShiftKasir;
use App\Models\TahanPoin;
use App\Services\AuditLogService;
use App\Services\RolePermissionService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly RolePermissionService $rolePermissions
    ) {}

    public function dashboard(): View
    {
        $baseQuery = Pengguna::query()
            ->where('email', '!=', Pengguna::WALKIN_EMAIL);

        $summary = [
            'total_users' => (clone $baseQuery)->count(),
            'super_admins' => (clone $baseQuery)->where('peran', Pengguna::PERAN_SUPERADMIN)->count(),
            'customers' => (clone $baseQuery)->where('peran', Pengguna::PERAN_PELANGGAN)->count(),
            'admins' => (clone $baseQuery)->where('peran', Pengguna::PERAN_ADMIN)->count(),
        ];

        $user = auth()->user();

        return view('superadmin.dashboard', [
            'superAdmin' => (object) [
                'name' => $user?->nama ?? 'Super Admin',
                'role_label' => 'Super Admin · Pusat',
            ],
            'summary' => $summary,
        ]);
    }

    public function accounts(): View
    {
        $roles = ['Owner', 'Super Admin', 'Admin', 'Finance', 'Kasir', 'Customer'];
        $currentUserId = (int) (auth()->id() ?? 0);

        $accounts = Pengguna::query()
            ->where('email', '!=', Pengguna::WALKIN_EMAIL)
            ->with(['shiftKasir', 'shiftKasirs'])
            ->orderBy('id_pengguna')
            ->get()
            ->map(fn (Pengguna $pengguna): array => $this->formatAccountItem($pengguna, $currentUserId))
            ->values()
            ->all();

        $shifts = ShiftKasir::query()
            ->orderBy('jam_mulai')
            ->orderBy('id_shift')
            ->get()
            ->map(fn (ShiftKasir $shift): array => $this->formatShiftItem($shift))
            ->values()
            ->all();

        return view('superadmin.accounts', [
            'roles' => $roles,
            'accounts' => $accounts,
            'shifts' => $shifts,
            'storeUrl' => route('superadmin.accounts.store'),
            'storeShiftUrl' => route('superadmin.shifts.store'),
            'currentUserId' => $currentUserId,
        ]);
    }

    public function kasirShifts(): View
    {
        $shifts = ShiftKasir::query()
            ->orderBy('jam_mulai')
            ->orderBy('id_shift')
            ->get()
            ->map(fn (ShiftKasir $shift): array => $this->formatShiftItem($shift));

        return view('superadmin.shifts', [
            'shifts' => $shifts,
        ]);
    }

    public function storeAccount(Request $request): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        $rawName = $request->input('name');
        $rawEmail = $request->input('email');
        $rawPhone = $request->input('phone');
        $rawRole = $request->input('role');
        $rawPassword = $request->input('password');
        $rawShiftId = $request->input('shift_id');
        $hasShiftIdKey = $request->exists('shift_id');
        $rawKasirShifts = $this->normalizeKasirShiftsPayload($request->input('kasir_shifts'));
        $hasKasirShiftsKey = is_array($rawKasirShifts);
        $normalizedRole = is_string($rawRole) ? $this->normalizeAccountRole($rawRole) : $rawRole;
        $normalizedStatus = $this->normalizeAccountStatus($request->input('status', 'Aktif'));

        $request->merge([
            'name' => is_string($rawName) ? trim($rawName) : $rawName,
            'email' => is_string($rawEmail) ? strtolower(trim($rawEmail)) : $rawEmail,
            'phone' => is_string($rawPhone) ? (trim($rawPhone) !== '' ? trim($rawPhone) : null) : $rawPhone,
            'role' => is_string($rawRole) ? ($normalizedRole ?? '') : $rawRole,
            'status' => $normalizedStatus,
            'password' => is_string($rawPassword) && trim($rawPassword) === '' ? '' : $rawPassword,
            'shift_id' => $rawShiftId === '' || $rawShiftId === null ? null : $rawShiftId,
            'kasir_shifts' => $rawKasirShifts,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('pengguna', 'email'),
                Rule::notIn([Pengguna::WALKIN_EMAIL]),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in(Pengguna::SEMUA_PERAN)],
            'status' => ['required', 'boolean'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'shift_id' => ['nullable', 'integer', Rule::exists('shift_kasir', 'id_shift')],
            'kasir_shifts' => ['nullable', 'array'],
            'kasir_shifts.*.id' => ['nullable', 'integer', Rule::exists('shift_kasir', 'id_shift')],
            'kasir_shifts.*.nama_shift' => ['required', 'string', 'min:2', 'max:100'],
            'kasir_shifts.*.jam_mulai' => ['required', 'date_format:H:i'],
            'kasir_shifts.*.jam_akhir' => ['required', 'date_format:H:i', 'different:kasir_shifts.*.jam_mulai'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar di sistem.',
            'email.not_in' => 'Email sistem walk-in tidak diperbolehkan.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role pengguna tidak valid.',
            'status.required' => 'Status akun wajib dipilih.',
            'status.boolean' => 'Status akun tidak valid.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'shift_id.exists' => 'Shift kasir yang dipilih tidak ditemukan.',
            'kasir_shifts.*.id.exists' => 'Shift kasir yang dipilih tidak ditemukan.',
            'kasir_shifts.*.nama_shift.required' => 'Nama shift wajib dipilih.',
            'kasir_shifts.*.jam_mulai.required' => 'Jam mulai shift wajib diisi.',
            'kasir_shifts.*.jam_mulai.date_format' => 'Format jam mulai shift harus HH:MM.',
            'kasir_shifts.*.jam_akhir.required' => 'Jam selesai shift wajib diisi.',
            'kasir_shifts.*.jam_akhir.date_format' => 'Format jam selesai shift harus HH:MM.',
            'kasir_shifts.*.jam_akhir.different' => 'Jam selesai shift tidak boleh sama dengan jam mulai.',
        ]);

        $created = DB::transaction(function () use ($validated, $hasKasirShiftsKey, $hasShiftIdKey, $actor, $request): Pengguna {
            $pengguna = Pengguna::query()->create([
                'nama' => $validated['name'],
                'email' => $validated['email'],
                'no_hp' => $validated['phone'],
                'kata_sandi' => Hash::make($validated['password']),
                'peran' => $validated['role'],
                'id_shift_kasir' => null,
                'status_aktif' => (bool) $validated['status'],
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'id_pengaju' => $actor?->id_pengguna,
                'email_terverifikasi_pada' => now(),
            ]);

            $canManageShift = $this->rolePermissions->hasRoutePermission(
                (string) ($actor?->peran ?? ''),
                ['manajemen_shift'],
                ['C', 'U'],
                [Pengguna::PERAN_SUPERADMIN],
                ['C', 'U', 'R', 'D', 'A']
            );
            if ($canManageShift) {
                $this->syncKasirShiftsOnUser(
                    $pengguna,
                    $hasKasirShiftsKey ? ($validated['kasir_shifts'] ?? []) : null,
                    $hasShiftIdKey ? ($validated['shift_id'] ?? null) : null,
                    $hasKasirShiftsKey || $hasShiftIdKey
                );
            }

            if ($pengguna->peran === Pengguna::PERAN_PELANGGAN) {
                Poin::query()->firstOrCreate(
                    ['id_pengguna' => $pengguna->id_pengguna],
                    ['total_poin' => 0, 'poin_hutang' => 0]
                );
            }

            $pengguna->refresh()->load(['shiftKasir', 'shiftKasirs']);

            $this->auditLog->record(
                aksi: 'tambah_akun',
                modul: 'pengguna',
                pelaku: $actor,
                tabelTarget: 'pengguna',
                idTarget: (int) $pengguna->id_pengguna,
                nilaiBaru: [
                    'nama' => $pengguna->nama,
                    'email' => $pengguna->email,
                    'no_hp' => $pengguna->no_hp,
                    'peran' => $pengguna->peran,
                    'id_shift_kasir' => $pengguna->id_shift_kasir,
                    'shifts' => $pengguna->assignedKasirShifts()->pluck('nama_shift')->values()->all(),
                    'status_aktif' => $pengguna->status_aktif,
                ],
                alamatIp: $request->ip()
            );

            return $pengguna;
        });

        $message = "Akun {$created->nama} berhasil ditambahkan ke database.";
        $formatted = $this->formatAccountItem($created, (int) ($actor?->id_pengguna ?? 0));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'account' => $formatted,
            ], 201);
        }

        return redirect()->route('superadmin.accounts')->with('success', $message);
    }

    public function updateAccount(Request $request, Pengguna $pengguna): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        if ($pengguna->isWalkinSystemAccount()) {
            return $this->accountErrorResponse($request, 'Akun sistem Walk-in tidak dapat diubah.', 403);
        }

        $rawName = $request->input('name');
        $rawEmail = $request->input('email');
        $rawPhone = $request->input('phone');
        $rawRole = $request->input('role');
        $rawPassword = $request->input('password');
        $rawShiftId = $request->input('shift_id');
        $shiftIdProvided = $request->exists('shift_id');
        $rawKasirShifts = $this->normalizeKasirShiftsPayload($request->input('kasir_shifts'));
        $hasKasirShiftsKey = is_array($rawKasirShifts);
        $normalizedRole = is_string($rawRole) ? $this->normalizeAccountRole($rawRole) : $rawRole;
        $normalizedStatus = $this->normalizeAccountStatus($request->input('status', 'Aktif'));

        $request->merge([
            'name' => is_string($rawName) ? trim($rawName) : $rawName,
            'email' => is_string($rawEmail) ? strtolower(trim($rawEmail)) : $rawEmail,
            'phone' => is_string($rawPhone) ? (trim($rawPhone) !== '' ? trim($rawPhone) : null) : $rawPhone,
            'role' => is_string($rawRole) ? ($normalizedRole ?? '') : $rawRole,
            'status' => $normalizedStatus,
            'password' => is_string($rawPassword) ? (trim($rawPassword) !== '' ? $rawPassword : null) : $rawPassword,
            'shift_id' => $rawShiftId === '' || $rawShiftId === null ? null : $rawShiftId,
            'kasir_shifts' => $rawKasirShifts,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('pengguna', 'email')->ignore($pengguna->id_pengguna, 'id_pengguna'),
                Rule::notIn([Pengguna::WALKIN_EMAIL]),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in(Pengguna::SEMUA_PERAN)],
            'status' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'shift_id' => ['nullable', 'integer', Rule::exists('shift_kasir', 'id_shift')],
            'kasir_shifts' => ['nullable', 'array'],
            'kasir_shifts.*.id' => ['nullable', 'integer', Rule::exists('shift_kasir', 'id_shift')],
            'kasir_shifts.*.nama_shift' => ['required', 'string', 'min:2', 'max:100'],
            'kasir_shifts.*.jam_mulai' => ['required', 'date_format:H:i'],
            'kasir_shifts.*.jam_akhir' => ['required', 'date_format:H:i', 'different:kasir_shifts.*.jam_mulai'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan akun lain.',
            'email.not_in' => 'Email sistem walk-in tidak diperbolehkan.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role pengguna tidak valid.',
            'status.required' => 'Status akun wajib dipilih.',
            'status.boolean' => 'Status akun tidak valid.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'shift_id.exists' => 'Shift kasir yang dipilih tidak ditemukan.',
            'kasir_shifts.*.id.exists' => 'Shift kasir yang dipilih tidak ditemukan.',
            'kasir_shifts.*.nama_shift.required' => 'Nama shift wajib dipilih.',
            'kasir_shifts.*.jam_mulai.required' => 'Jam mulai shift wajib diisi.',
            'kasir_shifts.*.jam_mulai.date_format' => 'Format jam mulai shift harus HH:MM.',
            'kasir_shifts.*.jam_akhir.required' => 'Jam selesai shift wajib diisi.',
            'kasir_shifts.*.jam_akhir.date_format' => 'Format jam selesai shift harus HH:MM.',
            'kasir_shifts.*.jam_akhir.different' => 'Jam selesai shift tidak boleh sama dengan jam mulai.',
        ]);

        $isSelf = (int) $pengguna->id_pengguna === (int) ($actor?->id_pengguna ?? 0);
        $newStatusAktif = (bool) $validated['status'];
        $newRole = (string) $validated['role'];

        if ($isSelf && ! $newStatusAktif) {
            return $this->accountErrorResponse($request, 'Anda tidak dapat menonaktifkan akun Anda sendiri.', 422);
        }

        if ($isSelf && $newRole !== Pengguna::PERAN_SUPERADMIN) {
            return $this->accountErrorResponse($request, 'Anda tidak dapat mengubah peran akun Anda sendiri.', 422);
        }

        $result = DB::transaction(function () use ($pengguna, $validated, $newRole, $newStatusAktif, $hasKasirShiftsKey, $shiftIdProvided, $actor, $request): array {
            /** @var Pengguna $locked */
            $locked = Pengguna::query()
                ->where('id_pengguna', $pengguna->id_pengguna)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->peran === Pengguna::PERAN_OWNER && $locked->status_aktif
                && ($newRole !== Pengguna::PERAN_OWNER || ! $newStatusAktif)
                && $this->isLastActiveRole($locked, Pengguna::PERAN_OWNER)
            ) {
                return ['ok' => false, 'status' => 422, 'message' => 'Tidak dapat menonaktifkan atau mengubah peran satu-satunya Owner aktif.'];
            }

            if ($locked->peran === Pengguna::PERAN_SUPERADMIN && $locked->status_aktif
                && ($newRole !== Pengguna::PERAN_SUPERADMIN || ! $newStatusAktif)
                && $this->isLastActiveRole($locked, Pengguna::PERAN_SUPERADMIN)
            ) {
                return ['ok' => false, 'status' => 422, 'message' => 'Tidak dapat menonaktifkan atau mengubah peran satu-satunya Super Admin aktif.'];
            }

            $oldValues = [
                'nama' => $locked->nama,
                'email' => $locked->email,
                'no_hp' => $locked->no_hp,
                'peran' => $locked->peran,
                'id_shift_kasir' => $locked->id_shift_kasir,
                'status_aktif' => $locked->status_aktif,
                'status_persetujuan' => $locked->status_persetujuan,
            ];

            $payload = [
                'nama' => $validated['name'],
                'email' => $validated['email'],
                'no_hp' => $validated['phone'],
                'peran' => $newRole,
                'status_aktif' => $newStatusAktif,
            ];

            if ($newStatusAktif) {
                $payload['status_persetujuan'] = Pengguna::PERSETUJUAN_DISETUJUI;
                $payload['alasan_penolakan'] = null;
            }

            $locked->fill($payload);

            $passwordChanged = filled($validated['password']);
            if ($passwordChanged) {
                $locked->forceFill([
                    'kata_sandi' => Hash::make($validated['password']),
                    'token_ingat_saya' => Str::random(60),
                ]);
            }

            $locked->save();

            $canManageShift = $this->rolePermissions->hasRoutePermission(
                (string) ($actor?->peran ?? ''),
                ['manajemen_shift'],
                ['C', 'U'],
                [Pengguna::PERAN_SUPERADMIN],
                ['C', 'U', 'R', 'D', 'A']
            );
            if ($canManageShift) {
                $this->syncKasirShiftsOnUser(
                    $locked,
                    $hasKasirShiftsKey ? ($validated['kasir_shifts'] ?? []) : null,
                    $shiftIdProvided ? ($validated['shift_id'] ?? null) : null,
                    $hasKasirShiftsKey || $shiftIdProvided
                );
            }

            if ($locked->peran === Pengguna::PERAN_PELANGGAN) {
                Poin::query()->firstOrCreate(
                    ['id_pengguna' => $locked->id_pengguna],
                    ['total_poin' => 0, 'poin_hutang' => 0]
                );
            }

            $locked->refresh()->load(['shiftKasir', 'shiftKasirs']);

            $this->auditLog->record(
                aksi: 'ubah_akun',
                modul: 'pengguna',
                pelaku: $actor,
                tabelTarget: 'pengguna',
                idTarget: (int) $locked->id_pengguna,
                nilaiLama: $oldValues,
                nilaiBaru: [
                    'nama' => $locked->nama,
                    'email' => $locked->email,
                    'no_hp' => $locked->no_hp,
                    'peran' => $locked->peran,
                    'id_shift_kasir' => $locked->id_shift_kasir,
                    'shifts' => $locked->assignedKasirShifts()->pluck('nama_shift')->values()->all(),
                    'status_aktif' => $locked->status_aktif,
                    'password_diubah' => $passwordChanged,
                ],
                alamatIp: $request->ip()
            );

            return ['ok' => true, 'user' => $locked, 'password_changed' => $passwordChanged];
        });

        if (! $result['ok']) {
            return $this->accountErrorResponse($request, $result['message'], $result['status']);
        }

        /** @var Pengguna $updated */
        $updated = $result['user'];

        if ($isSelf && $result['password_changed']) {
            Auth::setUser($updated);
            if ($request->hasSession()) {
                $request->session()->put(
                    'password_hash_'.Auth::getDefaultDriver(),
                    $updated->getAuthPassword()
                );
            }
        }

        $message = "Akun {$updated->nama} berhasil diperbarui.";
        $formatted = $this->formatAccountItem($updated, (int) ($actor?->id_pengguna ?? 0));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'account' => $formatted,
            ]);
        }

        return redirect()->route('superadmin.accounts')->with('success', $message);
    }

    public function destroyAccount(Request $request, Pengguna $pengguna): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        if ($pengguna->isWalkinSystemAccount()) {
            return $this->accountErrorResponse($request, 'Akun sistem Walk-in tidak dapat dihapus.', 403);
        }

        if ((int) $pengguna->id_pengguna === (int) ($actor?->id_pengguna ?? 0)) {
            return $this->accountErrorResponse($request, 'Anda tidak dapat menghapus akun Anda sendiri.', 422);
        }

        try {
            $result = DB::transaction(function () use ($pengguna, $actor, $request): array {
                /** @var Pengguna $locked */
                $locked = Pengguna::query()
                    ->where('id_pengguna', $pengguna->id_pengguna)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->peran === Pengguna::PERAN_OWNER && $locked->status_aktif
                    && $this->isLastActiveRole($locked, Pengguna::PERAN_OWNER)
                ) {
                    return ['ok' => false, 'status' => 422, 'message' => 'Tidak dapat menghapus satu-satunya Owner aktif.'];
                }

                if ($locked->peran === Pengguna::PERAN_SUPERADMIN && $locked->status_aktif
                    && $this->isLastActiveRole($locked, Pengguna::PERAN_SUPERADMIN)
                ) {
                    return ['ok' => false, 'status' => 422, 'message' => 'Tidak dapat menghapus satu-satunya Super Admin aktif.'];
                }

                $deletedId = (int) $locked->id_pengguna;
                $deletedName = (string) $locked->nama;
                $oldValues = [
                    'nama' => $locked->nama,
                    'email' => $locked->email,
                    'no_hp' => $locked->no_hp,
                    'peran' => $locked->peran,
                    'status_aktif' => $locked->status_aktif,
                ];

                $poin = Poin::query()->where('id_pengguna', $locked->id_pengguna)->first();
                if ($poin !== null) {
                    $hasPointHistory = MutasiPoin::query()->where('id_poin', $poin->id_poin)->exists()
                        || TahanPoin::query()->where('id_poin', $poin->id_poin)->exists();

                    if (! $hasPointHistory && (int) $poin->total_poin === 0 && (int) $poin->poin_hutang === 0) {
                        $poin->delete();
                    }
                }

                $locked->delete();

                $this->auditLog->record(
                    aksi: 'hapus_akun',
                    modul: 'pengguna',
                    pelaku: $actor,
                    tabelTarget: 'pengguna',
                    idTarget: $deletedId,
                    nilaiLama: $oldValues,
                    alamatIp: $request->ip()
                );

                return ['ok' => true, 'deleted_id' => $deletedId, 'deleted_name' => $deletedName];
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($sqlState === '23503' || (string) $e->getCode() === '23503') {
                return $this->accountErrorResponse(
                    $request,
                    'Akun tidak dapat dihapus karena masih memiliki riwayat transaksi atau data terkait di sistem. Nonaktifkan akun sebagai gantinya.',
                    422
                );
            }

            throw $e;
        }

        if (! $result['ok']) {
            return $this->accountErrorResponse($request, $result['message'], $result['status']);
        }

        $deletedId = $result['deleted_id'];
        $deletedName = $result['deleted_name'];

        $message = "Akun {$deletedName} berhasil dihapus dari database.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'deleted_id' => $deletedId,
            ]);
        }

        return redirect()->route('superadmin.accounts')->with('success', $message);
    }

    public function permissions(): View
    {
        return view('superadmin.permissions', [
            'roleColumns' => RolePermissionService::ROLE_COLUMNS,
            'matrix' => $this->rolePermissions->getMatrix(),
            'updateUrl' => route('superadmin.permissions.update'),
            'resetUrl' => route('superadmin.permissions.reset'),
        ]);
    }

    public function updatePermissions(Request $request): JsonResponse|RedirectResponse
    {
        $validModuleCodes = $this->rolePermissions->validModuleCodes();
        $rawModuleCode = $request->input('module_code');
        $rawRole = $request->input('role');
        $rawPerms = $request->input('perms');
        $normalizedRole = is_string($rawRole) ? RolePermissionService::normalizeRoleKey($rawRole) : $rawRole;

        $normalizedPerms = $rawPerms;
        if (is_array($rawPerms)) {
            $mapped = array_map(
                static fn ($c) => is_string($c) ? strtoupper(trim($c)) : $c,
                $rawPerms
            );
            $allStrings = array_reduce($mapped, static fn (bool $carry, $item): bool => $carry && is_string($item), true);
            $normalizedPerms = $allStrings ? array_values(array_unique($mapped)) : array_values($mapped);
        }

        $request->merge([
            'module_code' => is_string($rawModuleCode) ? trim($rawModuleCode) : $rawModuleCode,
            'role' => is_string($rawRole) ? ($normalizedRole ?? '') : $rawRole,
            'perms' => $normalizedPerms,
        ]);

        $validated = $request->validate([
            'module_code' => ['required', 'string', Rule::in($validModuleCodes)],
            'role' => ['required', 'string', Rule::in(Pengguna::SEMUA_PERAN)],
            'perms' => ['present', 'array'],
            'perms.*' => ['string', Rule::in(RolePermissionService::CRUDA_ORDER)],
        ], [
            'module_code.required' => 'Kode modul wajib dipilih.',
            'module_code.in' => 'Modul hak akses tidak ditemukan di database.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role pengguna tidak valid.',
            'perms.present' => 'Daftar kode hak akses harus dikirimkan.',
            'perms.array' => 'Format kode hak akses tidak valid.',
            'perms.*.in' => 'Kode hak akses hanya boleh berupa C, R, U, D, atau A.',
        ]);

        $actor = $request->user();

        if (RolePermissionService::isLockedPermission($validated['module_code'], $validated['role'])
            && array_diff(RolePermissionService::REQUIRED_SUPERADMIN_SYSTEM_PERMS, $validated['perms']) !== []
        ) {
            $message = 'Hak akses Superadmin pada Manajemen Hak Akses wajib aktif agar Superadmin tidak terkunci dari sistem.';
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $message,
                    'errors' => ['perms' => [$message]],
                ], 422);
            }

            return redirect()->route('superadmin.permissions')->with('error', $message);
        }

        $updated = DB::transaction(function () use ($validated, $actor, $request): array {
            $result = $this->rolePermissions->updateRoleModulePermission(
                moduleCode: $validated['module_code'],
                role: $validated['role'],
                perms: $validated['perms']
            );

            $this->auditLog->record(
                aksi: 'ubah_hak_akses',
                modul: 'hak_akses',
                pelaku: $actor,
                tabelTarget: 'pengaturan_sistem',
                idTarget: $result['setting_id'],
                nilaiLama: [
                    'kode_modul' => $result['module_code'],
                    'nama_modul' => $result['module_name'],
                    'peran' => $result['role'],
                    'perms' => $result['old_perms'],
                ],
                nilaiBaru: [
                    'kode_modul' => $result['module_code'],
                    'nama_modul' => $result['module_name'],
                    'peran' => $result['role'],
                    'perms' => $result['new_perms'],
                    'versi' => $result['version'],
                ],
                alamatIp: $request->ip()
            );

            return $result;
        });

        $roleLabel = RolePermissionService::roleDisplayLabel($updated['role']);
        $message = "Hak akses {$roleLabel} pada \"{$updated['module_name']}\" berhasil disimpan ke database.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'module_code' => $updated['module_code'],
                'module_name' => $updated['module_name'],
                'role' => $updated['role'],
                'perms' => $updated['new_perms'],
            ]);
        }

        return redirect()->route('superadmin.permissions')->with('success', $message);
    }

    public function resetPermissions(Request $request): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        $result = DB::transaction(function () use ($actor, $request): array {
            $reset = $this->rolePermissions->resetToDefault();

            $this->auditLog->record(
                aksi: 'reset_hak_akses',
                modul: 'hak_akses',
                pelaku: $actor,
                tabelTarget: 'pengaturan_sistem',
                idTarget: $reset['setting_id'],
                nilaiBaru: [
                    'versi' => $reset['version'],
                    'jumlah_modul' => count($reset['matrix']),
                ],
                alamatIp: $request->ip()
            );

            return $reset;
        });

        $message = 'Matriks hak akses berhasil dikembalikan ke pengaturan default.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'matrix' => $result['matrix'],
            ]);
        }

        return redirect()->route('superadmin.permissions')->with('success', $message);
    }

    public function settings(): View
    {
        $aturan = AturanPoin::query()
            ->where('status_aktif', true)
            ->latest('versi')
            ->first()
            ?? AturanPoin::query()->latest('versi')->first();

        $defaultTaxConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);
        $defaultTax = (float) ($defaultTaxConfig['nilai'] ?? 0);

        $roomTaxConfig = PengaturanSistem::nilai('persen_pajak_ruangan', ['nilai' => $defaultTax]);
        $menuTaxConfig = PengaturanSistem::nilai('persen_pajak_menu', ['nilai' => $defaultTax]);

        $settings = [
            'ppn_room' => (float) ($roomTaxConfig['nilai'] ?? $defaultTax),
            'ppn_menu' => (float) ($menuTaxConfig['nilai'] ?? $defaultTax),
            'nilai_rupiah_per_poin' => (int) ($aturan?->nilai_rupiah_per_poin ?? 100),
            'nominal_per_poin' => (int) ($aturan?->nominal_per_poin ?? 10000),
            'poin_diperoleh' => (int) ($aturan?->poin_diperoleh ?? 1),
            'maksimal_persen_potong' => (int) ($aturan?->maksimal_persen_potong ?? 100),
            'aturan_versi' => (int) ($aturan?->versi ?? 0),
        ];

        return view('superadmin.settings', [
            'settings' => $settings,
        ]);
    }

    public function updateSettings(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ppn_room' => ['required', 'numeric', 'min:0', 'max:100'],
            'ppn_menu' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_rupiah_per_poin' => ['required', 'integer', 'min:1'],
            'nominal_per_poin' => ['required', 'integer', 'min:1'],
            'poin_diperoleh' => ['required', 'integer', 'min:1'],
            'maksimal_persen_potong' => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'ppn_room.required' => 'PPN Ruangan wajib diisi.',
            'ppn_room.max' => 'PPN Ruangan maksimal 100%.',
            'ppn_menu.required' => 'PPN Menu wajib diisi.',
            'ppn_menu.max' => 'PPN Menu maksimal 100%.',
            'nilai_rupiah_per_poin.min' => 'Nilai tukar per 1 poin minimal Rp 1.',
            'nominal_per_poin.min' => 'Minimal nominal transaksi per poin harus lebih dari Rp 0.',
            'poin_diperoleh.min' => 'Poin diperoleh minimal 1.',
            'maksimal_persen_potong.max' => 'Maksimal potongan poin maksimal 100%.',
        ]);

        $ppnRoom = round((float) $validated['ppn_room'], 2);
        $ppnMenu = round((float) $validated['ppn_menu'], 2);

        $activeAturan = DB::transaction(function () use ($validated, $ppnRoom, $ppnMenu): AturanPoin {
            $this->upsertTaxSetting('persen_pajak_ruangan', $ppnRoom);
            $this->upsertTaxSetting('persen_pajak_menu', $ppnMenu);
            $this->upsertTaxSetting('persen_pajak', $ppnRoom);

            $current = AturanPoin::query()
                ->where('status_aktif', true)
                ->lockForUpdate()
                ->first();

            $changed = $current === null
                || (int) $current->nominal_per_poin !== (int) $validated['nominal_per_poin']
                || (int) $current->poin_diperoleh !== (int) $validated['poin_diperoleh']
                || (int) $current->nilai_rupiah_per_poin !== (int) $validated['nilai_rupiah_per_poin']
                || (int) $current->minimal_tukar_poin !== 0
                || (int) $current->maksimal_persen_potong !== (int) $validated['maksimal_persen_potong'];

            if (! $changed && $current !== null) {
                return $current;
            }

            if ($current !== null) {
                $current->update(['status_aktif' => false]);
            }

            $nextVersion = ((int) AturanPoin::query()->max('versi')) + 1;

            return AturanPoin::create([
                'versi' => $nextVersion,
                'nominal_per_poin' => (int) $validated['nominal_per_poin'],
                'poin_diperoleh' => (int) $validated['poin_diperoleh'],
                'nilai_rupiah_per_poin' => (int) $validated['nilai_rupiah_per_poin'],
                'minimal_tukar_poin' => 0,
                'maksimal_persen_potong' => (int) $validated['maksimal_persen_potong'],
                'status_aktif' => true,
            ]);
        });

        $resultSettings = [
            'ppn_room' => $ppnRoom,
            'ppn_menu' => $ppnMenu,
            'nilai_rupiah_per_poin' => (int) $activeAturan->nilai_rupiah_per_poin,
            'nominal_per_poin' => (int) $activeAturan->nominal_per_poin,
            'poin_diperoleh' => (int) $activeAturan->poin_diperoleh,
            'maksimal_persen_potong' => (int) $activeAturan->maksimal_persen_potong,
            'aturan_versi' => (int) $activeAturan->versi,
        ];

        $message = "Pengaturan poin (v{$activeAturan->versi}) dan pajak berhasil disimpan ke database.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'settings' => $resultSettings,
            ]);
        }

        return redirect()
            ->route('superadmin.settings')
            ->with('success', $message);
    }

    public function storeKasirShift(Request $request): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        $rawName = $request->input('nama_shift');
        $rawStart = $request->input('jam_mulai');
        $rawEnd = $request->input('jam_akhir');

        $request->merge([
            'nama_shift' => is_string($rawName) ? trim($rawName) : $rawName,
            'jam_mulai' => is_string($rawStart) ? substr(trim($rawStart), 0, 5) : $rawStart,
            'jam_akhir' => is_string($rawEnd) ? substr(trim($rawEnd), 0, 5) : $rawEnd,
        ]);

        $validated = $request->validate([
            'nama_shift' => ['required', 'string', 'min:2', 'max:100'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_akhir' => ['required', 'date_format:H:i', 'different:jam_mulai'],
        ], [
            'nama_shift.required' => 'Nama shift wajib diisi.',
            'nama_shift.min' => 'Nama shift minimal 2 karakter.',
            'jam_mulai.required' => 'Jam mulai shift wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_akhir.required' => 'Jam akhir shift wajib diisi.',
            'jam_akhir.date_format' => 'Format jam akhir harus HH:MM.',
            'jam_akhir.different' => 'Jam akhir tidak boleh sama dengan jam mulai.',
        ]);

        $result = DB::transaction(function () use ($validated, $actor, $request): array {
            $attributes = ShiftKasir::uniqueAttributes(
                $validated['nama_shift'],
                $validated['jam_mulai'].':00',
                $validated['jam_akhir'].':00'
            );

            $created = ShiftKasir::query()->firstOrNew($attributes);
            $isNew = ! $created->exists;
            if ($isNew) {
                $created->save();

                $this->auditLog->record(
                    aksi: 'tambah_shift_kasir',
                    modul: 'pengguna',
                    pelaku: $actor,
                    tabelTarget: 'shift_kasir',
                    idTarget: (int) $created->id_shift,
                    nilaiBaru: [
                        'nama_shift' => $created->nama_shift,
                        'jam_mulai' => $created->jam_mulai,
                        'jam_akhir' => $created->jam_akhir,
                    ],
                    alamatIp: $request->ip()
                );
            }

            return [$created, $isNew];
        });

        [$shift, $isNew] = $result;
        $message = $isNew
            ? "Shift {$shift->nama_shift} berhasil ditambahkan."
            : "Shift {$shift->nama_shift} dengan jam tersebut sudah tersedia.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'shift' => $this->formatShiftItem($shift),
            ], 201);
        }

        return redirect()->route('superadmin.shifts.index')->with('success', $message);
    }

    public function updateKasirShift(Request $request, ShiftKasir $shiftKasir): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        $rawName = $request->input('nama_shift');
        $rawStart = $request->input('jam_mulai');
        $rawEnd = $request->input('jam_akhir');

        $request->merge([
            'nama_shift' => is_string($rawName) ? trim($rawName) : $rawName,
            'jam_mulai' => is_string($rawStart) ? substr(trim($rawStart), 0, 5) : $rawStart,
            'jam_akhir' => is_string($rawEnd) ? substr(trim($rawEnd), 0, 5) : $rawEnd,
        ]);

        $validated = $request->validate([
            'nama_shift' => ['required', 'string', 'min:2', 'max:100'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_akhir' => ['required', 'date_format:H:i', 'different:jam_mulai'],
        ], [
            'nama_shift.required' => 'Nama shift wajib diisi.',
            'nama_shift.min' => 'Nama shift minimal 2 karakter.',
            'jam_mulai.required' => 'Jam mulai shift wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_akhir.required' => 'Jam akhir shift wajib diisi.',
            'jam_akhir.date_format' => 'Format jam akhir harus HH:MM.',
            'jam_akhir.different' => 'Jam akhir tidak boleh sama dengan jam mulai.',
        ]);

        $attributes = ShiftKasir::uniqueAttributes(
            $validated['nama_shift'],
            $validated['jam_mulai'].':00',
            $validated['jam_akhir'].':00'
        );

        $duplicate = ShiftKasir::query()
            ->where($attributes)
            ->where('id_shift', '!=', $shiftKasir->id_shift)
            ->exists();

        if ($duplicate) {
            return $this->shiftErrorResponse(
                $request,
                'Shift dengan nama dan jam tersebut sudah tersedia.'
            );
        }

        $oldValues = [
            'nama_shift' => (string) $shiftKasir->nama_shift,
            'jam_mulai' => (string) $shiftKasir->jam_mulai,
            'jam_akhir' => (string) $shiftKasir->jam_akhir,
        ];

        DB::transaction(function () use ($shiftKasir, $attributes, $oldValues, $actor, $request): void {
            $shiftKasir->update($attributes);

            $this->auditLog->record(
                aksi: 'ubah_shift_kasir',
                modul: 'pengguna',
                pelaku: $actor,
                tabelTarget: 'shift_kasir',
                idTarget: (int) $shiftKasir->id_shift,
                nilaiLama: $oldValues,
                nilaiBaru: $attributes,
                alamatIp: $request->ip()
            );
        });

        $message = "Shift {$shiftKasir->nama_shift} berhasil diperbarui.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'shift' => $this->formatShiftItem($shiftKasir),
            ]);
        }

        return redirect()->route('superadmin.shifts.index')->with('success', $message);
    }

    public function destroyKasirShift(Request $request, ShiftKasir $shiftKasir): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        $deleted = DB::transaction(function () use ($shiftKasir, $actor, $request): array {
            $id = (int) $shiftKasir->id_shift;
            $oldValues = [
                'nama_shift' => $shiftKasir->nama_shift,
                'jam_mulai' => $shiftKasir->jam_mulai,
                'jam_akhir' => $shiftKasir->jam_akhir,
            ];

            Pengguna::query()
                ->where('id_shift_kasir', $id)
                ->update(['id_shift_kasir' => null]);

            DB::table('pengguna_shift_kasir')
                ->where('id_shift', $id)
                ->delete();

            $shiftKasir->delete();

            $this->auditLog->record(
                aksi: 'hapus_shift_kasir',
                modul: 'pengguna',
                pelaku: $actor,
                tabelTarget: 'shift_kasir',
                idTarget: $id,
                nilaiLama: $oldValues,
                alamatIp: $request->ip()
            );

            return ['id' => $id, 'name' => (string) $oldValues['nama_shift']];
        });

        $message = "Shift {$deleted['name']} berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'deleted_id' => $deleted['id'],
            ]);
        }

        return redirect()->route('superadmin.shifts.index')->with('success', $message);
    }

    /**
     * @param  list<array{nama_shift: string, jam_mulai: string, jam_akhir: string}>|null  $kasirShifts
     */
    private function syncKasirShiftsOnUser(
        Pengguna $pengguna,
        ?array $kasirShifts,
        mixed $legacyShiftId,
        bool $hasExplicitShiftInput
    ): void {
        if ($pengguna->peran !== Pengguna::PERAN_KASIR) {
            $pengguna->shiftKasirs()->detach();
            if ($pengguna->id_shift_kasir !== null) {
                $pengguna->forceFill(['id_shift_kasir' => null])->save();
            }

            return;
        }

        if ($kasirShifts !== null) {
            $syncData = [];
            $firstShiftId = null;
            $order = 1;

            foreach ($kasirShifts as $row) {
                $shift = ! empty($row['id'])
                    ? ShiftKasir::query()->findOrFail((int) $row['id'])
                    : ShiftKasir::query()->firstOrCreate(
                        ShiftKasir::uniqueAttributes(
                            $row['nama_shift'],
                            $row['jam_mulai'].':00',
                            $row['jam_akhir'].':00'
                        )
                    );

                if ($firstShiftId === null) {
                    $firstShiftId = (int) $shift->id_shift;
                }

                $syncData[(int) $shift->id_shift] = ['urutan' => $order++];
            }

            $pengguna->shiftKasirs()->sync($syncData);
            $pengguna->forceFill(['id_shift_kasir' => $firstShiftId])->save();

            return;
        }

        if ($hasExplicitShiftInput) {
            $shiftId = $legacyShiftId !== null && $legacyShiftId !== '' ? (int) $legacyShiftId : null;
            $pengguna->shiftKasirs()->sync($shiftId !== null ? [$shiftId => ['urutan' => 1]] : []);
            $pengguna->forceFill(['id_shift_kasir' => $shiftId])->save();
        }
    }

    /**
     * @return list<array{nama_shift: string, jam_mulai: string, jam_akhir: string}>|null
     */
    private function normalizeKasirShiftsPayload(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        return array_values(array_map(static function ($row): array {
            $arr = is_array($row) ? $row : [];

            return [
                'id' => isset($arr['id']) && $arr['id'] !== '' ? (int) $arr['id'] : null,
                'nama_shift' => is_string($arr['nama_shift'] ?? null) ? trim($arr['nama_shift']) : '',
                'jam_mulai' => is_string($arr['jam_mulai'] ?? null) ? substr(trim($arr['jam_mulai']), 0, 5) : '',
                'jam_akhir' => is_string($arr['jam_akhir'] ?? null) ? substr(trim($arr['jam_akhir']), 0, 5) : '',
            ];
        }, $raw));
    }

    /**
     * @return array<string, mixed>
     */
    private function formatShiftItem(ShiftKasir $shift): array
    {
        $start = $shift->jamMulaiRingkas();
        $end = $shift->jamAkhirRingkas();

        return [
            'id' => (int) $shift->id_shift,
            'nama_shift' => (string) $shift->nama_shift,
            'jam_mulai' => $start,
            'jam_akhir' => $end,
            'time_label' => "{$start} – {$end} WIB",
            'update_url' => route('superadmin.shifts.update', ['shiftKasir' => $shift->id_shift]),
            'delete_url' => route('superadmin.shifts.destroy', ['shiftKasir' => $shift->id_shift]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAccountItem(Pengguna $pengguna, int $currentUserId): array
    {
        $roleLabel = match ((string) $pengguna->peran) {
            Pengguna::PERAN_OWNER => 'Owner',
            Pengguna::PERAN_SUPERADMIN => 'Super Admin',
            Pengguna::PERAN_ADMIN => 'Admin',
            Pengguna::PERAN_FINANCE => 'Finance',
            Pengguna::PERAN_KASIR => 'Kasir',
            default => 'Customer',
        };

        $assignedShifts = $pengguna->assignedKasirShifts();
        $firstShift = $assignedShifts->first();
        $kasirShifts = $assignedShifts->map(fn (ShiftKasir $s): array => [
            'id' => (int) $s->id_shift,
            'nama_shift' => (string) $s->nama_shift,
            'jam_mulai' => $s->jamMulaiRingkas(),
            'jam_akhir' => $s->jamAkhirRingkas(),
        ])->values()->all();

        $shiftLabel = $assignedShifts->map(
            fn (ShiftKasir $s): string => "{$s->nama_shift} ({$s->jamMulaiRingkas()}–{$s->jamAkhirRingkas()})"
        )->implode(', ');

        return [
            'id' => (int) $pengguna->id_pengguna,
            'name' => (string) $pengguna->nama,
            'email' => (string) $pengguna->email,
            'phone' => (string) ($pengguna->no_hp ?? ''),
            'role' => $roleLabel,
            'role_key' => (string) $pengguna->peran,
            'shift_id' => $firstShift ? (int) $firstShift->id_shift : null,
            'shift_label' => $shiftLabel,
            'kasir_shifts' => $kasirShifts,
            'status' => $pengguna->status_aktif ? 'Aktif' : 'Nonaktif',
            'approval' => (string) $pengguna->status_persetujuan,
            'is_self' => (int) $pengguna->id_pengguna === $currentUserId,
            'update_url' => route('superadmin.accounts.update', ['pengguna' => $pengguna->id_pengguna]),
            'delete_url' => route('superadmin.accounts.destroy', ['pengguna' => $pengguna->id_pengguna]),
        ];
    }

    private function normalizeAccountRole(string $role): ?string
    {
        $normalized = strtolower(trim($role));

        return match ($normalized) {
            'owner' => Pengguna::PERAN_OWNER,
            'super admin', 'superadmin' => Pengguna::PERAN_SUPERADMIN,
            'admin' => Pengguna::PERAN_ADMIN,
            'finance' => Pengguna::PERAN_FINANCE,
            'kasir' => Pengguna::PERAN_KASIR,
            'customer', 'pelanggan' => Pengguna::PERAN_PELANGGAN,
            default => null,
        };
    }

    private function normalizeAccountStatus(mixed $status): mixed
    {
        if (is_bool($status)) {
            return $status;
        }

        if (is_int($status)) {
            return match ($status) {
                1 => true,
                0 => false,
                default => $status,
            };
        }

        if (is_string($status)) {
            return match (strtolower(trim($status))) {
                'aktif', 'active', '1', 'true' => true,
                'nonaktif', 'inactive', '0', 'false' => false,
                default => $status,
            };
        }

        return $status;
    }

    private function isLastActiveRole(Pengguna $target, string $peran): bool
    {
        $count = Pengguna::query()
            ->where('peran', $peran)
            ->where('status_aktif', true)
            ->where('status_persetujuan', Pengguna::PERSETUJUAN_DISETUJUI)
            ->where('id_pengguna', '!=', $target->id_pengguna)
            ->count();

        return $count === 0;
    }

    private function shiftErrorResponse(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->route('superadmin.accounts')->with('error', $message);
    }

    private function accountErrorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->route('superadmin.accounts')->with('error', $message);
    }

    private function upsertTaxSetting(string $key, float $value): void
    {
        $existing = PengaturanSistem::query()
            ->where('kunci_pengaturan', $key)
            ->first();

        if ($existing) {
            $existing->update([
                'nilai_pengaturan' => ['nilai' => $value],
                'versi' => ((int) $existing->versi) + 1,
            ]);

            return;
        }

        PengaturanSistem::create([
            'kunci_pengaturan' => $key,
            'nilai_pengaturan' => ['nilai' => $value],
            'versi' => 1,
        ]);
    }
}
