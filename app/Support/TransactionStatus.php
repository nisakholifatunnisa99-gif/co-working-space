<?php

namespace App\Support;

use App\Models\DetailTransaksiMenu;
use App\Models\Transaksi;

final class TransactionStatus
{
    public const KEY_WAITING_PAYMENT = 'menunggu_pembayaran';
    public const KEY_BOOKED = 'booked';
    public const KEY_CHECK_IN = 'check_in';
    public const KEY_PREPARING = 'disiapkan';
    public const KEY_CHECK_OUT = 'check_out';
    public const KEY_NO_SHOW = 'no_show';
    public const KEY_SERVED = 'telah_disajikan';
    public const KEY_CANCELLED = 'dibatalkan';
    public const KEY_EXPIRED = 'kedaluwarsa';

    public const FILTER_ALL = 'semua';
    public const FILTER_COMPLETED = 'selesai';

    public const LABEL_WAITING_PAYMENT = 'Menunggu Pembayaran';
    public const LABEL_BOOKED = 'Booked';
    public const LABEL_CHECK_IN = 'Check-in';
    public const LABEL_PREPARING = 'Disiapkan';
    public const LABEL_CHECK_OUT = 'Selesai (Check-out)';
    public const LABEL_NO_SHOW = 'Selesai (No Show)';
    public const LABEL_SERVED = 'Selesai (Telah Disajikan)';
    public const LABEL_CANCELLED = 'Dibatalkan';
    public const LABEL_EXPIRED = 'Kedaluwarsa';

    public static function isMenuOnly(Transaksi $trx): bool
    {
        $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];

