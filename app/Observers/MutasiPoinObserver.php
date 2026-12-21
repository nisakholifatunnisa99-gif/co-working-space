<?php

namespace App\Observers;

use App\Mail\PointMutationMail;
use App\Models\MutasiPoin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MutasiPoinObserver
{
    public function created(MutasiPoin $mutasi): void
    {
        if ((int) $mutasi->perubahan_poin === 0) {
            return;
        }

        DB::afterCommit(function () use ($mutasi): void {
            try {
                $mutasi->loadMissing(['poin.pengguna', 'transaksi']);

                $poin = $mutasi->poin?->fresh();
                if ($poin === null) {
                    return;
                }

                $pengguna = $poin->pengguna ?? $mutasi->poin?->pengguna;
                if ($pengguna === null || $pengguna->isWalkinSystemAccount()) {
                    return;
                }

                $email = trim((string) $pengguna->email);
                if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    return;
                }

                $delta = (int) $mutasi->perubahan_poin;
                if ($delta === 0) {
                    return;
                }

                $subsequentDelta = (int) MutasiPoin::query()
                    ->where('id_poin', $poin->id_poin)
                    ->where('id_mutasi', '>', $mutasi->id_mutasi)
                    ->sum('perubahan_poin');

                $saldoSesudah = max(0, (int) $poin->total_poin - $subsequentDelta);
                $saldoSebelum = max(0, $saldoSesudah - $delta);
                $transaksi = $mutasi->transaksi;

                Mail::to($email)->send(new PointMutationMail(
                    mutasi: $mutasi,
                    pengguna: $pengguna,
                    saldoSebelum: $saldoSebelum,
                    saldoSesudah: $saldoSesudah,
                    kodeTransaksi: $transaksi?->kode_transaksi,
                    nomorInvoice: $transaksi?->nomor_invoice,
                ));
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim email notifikasi mutasi poin.', [
                    'id_mutasi' => $mutasi->id_mutasi,
                    'id_poin' => $mutasi->id_poin,
                    'id_transaksi' => $mutasi->id_transaksi,
                    'perubahan_poin' => $mutasi->perubahan_poin,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }
}
