<?php

namespace App\Services;

use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderNumberService
{
    public const OPERATIONAL_TZ = 'Asia/Jakarta';

    /**
     * Menghasilkan pratinjau nomor pesanan berikutnya untuk hari ini (WIB) tanpa menulis ke database.
     */
    public function previewNextCode(string $prefix, bool $fullDate = false): string
    {
        $cleanPrefix = $this->normalizePrefix($prefix);
        $datePart = $this->dateSegment($fullDate);
        $patternPrefix = "{$cleanPrefix}-{$datePart}-";

        $nextSeq = $this->nextDailySequence('kode_transaksi', $patternPrefix);

        return $this->formatCandidate($patternPrefix, $nextSeq);
    }

    /**
     * Menghasilkan nomor pesanan / kode transaksi unik secara atomik untuk hari ini (WIB).
     */
    public function generateOrderCode(string $prefix, bool $fullDate = false): string
    {
        $cleanPrefix = $this->normalizePrefix($prefix);
        $datePart = $this->dateSegment($fullDate);
        $patternPrefix = "{$cleanPrefix}-{$datePart}-";

        return $this->generateUniqueSequentialCode(
            column: 'kode_transaksi',
            patternPrefix: $patternPrefix,
            lockKey: "order_code:{$cleanPrefix}:{$datePart}"
        );
    }

    /**
     * Menghasilkan nomor invoice unik secara atomik untuk hari ini (WIB).
     */
    public function generateInvoiceNumber(): string
    {
        $datePart = $this->dateSegment(true);
        $patternPrefix = "INV-{$datePart}-";

        return $this->generateUniqueSequentialCode(
            column: 'nomor_invoice',
            patternPrefix: $patternPrefix,
            lockKey: "invoice_num:{$datePart}"
        );
    }

    private function generateUniqueSequentialCode(string $column, string $patternPrefix, string $lockKey): string
    {
        $this->acquireTransactionLock($lockKey);

        $seq = $this->nextDailySequence($column, $patternPrefix);

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $candidate = $this->formatCandidate($patternPrefix, $seq + $attempt);
            if (! Transaksi::query()->where($column, $candidate)->exists()) {
                return $candidate;
            }
        }

        do {
            $fallback = $patternPrefix.strtoupper(Str::random(6));
        } while (Transaksi::query()->where($column, $fallback)->exists());

        return $fallback;
    }

    private function nextDailySequence(string $column, string $patternPrefix): int
    {
        $existingValues = Transaksi::query()
            ->where($column, 'LIKE', $patternPrefix.'%')
            ->pluck($column);

        $maxSeq = 0;
        $prefixLen = strlen($patternPrefix);

        foreach ($existingValues as $value) {
            if (! is_string($value) || ! str_starts_with($value, $patternPrefix)) {
                continue;
            }

            $suffix = substr($value, $prefixLen);
            if ($suffix !== '' && ctype_digit($suffix)) {
                $num = (int) $suffix;
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        return $maxSeq + 1;
    }

    private function formatCandidate(string $patternPrefix, int $seq): string
    {
        return $patternPrefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function normalizePrefix(string $prefix): string
    {
        $upper = strtoupper(trim($prefix));

        return $upper !== '' ? $upper : 'PGW';
    }

    private function dateSegment(bool $fullDate): string
    {
        return now(self::OPERATIONAL_TZ)->format($fullDate ? 'Ymd' : 'ymd');
    }

    private function acquireTransactionLock(string $lockKey): void
    {
        if (DB::connection()->getDriverName() === 'pgsql' && DB::transactionLevel() > 0) {
            DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?))', [$lockKey]);
        }
    }
}
