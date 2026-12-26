<?php

namespace App\Services;

use App\Models\CheckInOut;
use App\Models\Pengguna;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AutoCheckoutService
{
    public const SYNC_CACHE_KEY = 'auto_checkout:last_sync';

    /** @var array<int, string> */
    private const EXCLUDED_STATUSES = [
        'selesai',
        'dibatalkan',
        'kedaluwarsa',
        'no_show',
        'menunggu_pembayaran',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Jalankan sinkronisasi auto check-out dengan cooldown cache agar tidak membebani setiap HTTP request.
     */
    public function syncIfDue(int $cooldownSeconds = 30): int
    {
        if ($cooldownSeconds > 0 && ! Cache::add(self::SYNC_CACHE_KEY, true, $cooldownSeconds)) {
            return 0;
        }

        return $this->processExpiredCheckins();
    }

    /**
     * Memproses seluruh transaksi ruangan yang telah melewati waktu selesai tetapi belum di-check-out.
     */
    public function processExpiredCheckins(?Carbon $now = null): int
    {
        $nowWib = ($now ? $now->copy() : now())->timezone(AvailabilityService::OPERATIONAL_TZ);

        $candidateIds = Transaksi::query()
            ->whereNotNull('id_ruangan')
            ->where('subtotal_ruangan', '>', 0)
            ->where('waktu_selesai', '<=', $nowWib)
            ->whereNotIn('status_transaksi', self::EXCLUDED_STATUSES)
            ->where(function ($query): void {
                $query->where('status_transaksi', 'checkin')
                    ->orWhereHas('checkInOut', function ($checkInQuery): void {
                        $checkInQuery->whereNotNull('waktu_check_in')
                            ->whereNull('waktu_check_out');
                    });
            })
            ->orderBy('id_transaksi')
            ->pluck('id_transaksi');

        if ($candidateIds->isEmpty()) {
            return 0;
        }

        $processedCount = 0;

        foreach ($candidateIds as $transaksiId) {
            if ($this->checkoutSingleTransaction((int) $transaksiId, $nowWib)) {
                $processedCount++;
            }
        }

        return $processedCount;
    }

    private function checkoutSingleTransaction(int $transaksiId, Carbon $nowWib): bool
    {
        return (bool) DB::transaction(function () use ($transaksiId, $nowWib): bool {
            /** @var Transaksi|null $locked */
            $locked = Transaksi::query()
                ->where('id_transaksi', $transaksiId)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return false;
            }

            if ($locked->id_ruangan === null || (int) $locked->subtotal_ruangan <= 0) {
                return false;
            }

            $oldStatus = (string) $locked->status_transaksi;
            if (in_array($oldStatus, self::EXCLUDED_STATUSES, true)) {
                return false;
            }

            if ($locked->waktu_selesai === null || $locked->waktu_selesai->gt($nowWib)) {
                return false;
            }

            /** @var CheckInOut|null $checkInOut */
            $checkInOut = CheckInOut::query()
                ->where('id_transaksi', $locked->id_transaksi)
                ->lockForUpdate()
                ->first();

            if ($checkInOut !== null && $checkInOut->waktu_check_out !== null) {
                return false;
            }

            $hasCheckedIn = $oldStatus === 'checkin'
                || ($checkInOut !== null && $checkInOut->waktu_check_in !== null);

            if (! $hasCheckedIn) {
                return false;
            }

            $scheduledEnd = $locked->waktu_selesai->copy()->timezone(AvailabilityService::OPERATIONAL_TZ);

            if ($checkInOut !== null) {
                $checkInAt = $checkInOut->waktu_check_in->copy()->timezone(AvailabilityService::OPERATIONAL_TZ);
                $checkoutAt = $scheduledEnd->lt($checkInAt)
                    ? ($nowWib->gte($checkInAt) ? $nowWib->copy() : $checkInAt->copy())
                    : $scheduledEnd;

                $checkInOut->forceFill([
                    'waktu_check_out' => $checkoutAt,
                ])->save();
            } else {
                $checkInAt = ($locked->waktu_mulai?->copy()->timezone(AvailabilityService::OPERATIONAL_TZ))
                    ?? $nowWib->copy();

                $checkoutAt = $scheduledEnd->lt($checkInAt)
                    ? ($nowWib->gte($checkInAt) ? $nowWib->copy() : $checkInAt->copy())
                    : $scheduledEnd;

                CheckInOut::query()->create([
                    'id_transaksi' => $locked->id_transaksi,
                    'waktu_check_in' => $checkInAt,
                    'waktu_check_out' => $checkoutAt,
                    'id_kasir_check_in' => $this->resolveFallbackKasirCheckInId($locked),
                    'id_kasir_check_out' => null,
                ]);
            }

            $locked->forceFill([
                'status_transaksi' => 'selesai',
            ])->save();

            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $locked->id_transaksi,
                'status_sebelumnya' => $oldStatus,
                'status_sesudahnya' => 'selesai',
                'id_pelaku' => null,
                'alasan' => 'Auto check-out otomatis oleh sistem karena melewati waktu selesai pemesanan',
                'waktu_kejadian' => $nowWib,
            ]);

            $this->auditLogService->record(
                aksi: 'auto_checkout_ruangan',
                modul: 'manajemen_pesanan',
                pelaku: null,
                tabelTarget: 'transaksi',
                idTarget: (int) $locked->id_transaksi,
                nilaiLama: [
                    'status_transaksi' => $oldStatus,
                    'waktu_check_out' => null,
                ],
                nilaiBaru: [
                    'status_transaksi' => 'selesai',
                    'waktu_check_out' => $checkoutAt->toIso8601String(),
                    'kode_transaksi' => (string) $locked->kode_transaksi,
                    'otomatis' => true,
                ],
            );

            return true;
        });
    }

    private function resolveFallbackKasirCheckInId(Transaksi $transaksi): int
    {
        if ($transaksi->id_kasir_pencatat !== null) {
            return (int) $transaksi->id_kasir_pencatat;
        }

        $staffId = Pengguna::query()
            ->whereIn('peran', [Pengguna::PERAN_KASIR, Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER])
            ->orderBy('id_pengguna')
            ->value('id_pengguna');

        if ($staffId !== null) {
            return (int) $staffId;
        }

        return (int) $transaksi->id_pelanggan;
    }
}
