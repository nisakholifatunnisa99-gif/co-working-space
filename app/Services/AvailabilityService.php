<?php

namespace App\Services;

use App\Models\DetailTransaksiKursi;
use App\Models\JamOperasionalRuangan;
use App\Models\KursiRuangan;
use App\Models\PengaturanSistem;
use App\Models\PengecualianJadwalRuangan;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AvailabilityService
{
    public const OPERATIONAL_TZ = 'Asia/Jakarta';

    public function maxAdvanceDays(): int
    {
        $cfg = PengaturanSistem::nilai('maks_hari_booking_kedepan', ['nilai' => 30]);

        return max(1, (int) ($cfg['nilai'] ?? 30));
    }

    /**
     * Menghitung ketersediaan slot jam & denah kursi suatu ruangan pada tanggal tertentu (WIB).
     */
    public function getDailyAvailability(
        Ruangan $ruangan,
        string $dateYmd,
        ?int $startHour = null,
        int $durationHours = 1,
        bool $allowCurrentHour = false
    ): array {
        $nowWib = now(self::OPERATIONAL_TZ);
        $todayWib = $nowWib->copy()->startOfDay();
        $maxDateWib = $todayWib->copy()->addDays($this->maxAdvanceDays());

        try {
            $dateWib = Carbon::createFromFormat('Y-m-d', $dateYmd, self::OPERATIONAL_TZ)->startOfDay();
        } catch (\Throwable) {
            $dateWib = $todayWib->copy();
        }

        $outOfRange = $dateWib->lt($todayWib) || $dateWib->gt($maxDateWib);

        /** @var JamOperasionalRuangan|null $jamOps */
        $jamOps = $ruangan->jamOperasional()
            ->where('hari_dalam_minggu', $dateWib->dayOfWeek)
            ->first();

        $openHour = $jamOps ? (int) substr((string) $jamOps->jam_buka, 0, 2) : 8;
        $closeHour = $jamOps ? (int) substr((string) $jamOps->jam_tutup, 0, 2) : 22;
        $isOpen = ! $outOfRange && ($jamOps === null || (bool) $jamOps->status_buka) && $closeHour > $openHour;

        $dayStartWib = $dateWib->copy()->startOfDay();
        $dayEndWib = $dateWib->copy()->addDay()->startOfDay();

        $exceptions = PengecualianJadwalRuangan::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->where('waktu_mulai', '<', $dayEndWib->toIso8601String())
            ->where('waktu_selesai', '>', $dayStartWib->toIso8601String())
            ->get();

        // Defense-in-depth: abaikan transaksi menunggu_pembayaran yang batas_waktu_bayar <= NOW()
        $activeTransactions = $this->activeTransactionsQuery($ruangan->id_ruangan, $dayStartWib, $dayEndWib)
            ->with('detailKursi')
            ->get();

        $allSeats = $ruangan->jenis_ruangan === 'shared'
            ? $ruangan->kursi()->orderBy('kode_kursi')->get()
            : collect();

        $activeSeatIds = $allSeats->where('status_aktif', true)->pluck('id_kursi')->values();

        $timeSlots = [];
        for ($hour = $openHour; $hour < $closeHour; $hour++) {
            $slotStartWib = $dateWib->copy()->setTime($hour, 0, 0);
            $slotEndWib = $slotStartWib->copy()->addHour();

            $reserved = false;
            $reason = null;

            if (! $isOpen) {
                $reserved = true;
                $reason = $outOfRange ? 'diluar_batas_booking' : 'tutup';
            } elseif ($allowCurrentHour ? $slotEndWib->lte($nowWib) : $slotStartWib->lte($nowWib)) {
                $reserved = true;
                $reason = 'lewat';
            } elseif ($this->overlapsExceptions($exceptions, $slotStartWib, $slotEndWib)) {
                $reserved = true;
                $reason = 'maintenance';
            } else {
                $overlappingTx = $activeTransactions->filter(
                    fn (Transaksi $tx): bool => $tx->waktu_mulai->lt($slotEndWib) && $tx->waktu_selesai->gt($slotStartWib)
                );

                if ($ruangan->jenis_ruangan === 'private') {
                    if ($overlappingTx->isNotEmpty()) {
                        $reserved = true;
                        $reason = 'terpesan';
                    }
                } else {
                    if ($activeSeatIds->isEmpty()) {
                        $reserved = true;
                        $reason = 'tidak_ada_kursi';
                    } else {
                        $bookedSeatIds = $overlappingTx
                            ->flatMap(fn (Transaksi $tx) => $tx->detailKursi->pluck('id_kursi'))
                            ->unique();

                        if ($activeSeatIds->diff($bookedSeatIds)->isEmpty()) {
                            $reserved = true;
                            $reason = 'penuh';
                        }
                    }
                }
            }

            $timeSlots[] = [
                'hour' => sprintf('%02d.00', $hour),
                'value' => $hour,
                'reserved' => $reserved,
                'reason' => $reason,
            ];
        }

        // Tentukan rentang jam acuan untuk status kursi real-time
        $effectiveStartHour = $startHour;
        if ($effectiveStartHour === null) {
            $firstAvailable = collect($timeSlots)->firstWhere('reserved', false);
            $effectiveStartHour = $firstAvailable['value'] ?? $openHour;
        }
        $effectiveDuration = max(1, min(8, $durationHours));

        $rangeStartWib = $dateWib->copy()->setTime($effectiveStartHour, 0, 0);
        $rangeEndWib = $rangeStartWib->copy()->addHours($effectiveDuration);

        $bookedSeatIdsInRange = $activeTransactions
            ->filter(fn (Transaksi $tx): bool => $tx->waktu_mulai->lt($rangeEndWib) && $tx->waktu_selesai->gt($rangeStartWib))
            ->flatMap(fn (Transaksi $tx) => $tx->detailKursi->pluck('id_kursi'))
            ->unique()
            ->values()
            ->all();

        $seatZones = $this->formatSeatZones($ruangan, $allSeats, $bookedSeatIdsInRange);

        return [
            'date' => $dateWib->toDateString(),
            'min_date' => $todayWib->toDateString(),
            'max_date' => $maxDateWib->toDateString(),
            'is_open' => $isOpen,
            'open_hour' => $openHour,
            'close_hour' => $closeHour,
            'time_slots' => $timeSlots,
            'seat_zones' => $seatZones,
            'booked_seat_ids' => $bookedSeatIdsInRange,
            'effective_capacity' => $ruangan->jenis_ruangan === 'shared'
                ? $activeSeatIds->count()
                : (int) $ruangan->kapasitas,
        ];
    }

    /**
     * Validasi ketat slot & kursi di dalam DB::transaction (setelah lockForUpdate).
     *
     * @param  array<int, int>  $kursiIds
     */
    public function assertSlotAndSeatsAvailable(
        Ruangan $ruangan,
        Carbon $waktuMulaiWib,
        Carbon $waktuSelesaiWib,
        array $kursiIds,
        int $jumlahOrang,
        bool $allowCurrentHour = false
    ): void {
        $nowWib = now(self::OPERATIONAL_TZ);
        $todayWib = $nowWib->copy()->startOfDay();
        $maxDateWib = $todayWib->copy()->addDays($this->maxAdvanceDays());

        if (! $ruangan->status_aktif || $ruangan->status_persetujuan !== 'disetujui') {
            throw ValidationException::withMessages([
                'ruangan' => 'Ruangan ini sedang tidak tersedia untuk dipesan.',
            ]);
        }

        if ($waktuSelesaiWib->lte($waktuMulaiWib)) {
            throw ValidationException::withMessages([
                'hours' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            ]);
        }

        $durationHours = (int) $waktuMulaiWib->diffInHours($waktuSelesaiWib);
        if ($durationHours < 1 || $durationHours > 8 || $waktuMulaiWib->diffInMinutes($waktuSelesaiWib) % 60 !== 0) {
            throw ValidationException::withMessages([
                'duration' => 'Durasi pemesanan harus antara 1 hingga 8 jam penuh.',
            ]);
        }

        $isPastSlot = $allowCurrentHour
            ? $waktuMulaiWib->copy()->addHour()->lte($nowWib)
            : $waktuMulaiWib->lte($nowWib);

        if ($isPastSlot) {
            throw ValidationException::withMessages([
                'hours' => 'Jadwal pemesanan tidak boleh di masa lalu.',
            ]);
        }

        if ($waktuMulaiWib->copy()->startOfDay()->gt($maxDateWib)) {
            throw ValidationException::withMessages([
                'date' => "Pemesanan online maksimal {$this->maxAdvanceDays()} hari ke depan.",
            ]);
        }

        // Validasi jam operasional
        $jamOps = JamOperasionalRuangan::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->where('hari_dalam_minggu', $waktuMulaiWib->dayOfWeek)
            ->first();

        if ($jamOps !== null) {
            if (! $jamOps->status_buka) {
                throw ValidationException::withMessages([
                    'date' => 'Ruangan tutup pada hari yang dipilih.',
                ]);
            }

            $openTime = $waktuMulaiWib->copy()->setTimeFromTimeString((string) $jamOps->jam_buka);
            $closeTime = $waktuMulaiWib->copy()->setTimeFromTimeString((string) $jamOps->jam_tutup);

            if ($waktuMulaiWib->lt($openTime) || $waktuSelesaiWib->gt($closeTime)) {
                throw ValidationException::withMessages([
                    'hours' => sprintf(
                        'Jam pemesanan harus berada dalam jam operasional (%s–%s WIB).',
                        substr((string) $jamOps->jam_buka, 0, 5),
                        substr((string) $jamOps->jam_tutup, 0, 5)
                    ),
                ]);
            }
        }

        // Cek blokir maintenance/blackout/libur
        $blocked = PengecualianJadwalRuangan::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->where('waktu_mulai', '<', $waktuSelesaiWib->toIso8601String())
            ->where('waktu_selesai', '>', $waktuMulaiWib->toIso8601String())
            ->exists();

        if ($blocked) {
            throw new ConflictHttpException('Slot jadwal yang dipilih sedang diblokir untuk maintenance atau hari libur.');
        }

        if ($ruangan->jenis_ruangan === 'private') {
            if ($jumlahOrang < 1 || $jumlahOrang > (int) $ruangan->kapasitas) {
                throw ValidationException::withMessages([
                    'participants' => "Jumlah peserta untuk ruangan ini harus antara 1 hingga {$ruangan->kapasitas} orang.",
                ]);
            }

            $hasConflict = $this->activeTransactionsQuery($ruangan->id_ruangan, $waktuMulaiWib, $waktuSelesaiWib)->exists();
            if ($hasConflict) {
                throw new ConflictHttpException('Ruangan private sudah dipesan pada rentang jam tersebut. Silakan pilih jam lain.');
            }

            return;
        }

        // Ruangan shared: wajib memilih kursi aktif milik ruangan ini
        $uniqueKursiIds = array_values(array_unique(array_map('intval', $kursiIds)));
        if (count($uniqueKursiIds) === 0) {
            throw ValidationException::withMessages([
                'seat_ids' => 'Silakan pilih minimal 1 kursi pada denah ruangan shared.',
            ]);
        }

        $validSeats = KursiRuangan::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->whereIn('id_kursi', $uniqueKursiIds)
            ->where('status_aktif', true)
            ->lockForUpdate()
            ->get();

        if ($validSeats->count() !== count($uniqueKursiIds)) {
            throw ValidationException::withMessages([
                'seat_ids' => 'Satu atau lebih kursi yang dipilih tidak valid, bukan milik ruangan ini, atau sedang dinonaktifkan.',
            ]);
        }

        $overlappingTxIds = $this->activeTransactionsQuery($ruangan->id_ruangan, $waktuMulaiWib, $waktuSelesaiWib)
            ->pluck('id_transaksi');

        if ($overlappingTxIds->isNotEmpty()) {
            $conflictedSeatCodes = DetailTransaksiKursi::query()
                ->whereIn('id_transaksi', $overlappingTxIds)
                ->whereIn('id_kursi', $uniqueKursiIds)
                ->with('kursi')
                ->get()
                ->map(fn (DetailTransaksiKursi $row): string => $row->kursi?->kode_kursi ?? '#'.$row->id_kursi)
                ->unique()
                ->implode(', ');

            if ($conflictedSeatCodes !== '') {
                throw new ConflictHttpException("Kursi {$conflictedSeatCodes} sudah dipesan pada jadwal tersebut. Silakan pilih kursi lain.");
            }
        }
    }

    private function activeTransactionsQuery(int $ruanganId, Carbon $start, Carbon $end)
    {
        return Transaksi::query()
            ->where('id_ruangan', $ruanganId)
            ->where('subtotal_ruangan', '>', 0)
            ->where('waktu_mulai', '<', $end->toIso8601String())
            ->where('waktu_selesai', '>', $start->toIso8601String())
            ->where(function ($query): void {
                $query->whereIn('status_transaksi', ['terkonfirmasi', 'checkin'])
                    ->orWhere(function ($holdQuery): void {
                        $holdQuery->where('status_transaksi', 'menunggu_pembayaran')
                            ->where('batas_waktu_bayar', '>', now(self::OPERATIONAL_TZ)->toIso8601String());
                    });
            });
    }

    private function overlapsExceptions(Collection $exceptions, Carbon $start, Carbon $end): bool
    {
        return $exceptions->contains(
            fn (PengecualianJadwalRuangan $exc): bool => $exc->waktu_mulai->lt($end) && $exc->waktu_selesai->gt($start)
        );
    }

    /**
     * @param  Collection<int, KursiRuangan>  $allSeats
     * @param  array<int, int>  $bookedSeatIds
     */
    private function formatSeatZones(Ruangan $ruangan, Collection $allSeats, array $bookedSeatIds): array
    {
        if ($ruangan->jenis_ruangan !== 'shared' || $allSeats->isEmpty()) {
            return [];
        }

        $bookedLookup = array_flip($bookedSeatIds);

        return $allSeats
            ->groupBy(fn (KursiRuangan $seat): string => $seat->zona_meja ?: 'MEJA ZONA A')
            ->map(function (Collection $seats, string $zoneTitle) use ($bookedLookup): array {
                $mapped = $seats->values()->map(function (KursiRuangan $seat) use ($bookedLookup): array {
                    $isDisabled = ! (bool) $seat->status_aktif;
                    $isBooked = $isDisabled || isset($bookedLookup[$seat->id_kursi]);

                    return [
                        'id' => (int) $seat->id_kursi,
                        'code' => $seat->kode_kursi,
                        'booked' => $isBooked,
                        'status' => $isDisabled ? 'rusak' : ($isBooked ? 'terpesan' : 'tersedia'),
                    ];
                });

                $half = (int) ceil($mapped->count() / 2);

                return [
                    'title' => $zoneTitle,
                    'desk' => Str::title(Str::lower(str_replace('MEJA ', 'Meja Kerja ', $zoneTitle))),
                    'top' => $mapped->slice(0, $half)->values()->all(),
                    'bottom' => $mapped->slice($half)->values()->all(),
                ];
            })
            ->values()
            ->all();
    }
}
