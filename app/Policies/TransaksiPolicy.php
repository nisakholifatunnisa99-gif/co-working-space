<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\Transaksi;
use App\Services\RolePermissionService;

class TransaksiPolicy
{
    public function viewAny(Pengguna $actor): bool
    {
        return $actor->canLogin();
    }

    public function view(Pengguna $actor, Transaksi $transaksi): bool
    {
        if ((int) $transaksi->id_pelanggan === (int) $actor->id_pengguna) {
            return true;
        }

        if ($actor->hasRole(Pengguna::PERAN_PELANGGAN)) {
            return false;
        }

        return $actor->hasRole([
            Pengguna::PERAN_KASIR,
            Pengguna::PERAN_ADMIN,
            Pengguna::PERAN_FINANCE,
            Pengguna::PERAN_OWNER,
        ]);
    }

    public function createOnline(Pengguna $actor): bool
    {
        if (! $actor->canLogin()) {
            return false;
        }

        if ($actor->hasRole(Pengguna::PERAN_PELANGGAN)) {
            return true;
        }

        return app(RolePermissionService::class)->hasRoutePermission(
            (string) $actor->peran,
            ['pesan_ruangan_pelanggan'],
            ['C'],
            [Pengguna::PERAN_PELANGGAN],
            ['C'],
        );
    }

    public function createWalkin(Pengguna $actor): bool
    {
        return $actor->hasRole([
            Pengguna::PERAN_KASIR,
            Pengguna::PERAN_ADMIN,
        ]);
    }

    public function cancelHold(Pengguna $actor, Transaksi $transaksi): bool
    {
        if ((int) $transaksi->id_pelanggan === (int) $actor->id_pengguna) {
            return true;
        }

        if ($actor->hasRole(Pengguna::PERAN_PELANGGAN)) {
            return false;
        }

        return $actor->hasRole([
            Pengguna::PERAN_KASIR,
            Pengguna::PERAN_ADMIN,
        ]);
    }

    public function checkin(Pengguna $actor, Transaksi $transaksi): bool
    {
        return $actor->hasRole([
            Pengguna::PERAN_KASIR,
            Pengguna::PERAN_ADMIN,
        ]);
    }

    public function checkout(Pengguna $actor, Transaksi $transaksi): bool
    {
        return $actor->hasRole([
            Pengguna::PERAN_KASIR,
            Pengguna::PERAN_ADMIN,
        ]);
    }

    public function reschedule(Pengguna $actor, Transaksi $transaksi): bool
    {
        if ($actor->hasRole(Pengguna::PERAN_PELANGGAN)) {
            return (int) $transaksi->id_pelanggan === (int) $actor->id_pengguna;
        }

        return $actor->hasRole([
            Pengguna::PERAN_KASIR,
            Pengguna::PERAN_ADMIN,
        ]);
    }

    public function requestRefund(Pengguna $actor, Transaksi $transaksi): bool
    {
        if ($actor->hasRole(Pengguna::PERAN_PELANGGAN)) {
            return (int) $transaksi->id_pelanggan === (int) $actor->id_pengguna;
        }

        return $actor->hasRole([
            Pengguna::PERAN_KASIR,
            Pengguna::PERAN_ADMIN,
        ]);
    }

    public function viewReceipt(Pengguna $actor, Transaksi $transaksi): bool
    {
        return $this->view($actor, $transaksi);
    }
}
