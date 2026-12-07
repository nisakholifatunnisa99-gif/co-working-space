<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetStaffPasswordRequest;
use App\Models\Pengguna;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffPasswordResetController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog
    ) {}

    public function update(ResetStaffPasswordRequest $request, Pengguna $pengguna): RedirectResponse
    {
        Gate::authorize('resetStaffPassword', $pengguna);

        $pengguna->forceFill([
            'kata_sandi' => Hash::make($request->validated()['password']),
            'token_ingat_saya' => Str::random(60),
        ])->save();

        $this->auditLog->record(
            aksi: 'reset_password_staf',
            modul: 'pengguna',
            pelaku: $request->user(),
            tabelTarget: 'pengguna',
            idTarget: (int) $pengguna->id_pengguna,
            nilaiBaru: [
                'target_email' => $pengguna->email,
                'target_peran' => $pengguna->peran,
                'sesi_target_dikeluarkan' => true,
            ],
            alamatIp: $request->ip()
        );

        return back()->with('success', "Password akun staf {$pengguna->nama} berhasil direset.");
    }
}
