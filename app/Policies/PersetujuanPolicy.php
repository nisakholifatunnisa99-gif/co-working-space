<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;

class PersetujuanPolicy
{
    public function viewAny(Pengguna $actor): bool
    {
        return $actor->hasRole([
            Pengguna::PERAN_ADMIN,
            Pengguna::PERAN_FINANCE,
            Pengguna::PERAN_OWNER,
            Pengguna::PERAN_SUPERADMIN,
        ]);
    }

    public function view(Pengguna $actor, PermintaanPersetujuan $persetujuan): bool
    {
        if ($actor->hasRole(Pengguna::PERAN_OWNER)) {
            return true;
        }

        if ($actor->hasRole(Pengguna::PERAN_FINANCE)) {
            return in_array($persetujuan->jenis_aksi, ['refund', 'penyesuaian_poin'], true)
                || (int) $persetujuan->id_pengaju === (int) $actor->id_pengguna;
        }

        return (int) $persetujuan->id_pengaju === (int) $actor->id_pengguna;
    }

    /**
     * Maker-Checker mutlak: pemeriksa wajib berbeda dari pengaju.
     * - Owner dapat memverifikasi seluruh 12 jenis aksi.
     * - Finance dapat memverifikasi aksi keuangan: 'refund' & 'penyesuaian_poin'.
     */
    public function decide(Pengguna $actor, PermintaanPersetujuan $persetujuan): bool
    {
        if ((int) $persetujuan->id_pengaju === (int) $actor->id_pengguna) {
            return false;
        }

        if ($actor->hasRole(Pengguna::PERAN_OWNER)) {
            return true;
        }

        if ($actor->hasRole(Pengguna::PERAN_FINANCE)) {
            return in_array($persetujuan->jenis_aksi, ['refund', 'penyesuaian_poin'], true);
        }

        return false;
    }

    public function revise(Pengguna $actor, PermintaanPersetujuan $persetujuan): bool
    {
        return (int) $persetujuan->id_pengaju === (int) $actor->id_pengguna
            && $persetujuan->status_persetujuan === 'ditolak';
    }
}
