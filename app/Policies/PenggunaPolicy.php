<?php

namespace App\Policies;

use App\Models\Pengguna;

class PenggunaPolicy
{
    public function viewAny(Pengguna $actor): bool
    {
        return $actor->hasRole([
            Pengguna::PERAN_OWNER,
            Pengguna::PERAN_SUPERADMIN,
        ]);
    }

    public function view(Pengguna $actor, Pengguna $target): bool
    {
        if ($actor->id_pengguna === $target->id_pengguna) {
            return true;
        }

        return $actor->hasRole([
            Pengguna::PERAN_OWNER,
            Pengguna::PERAN_SUPERADMIN,
        ]);
    }

    public function createStaff(Pengguna $actor): bool
    {
        return $actor->hasRole([
            Pengguna::PERAN_OWNER,
            Pengguna::PERAN_SUPERADMIN,
        ]);
    }

    public function changePassword(Pengguna $actor, Pengguna $target): bool
    {
        if ($target->isWalkinSystemAccount()) {
            return false;
        }

        return $actor->id_pengguna === $target->id_pengguna
            && $actor->canLogin();
    }

    /**
     * Reset password staf dari dashboard internal:
     * - Owner dapat mereset seluruh akun staf lain.
     * - Superadmin hanya dapat mereset staf selain Owner & Finance (dan selain akun sendiri/pelanggan/walkin).
     */
    public function resetStaffPassword(Pengguna $actor, Pengguna $target): bool
    {
        if ($target->isWalkinSystemAccount() || ! $target->isStaff()) {
            return false;
        }

        if ($actor->id_pengguna === $target->id_pengguna) {
            return false;
        }

        if ($actor->hasRole(Pengguna::PERAN_OWNER)) {
            return true;
        }

        if ($actor->hasRole(Pengguna::PERAN_SUPERADMIN)) {
            return ! $target->hasRole([
                Pengguna::PERAN_OWNER,
                Pengguna::PERAN_FINANCE,
            ]);
        }

        return false;
    }

    public function changeRole(Pengguna $actor, Pengguna $target): bool
    {
        if ($target->isWalkinSystemAccount()) {
            return false;
        }

        if ($target->hasRole(Pengguna::PERAN_OWNER) && $this->isLastActiveOwner($target)) {
            return false;
        }

        if ($actor->hasRole(Pengguna::PERAN_OWNER)) {
            return $actor->id_pengguna !== $target->id_pengguna;
        }

        if ($actor->hasRole(Pengguna::PERAN_SUPERADMIN)) {
            return ! $target->hasRole([
                Pengguna::PERAN_OWNER,
                Pengguna::PERAN_FINANCE,
            ]);
        }

        return false;
    }

    public function deactivate(Pengguna $actor, Pengguna $target): bool
    {
        if ($target->isWalkinSystemAccount()) {
            return false;
        }

        if ($actor->id_pengguna === $target->id_pengguna) {
            return false;
        }

        if ($target->hasRole(Pengguna::PERAN_OWNER) && $this->isLastActiveOwner($target)) {
            return false;
        }

        if ($actor->hasRole(Pengguna::PERAN_OWNER)) {
            return true;
        }

        if ($actor->hasRole(Pengguna::PERAN_SUPERADMIN)) {
            return ! $target->hasRole([
                Pengguna::PERAN_OWNER,
                Pengguna::PERAN_FINANCE,
            ]);
        }

        return false;
    }

    private function isLastActiveOwner(Pengguna $target): bool
    {
        if (! $target->hasRole(Pengguna::PERAN_OWNER) || ! $target->status_aktif) {
            return false;
        }

        $activeOwnerCount = Pengguna::query()
            ->where('peran', Pengguna::PERAN_OWNER)
            ->where('status_aktif', true)
            ->where('status_persetujuan', Pengguna::PERSETUJUAN_DISETUJUI)
            ->count();

        return $activeOwnerCount <= 1;
    }
}