        return ($snapshot['tipe_pesanan'] ?? null) === 'menu'
            || ((int) $trx->subtotal_ruangan === 0 && (int) $trx->subtotal_menu > 0);
    }

    /**
     * Resolve status transaksi terpadu untuk seluruh halaman, filter, struk, dan ekspor.
     *
     * Alur Ruangan: Menunggu Pembayaran -> Booked -> Check-in -> Selesai (Check-out) / Selesai (No Show)
     * Alur Makanan: Menunggu Pembayaran -> Disiapkan -> Selesai (Telah Disajikan)
     *
     * @return array{
     *     key: string,
     *     label: string,
     *     sub_label: ?string,
     *     is_menu_only: bool,
     *     is_completed: bool,
     *     is_waiting: bool,
     *     is_active: bool,
     *     is_canceled: bool,
     *     is_paid_status: bool,
     *     group: string,
     *     badge_class: string,
     *     text_class: string,
     *     bg_class: string,
     *     pdf_pill_class: string,
     *     excel_style: int,
     *     dashboard_badge: string
     * }
     */
    public static function resolve(Transaksi $trx): array
    {
        $isMenuOnly = self::isMenuOnly($trx);
        $rawStatus = (string) $trx->status_transaksi;

        $isHoldExpired = $rawStatus === 'menunggu_pembayaran'
            && $trx->batas_waktu_bayar !== null
            && $trx->batas_waktu_bayar->lte(now());

        if ($isHoldExpired || $rawStatus === 'kedaluwarsa') {
            return self::meta(self::KEY_EXPIRED, $isMenuOnly, $rawStatus);
        }

        if ($rawStatus === 'menunggu_pembayaran') {
            return self::meta(self::KEY_WAITING_PAYMENT, $isMenuOnly, $rawStatus);
        }

        if ($rawStatus === 'dibatalkan') {
            return self::meta(self::KEY_CANCELLED, $isMenuOnly, $rawStatus);
        }

        if ($rawStatus === 'no_show') {
            return self::meta(self::KEY_NO_SHOW, $isMenuOnly, $rawStatus);
        }

        if (! $isMenuOnly && ((int) $trx->subtotal_ruangan > 0 || $trx->id_ruangan !== null)) {
            $checkInOut = $trx->relationLoaded('checkInOut') ? $trx->checkInOut : $trx->checkInOut()->first();

            if ($checkInOut?->waktu_check_out !== null || $rawStatus === 'selesai') {
                return self::meta(self::KEY_CHECK_OUT, false, $rawStatus);
            }

            if ($checkInOut?->waktu_check_in !== null || $rawStatus === 'checkin') {
                return self::meta(self::KEY_CHECK_IN, false, $rawStatus);
            }

            return self::meta(self::KEY_BOOKED, false, $rawStatus);
        }

        $detailMenu = $trx->relationLoaded('detailMenu') ? $trx->detailMenu : $trx->detailMenu()->get();
        if ($detailMenu->isNotEmpty()) {
            $hasPreparing = $detailMenu->contains(
                static fn (DetailTransaksiMenu $dm): bool => in_array((string) $dm->status_penyajian, ['menunggu', 'diproses'], true)
            );

            return self::meta($hasPreparing ? self::KEY_PREPARING : self::KEY_SERVED, true, $rawStatus);
        }

        return self::meta(
            $rawStatus === 'selesai' ? self::KEY_SERVED : self::KEY_PREPARING,
            true,
            $rawStatus
        );
    }

    /**
     * Resolve khusus untuk tab status kedatangan tamu ruangan di halaman perubahan status kasir.
     *
     * @return array{
     *     key: string,
     *     label: string,
     *     sub_label: ?string,
     *     is_completed: bool,
     *     badge_class: string
     * }
     */
    public static function resolveRoomVisit(Transaksi $trx): array
    {
        $rawStatus = (string) $trx->status_transaksi;
        $checkInOut = $trx->relationLoaded('checkInOut') ? $trx->checkInOut : $trx->checkInOut()->first();

        $key = match (true) {
            $rawStatus === 'no_show' => self::KEY_NO_SHOW,
            $checkInOut?->waktu_check_out !== null || $rawStatus === 'selesai' => self::KEY_CHECK_OUT,
            $checkInOut?->waktu_check_in !== null || $rawStatus === 'checkin' => self::KEY_CHECK_IN,
            default => self::KEY_BOOKED,
        };

        $resolved = self::meta($key, false, $rawStatus);

        return [
            'key' => $resolved['key'],
            'label' => $resolved['label'],
            'sub_label' => $resolved['sub_label'],
            'is_completed' => $resolved['is_completed'],
            'badge_class' => $resolved['badge_class'],
        ];
    }

    /**
     * Daftar opsi filter status standar yang digunakan di seluruh halaman riwayat transaksi / pesanan.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function filterOptions(): array
    {
        return [
            ['value' => self::FILTER_ALL, 'label' => 'Semua Status'],
            ['value' => self::KEY_WAITING_PAYMENT, 'label' => self::LABEL_WAITING_PAYMENT],
            ['value' => self::KEY_BOOKED, 'label' => self::LABEL_BOOKED],
            ['value' => self::KEY_CHECK_IN, 'label' => self::LABEL_CHECK_IN],
            ['value' => self::KEY_PREPARING, 'label' => self::LABEL_PREPARING],
            ['value' => self::FILTER_COMPLETED, 'label' => 'Selesai (Semua)'],
            ['value' => self::KEY_CHECK_OUT, 'label' => self::LABEL_CHECK_OUT],
            ['value' => self::KEY_NO_SHOW, 'label' => self::LABEL_NO_SHOW],
            ['value' => self::KEY_SERVED, 'label' => self::LABEL_SERVED],
            ['value' => self::KEY_CANCELLED, 'label' => self::LABEL_CANCELLED],
            ['value' => self::KEY_EXPIRED, 'label' => self::LABEL_EXPIRED],
        ];
    }

    /**
     * Nilai query filter status yang diizinkan (termasuk alias kompatibilitas lama).
     *
     * @return list<string>
     */
    public static function allowedFilterValues(): array
    {
        return [
            self::FILTER_ALL,
            'all',
            self::KEY_WAITING_PAYMENT,
            self::KEY_BOOKED,
            self::KEY_CHECK_IN,
            self::KEY_PREPARING,
            self::FILTER_COMPLETED,
            self::KEY_CHECK_OUT,
            self::KEY_NO_SHOW,
            self::KEY_SERVED,
            self::KEY_CANCELLED,
            self::KEY_EXPIRED,
            // Alias kompatibilitas lama
            'terkonfirmasi',
            'checkin',
        ];
    }

    public static function labelForFilter(string $filter): string
    {
        return match ($filter) {
            self::FILTER_ALL, 'all', '' => 'Semua Status',
            self::KEY_WAITING_PAYMENT => self::LABEL_WAITING_PAYMENT,
            self::KEY_BOOKED => self::LABEL_BOOKED,
            self::KEY_CHECK_IN, 'checkin' => self::LABEL_CHECK_IN,
            self::KEY_PREPARING => self::LABEL_PREPARING,
            self::FILTER_COMPLETED => 'Selesai (Semua)',
            self::KEY_CHECK_OUT => self::LABEL_CHECK_OUT,
            self::KEY_NO_SHOW => self::LABEL_NO_SHOW,
            self::KEY_SERVED => self::LABEL_SERVED,
            self::KEY_CANCELLED => self::LABEL_CANCELLED,
            self::KEY_EXPIRED => self::LABEL_EXPIRED,
            'terkonfirmasi' => 'Booked / Disiapkan',
            default => ucfirst(str_replace('_', ' ', $filter)),
        };
    }

    public static function matchesFilter(string $resolvedKey, string $filter): bool
    {
        $normalized = strtolower(trim($filter));
        if ($normalized === '' || $normalized === self::FILTER_ALL || $normalized === 'all') {
            return true;
        }

        return match ($normalized) {
            self::FILTER_COMPLETED => in_array($resolvedKey, [self::KEY_CHECK_OUT, self::KEY_NO_SHOW, self::KEY_SERVED], true),
            'terkonfirmasi' => in_array($resolvedKey, [self::KEY_BOOKED, self::KEY_PREPARING], true),
            'checkin' => $resolvedKey === self::KEY_CHECK_IN,
            default => $resolvedKey === $normalized,
        };
    }

    /**
     * @return array{
     *     key: string,
     *     label: string,
     *     sub_label: ?string,
     *     is_menu_only: bool,
     *     is_completed: bool,
     *     is_waiting: bool,
     *     is_active: bool,
     *     is_canceled: bool,
     *     is_paid_status: bool,
     *     group: string,
     *     badge_class: string,
     *     text_class: string,
     *     bg_class: string,
     *     pdf_pill_class: string,
     *     excel_style: int,
     *     dashboard_badge: string
     * }
     */
    private static function meta(string $key, bool $isMenuOnly, string $rawStatus): array
    {
        $isPaidRaw = in_array($rawStatus, ['terkonfirmasi', 'checkin', 'selesai'], true);

        return match ($key) {
            self::KEY_WAITING_PAYMENT => [
                'key' => self::KEY_WAITING_PAYMENT,
                'label' => self::LABEL_WAITING_PAYMENT,
                'sub_label' => null,
                'is_menu_only' => $isMenuOnly,
                'is_completed' => false,
                'is_waiting' => true,
                'is_active' => false,
                'is_canceled' => false,
                'is_paid_status' => false,
                'group' => 'waiting',
                'badge_class' => 'bg-amber-100 text-amber-800',
                'text_class' => 'text-amber-800',
                'bg_class' => 'bg-amber-100',
                'pdf_pill_class' => 'status-pending',
                'excel_style' => 15,
                'dashboard_badge' => 'active',
            ],
            self::KEY_BOOKED => [
                'key' => self::KEY_BOOKED,
                'label' => self::LABEL_BOOKED,
                'sub_label' => null,
                'is_menu_only' => false,
                'is_completed' => false,
                'is_waiting' => false,
                'is_active' => true,
                'is_canceled' => false,
                'is_paid_status' => $isPaidRaw,
                'group' => 'active',
                'badge_class' => 'bg-[#94DD22]/40 text-[#1B3800]',
                'text_class' => 'text-[#1B3800]',
                'bg_class' => 'bg-[#94DD22]/40',
                'pdf_pill_class' => 'status-paid',
                'excel_style' => 14,
                'dashboard_badge' => 'active',
            ],
            self::KEY_CHECK_IN => [
                'key' => self::KEY_CHECK_IN,
                'label' => self::LABEL_CHECK_IN,
                'sub_label' => null,
                'is_menu_only' => false,
                'is_completed' => false,
                'is_waiting' => false,
                'is_active' => true,
                'is_canceled' => false,
                'is_paid_status' => $isPaidRaw,
                'group' => 'active',
                'badge_class' => 'bg-emerald-100 text-emerald-800',
                'text_class' => 'text-emerald-800',
                'bg_class' => 'bg-emerald-100',
                'pdf_pill_class' => 'status-paid',
                'excel_style' => 14,
                'dashboard_badge' => 'active',
            ],
            self::KEY_PREPARING => [
                'key' => self::KEY_PREPARING,
                'label' => self::LABEL_PREPARING,
                'sub_label' => null,
                'is_menu_only' => true,
                'is_completed' => false,
                'is_waiting' => false,
                'is_active' => true,
                'is_canceled' => false,
                'is_paid_status' => $isPaidRaw,
                'group' => 'active',
                'badge_class' => 'bg-orange-100 text-orange-700',
                'text_class' => 'text-orange-700',
                'bg_class' => 'bg-orange-100',
                'pdf_pill_class' => 'status-pending',
                'excel_style' => 15,
                'dashboard_badge' => 'active',
            ],
            self::KEY_CHECK_OUT => [
                'key' => self::KEY_CHECK_OUT,
                'label' => self::LABEL_CHECK_OUT,
                'sub_label' => 'Check-out',
                'is_menu_only' => false,
                'is_completed' => true,
                'is_waiting' => false,
                'is_active' => false,
                'is_canceled' => false,
                'is_paid_status' => $isPaidRaw,
                'group' => 'completed',
                'badge_class' => 'bg-[#D7F59E] text-[#1B3800]',
                'text_class' => 'text-emerald-800',
                'bg_class' => 'bg-[#D7F59E]',
                'pdf_pill_class' => 'status-paid',
                'excel_style' => 14,
                'dashboard_badge' => 'done',
            ],
            self::KEY_NO_SHOW => [
                'key' => self::KEY_NO_SHOW,
                'label' => self::LABEL_NO_SHOW,
                'sub_label' => 'No Show',
                'is_menu_only' => false,
                'is_completed' => true,
                'is_waiting' => false,
                'is_active' => false,
                'is_canceled' => false,
                'is_paid_status' => false,
                'group' => 'completed',
                'badge_class' => 'bg-red-100 text-red-700',
                'text_class' => 'text-red-700',
                'bg_class' => 'bg-red-100',
                'pdf_pill_class' => 'status-cancelled',
                'excel_style' => 16,
                'dashboard_badge' => 'canceled',
            ],
            self::KEY_SERVED => [
                'key' => self::KEY_SERVED,
                'label' => self::LABEL_SERVED,
                'sub_label' => 'Telah Disajikan',
                'is_menu_only' => true,
                'is_completed' => true,
                'is_waiting' => false,
                'is_active' => false,
                'is_canceled' => false,
                'is_paid_status' => $isPaidRaw,
                'group' => 'completed',
                'badge_class' => 'bg-[#D7F59E] text-[#1B3800]',
                'text_class' => 'text-emerald-800',
                'bg_class' => 'bg-[#D7F59E]',
                'pdf_pill_class' => 'status-paid',
                'excel_style' => 14,
                'dashboard_badge' => 'done',
            ],
            self::KEY_CANCELLED => [
                'key' => self::KEY_CANCELLED,
                'label' => self::LABEL_CANCELLED,
                'sub_label' => null,
                'is_menu_only' => $isMenuOnly,
                'is_completed' => false,
                'is_waiting' => false,
                'is_active' => false,
                'is_canceled' => true,
                'is_paid_status' => false,
                'group' => 'canceled',
                'badge_class' => 'bg-red-100 text-red-700',
                'text_class' => 'text-red-700',
                'bg_class' => 'bg-red-100',
                'pdf_pill_class' => 'status-cancelled',
                'excel_style' => 16,
                'dashboard_badge' => 'canceled',
            ],
            default => [
                'key' => self::KEY_EXPIRED,
                'label' => self::LABEL_EXPIRED,
                'sub_label' => null,
                'is_menu_only' => $isMenuOnly,
                'is_completed' => false,
                'is_waiting' => false,
                'is_active' => false,
                'is_canceled' => true,
                'is_paid_status' => false,
                'group' => 'canceled',
                'badge_class' => 'bg-slate-200/80 text-slate-600',
                'text_class' => 'text-slate-600',
                'bg_class' => 'bg-slate-200/80',
                'pdf_pill_class' => 'status-cancelled',
                'excel_style' => 16,
                'dashboard_badge' => 'canceled',
            ],
        };
    }
}
