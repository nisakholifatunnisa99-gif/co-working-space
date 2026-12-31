<?php

namespace Tests\Feature\Kasir;

use App\Models\CheckInOut;
use App\Models\LogAudit;
use App\Models\Pengguna;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\AutoCheckoutService;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AutoCheckoutExpiredBookingsTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): Pengguna
    {
        return Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
    }

    private function pelanggan(): Pengguna
    {
        return Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
    }

    private function owner(): Pengguna
    {
        return Pengguna::query()->where('email', 'owner@pangrangoweb.id')->firstOrFail();
    }

    private function createRoomTransaction(
        Pengguna $pelanggan,
        Pengguna $kasir,
        Ruangan $ruangan,
        Carbon $waktuMulai,
        Carbon $waktuSelesai,
        string $status,
        string $kode,
        int $subtotalRuangan = 150000
    ): Transaksi {
        return Transaksi::query()->create([
            'kode_transaksi' => $kode,
            'nomor_invoice' => 'INV-'.$kode,
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_kasir_pencatat' => $kasir->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'walkin',
            'nama_tamu' => $pelanggan->nama,
            'no_hp_tamu' => $pelanggan->no_hp,
            'email_tamu' => $pelanggan->email,
            'waktu_mulai' => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
            'jumlah_orang' => 2,
            'subtotal_ruangan' => $subtotalRuangan,
            'subtotal_menu' => $subtotalRuangan === 0 ? 35000 : 0,
            'poin_digunakan' => 0,
            'nilai_diskon_poin' => 0,
            'pajak' => 0,
            'poin_didapatkan' => 0,
            'total_bayar' => $subtotalRuangan > 0 ? $subtotalRuangan : 35000,
            'snapshot_harga' => [
                'tipe_pesanan' => $subtotalRuangan > 0 ? 'ruangan' : 'menu',
            ],
            'status_transaksi' => $status,
            'batas_waktu_bayar' => $status === 'menunggu_pembayaran' ? $waktuMulai->copy()->addMinutes(15) : null,
            'jumlah_reschedule' => 0,
            'waktu_setuju_snk' => $waktuMulai->copy()->subMinutes(10),
        ]);
    }

    public function test_expired_checked_in_booking_auto_checkouts_and_displays_checkout_on_kasir_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        Cache::forget(AutoCheckoutService::SYNC_CACHE_KEY);

        $now = Carbon::create(2026, 12, 20, 14, 0, 0, AvailabilityService::OPERATIONAL_TZ);
        Carbon::setTestNow($now);

        try {
            $kasir = $this->kasir();
            $pelanggan = $this->pelanggan();
            $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

            $start = $now->copy()->subHours(3);
            $end = $now->copy()->subHour();

            $trx = $this->createRoomTransaction(
                pelanggan: $pelanggan,
                kasir: $kasir,
                ruangan: $ruangan,
                waktuMulai: $start,
                waktuSelesai: $end,
                status: 'checkin',
                kode: 'AUTO-EXP-001',
            );

            CheckInOut::query()->create([
                'id_transaksi' => $trx->id_transaksi,
                'waktu_check_in' => $start->copy()->addMinutes(5),
                'waktu_check_out' => null,
                'id_kasir_check_in' => $kasir->id_pengguna,
                'id_kasir_check_out' => null,
            ]);

            $response = $this->actingAs($kasir)
                ->get(route('kasir.status', ['tab' => 'ruangan']))
                ->assertOk()
                ->assertSee($trx->kode_transaksi)
                ->assertViewHas('roomOrders', function (array $roomOrders) use ($trx): bool {
                    foreach ($roomOrders as $order) {
                        if (($order['code'] ?? null) === $trx->kode_transaksi) {
                            return ($order['status'] ?? null) === 'Selesai (Check-out)'
                                && ($order['status_key'] ?? null) === 'check_out'
                                && ($order['checkout_time'] ?? null) === '13:00 WIB';
                        }
                    }

                    return false;
                });

            $response->assertSee('Check-out');

            $trx->refresh();
            $checkInOut = CheckInOut::query()->where('id_transaksi', $trx->id_transaksi)->firstOrFail();

            $this->assertSame('selesai', $trx->status_transaksi);
            $this->assertNotNull($checkInOut->waktu_check_out);
            $this->assertTrue(
                $checkInOut->waktu_check_out->copy()->timezone(AvailabilityService::OPERATIONAL_TZ)->equalTo($end)
            );
            $this->assertNull($checkInOut->id_kasir_check_out);

            $this->assertTrue(
                RiwayatStatusTransaksi::query()
                    ->where('id_transaksi', $trx->id_transaksi)
                    ->where('status_sebelumnya', 'checkin')
                    ->where('status_sesudahnya', 'selesai')
                    ->exists()
            );

            $this->assertTrue(
                LogAudit::query()
                    ->where('aksi', 'auto_checkout_ruangan')
                    ->where('modul', 'manajemen_pesanan')
                    ->where('tabel_target', 'transaksi')
                    ->where('id_target', $trx->id_transaksi)
                    ->exists()
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_active_checked_in_booking_not_past_waktu_selesai_remains_checkin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $now = Carbon::create(2026, 12, 20, 11, 30, 0, AvailabilityService::OPERATIONAL_TZ);
        Carbon::setTestNow($now);

        try {
            $kasir = $this->kasir();
            $pelanggan = $this->pelanggan();
            $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

            $start = $now->copy()->subMinutes(30);
            $end = $now->copy()->addMinutes(90);

            $trx = $this->createRoomTransaction(
                pelanggan: $pelanggan,
                kasir: $kasir,
                ruangan: $ruangan,
                waktuMulai: $start,
                waktuSelesai: $end,
                status: 'checkin',
                kode: 'AUTO-ACT-001',
            );

            CheckInOut::query()->create([
                'id_transaksi' => $trx->id_transaksi,
                'waktu_check_in' => $start,
                'waktu_check_out' => null,
                'id_kasir_check_in' => $kasir->id_pengguna,
                'id_kasir_check_out' => null,
            ]);

            $processed = app(AutoCheckoutService::class)->processExpiredCheckins($now);

            $this->assertSame(0, $processed);
            $this->assertSame('checkin', $trx->fresh()->status_transaksi);
            $this->assertNull(
                CheckInOut::query()->where('id_transaksi', $trx->id_transaksi)->value('waktu_check_out')
            );
            $this->assertFalse(
                LogAudit::query()
                    ->where('aksi', 'auto_checkout_ruangan')
                    ->where('id_target', $trx->id_transaksi)
                    ->exists()
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_non_eligible_bookings_are_never_altered_by_auto_checkout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $now = Carbon::create(2026, 12, 20, 16, 0, 0, AvailabilityService::OPERATIONAL_TZ);
        Carbon::setTestNow($now);

        try {
            $kasir = $this->kasir();
            $pelanggan = $this->pelanggan();
            $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

            $start = $now->copy()->subHours(4);
            $end = $now->copy()->subHours(2);

            // 1. Already checked out (selesai)
            $alreadyDone = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'selesai', 'AUTO-DONE-001');
            $originalCheckout = $end->copy()->subMinutes(15);
            CheckInOut::query()->create([
                'id_transaksi' => $alreadyDone->id_transaksi,
                'waktu_check_in' => $start,
                'waktu_check_out' => $originalCheckout,
                'id_kasir_check_in' => $kasir->id_pengguna,
                'id_kasir_check_out' => $kasir->id_pengguna,
            ]);

            // 2. Cancelled
            $cancelled = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'dibatalkan', 'AUTO-CAN-001');

            // 3. Unpaid
            $unpaid = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'menunggu_pembayaran', 'AUTO-UNP-001');

            // 4. Expired
            $expired = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'kedaluwarsa', 'AUTO-KED-001');

            // 5. No show
            $noShow = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'no_show', 'AUTO-NS-001');

            // 6. Confirmed but never checked in (no check_in_out row)
            $confirmedNotCheckedIn = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'terkonfirmasi', 'AUTO-CNF-001');

            // 7. Menu-only order (subtotal_ruangan = 0)
            $menuOnly = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'terkonfirmasi', 'AUTO-MNU-001', 0);

            $processed = app(AutoCheckoutService::class)->processExpiredCheckins($now);

            $this->assertSame(0, $processed);
            $this->assertSame('selesai', $alreadyDone->fresh()->status_transaksi);
            $this->assertTrue(
                CheckInOut::query()
                    ->where('id_transaksi', $alreadyDone->id_transaksi)
                    ->firstOrFail()
                    ->waktu_check_out
                    ->copy()
                    ->timezone(AvailabilityService::OPERATIONAL_TZ)
                    ->equalTo($originalCheckout)
            );
            $this->assertSame('dibatalkan', $cancelled->fresh()->status_transaksi);
            $this->assertSame('menunggu_pembayaran', $unpaid->fresh()->status_transaksi);
            $this->assertSame('kedaluwarsa', $expired->fresh()->status_transaksi);
            $this->assertSame('no_show', $noShow->fresh()->status_transaksi);
            $this->assertSame('terkonfirmasi', $confirmedNotCheckedIn->fresh()->status_transaksi);
            $this->assertSame('terkonfirmasi', $menuOnly->fresh()->status_transaksi);
            $this->assertSame(0, LogAudit::query()->where('aksi', 'auto_checkout_ruangan')->count());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_edge_cases_confirmed_with_open_checkin_and_late_checkin_and_missing_checkin_row(): void
    {
        $this->seed(DatabaseSeeder::class);

        $now = Carbon::create(2026, 12, 20, 17, 0, 0, AvailabilityService::OPERATIONAL_TZ);
        Carbon::setTestNow($now);

        try {
            $kasir = $this->kasir();
            $pelanggan = $this->pelanggan();
            $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

            $start = $now->copy()->subHours(4);
            $end = $now->copy()->subHours(2);

            // Edge case A: status 'terkonfirmasi' with open check_in_out row
            $confirmedWithCheckin = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'terkonfirmasi', 'AUTO-EDGE-A');
            CheckInOut::query()->create([
                'id_transaksi' => $confirmedWithCheckin->id_transaksi,
                'waktu_check_in' => $start->copy()->addMinutes(10),
                'waktu_check_out' => null,
                'id_kasir_check_in' => $kasir->id_pengguna,
                'id_kasir_check_out' => null,
            ]);

            // Edge case B: check-in recorded AFTER waktu_selesai -> waktu_check_out falls back to $now
            $lateCheckinTrx = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'checkin', 'AUTO-EDGE-B');
            CheckInOut::query()->create([
                'id_transaksi' => $lateCheckinTrx->id_transaksi,
                'waktu_check_in' => $end->copy()->addMinutes(30),
                'waktu_check_out' => null,
                'id_kasir_check_in' => $kasir->id_pengguna,
                'id_kasir_check_out' => null,
            ]);

            // Edge case C: status 'checkin' without check_in_out row -> creates check_in_out cleanly
            $missingRowTrx = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'checkin', 'AUTO-EDGE-C');

            $processed = app(AutoCheckoutService::class)->processExpiredCheckins($now);

            $this->assertSame(3, $processed);

            $this->assertSame('selesai', $confirmedWithCheckin->fresh()->status_transaksi);
            $this->assertTrue(
                CheckInOut::query()
                    ->where('id_transaksi', $confirmedWithCheckin->id_transaksi)
                    ->firstOrFail()
                    ->waktu_check_out
                    ->copy()
                    ->timezone(AvailabilityService::OPERATIONAL_TZ)
                    ->equalTo($end)
            );

            $this->assertSame('selesai', $lateCheckinTrx->fresh()->status_transaksi);
            $this->assertTrue(
                CheckInOut::query()
                    ->where('id_transaksi', $lateCheckinTrx->id_transaksi)
                    ->firstOrFail()
                    ->waktu_check_out
                    ->copy()
                    ->timezone(AvailabilityService::OPERATIONAL_TZ)
                    ->equalTo($now)
            );

            $this->assertSame('selesai', $missingRowTrx->fresh()->status_transaksi);
            $createdRow = CheckInOut::query()->where('id_transaksi', $missingRowTrx->id_transaksi)->first();
            $this->assertNotNull($createdRow);
            $this->assertNotNull($createdRow->waktu_check_in);
            $this->assertNotNull($createdRow->waktu_check_out);
            $this->assertSame((int) $kasir->id_pengguna, (int) $createdRow->id_kasir_check_in);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_artisan_command_bookings_auto_checkout_succeeds_and_updates_expired_bookings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $now = Carbon::create(2026, 12, 20, 15, 0, 0, AvailabilityService::OPERATIONAL_TZ);
        Carbon::setTestNow($now);

        try {
            $kasir = $this->kasir();
            $pelanggan = $this->pelanggan();
            $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

            $start = $now->copy()->subHours(3);
            $end = $now->copy()->subHour();

            $trx = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'checkin', 'AUTO-CMD-001');
            CheckInOut::query()->create([
                'id_transaksi' => $trx->id_transaksi,
                'waktu_check_in' => $start,
                'waktu_check_out' => null,
                'id_kasir_check_in' => $kasir->id_pengguna,
                'id_kasir_check_out' => null,
            ]);

            // Ensure command runs unconditionally even when syncIfDue cache key is already warm
            Cache::put(AutoCheckoutService::SYNC_CACHE_KEY, true, 60);

            $this->artisan('bookings:auto-checkout')
                ->expectsOutput('Auto check-out selesai: 1 transaksi ruangan diperbarui.')
                ->assertExitCode(0);

            $this->assertSame('selesai', $trx->fresh()->status_transaksi);
            $this->assertNotNull(
                CheckInOut::query()->where('id_transaksi', $trx->id_transaksi)->value('waktu_check_out')
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_sync_if_due_triggers_on_customer_and_owner_views_and_respects_cache_cooldown(): void
    {
        $this->seed(DatabaseSeeder::class);

        $now = Carbon::create(2026, 12, 20, 18, 0, 0, AvailabilityService::OPERATIONAL_TZ);
        Carbon::setTestNow($now);

        try {
            $kasir = $this->kasir();
            $pelanggan = $this->pelanggan();
            $owner = $this->owner();
            $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

            $start = $now->copy()->subHours(3);
            $end = $now->copy()->subHour();

            // 1. Customer order history triggers auto-checkout
            Cache::forget(AutoCheckoutService::SYNC_CACHE_KEY);
            $trx1 = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'checkin', 'AUTO-SYNC-001');
            CheckInOut::query()->create([
                'id_transaksi' => $trx1->id_transaksi,
                'waktu_check_in' => $start,
                'waktu_check_out' => null,
                'id_kasir_check_in' => $kasir->id_pengguna,
                'id_kasir_check_out' => null,
            ]);

            $this->actingAs($pelanggan)
                ->get(route('customer.orders'))
                ->assertOk();

            $this->assertSame('selesai', $trx1->fresh()->status_transaksi);

            // 2. While cooldown cache is active, second syncIfDue skips DB processing
            $trx2 = $this->createRoomTransaction($pelanggan, $kasir, $ruangan, $start, $end, 'checkin', 'AUTO-SYNC-002');
            CheckInOut::query()->create([
                'id_transaksi' => $trx2->id_transaksi,
                'waktu_check_in' => $start,
                'waktu_check_out' => null,
                'id_kasir_check_in' => $kasir->id_pengguna,
                'id_kasir_check_out' => null,
            ]);

            $this->assertSame(0, app(AutoCheckoutService::class)->syncIfDue(30));
            $this->assertSame('checkin', $trx2->fresh()->status_transaksi);

            // 3. After cooldown clears, owner operational report triggers auto-checkout
            Cache::forget(AutoCheckoutService::SYNC_CACHE_KEY);

            $this->actingAs($owner)
                ->get(route('owner.operational'))
                ->assertOk();

            $this->assertSame('selesai', $trx2->fresh()->status_transaksi);
        } finally {
            Carbon::setTestNow();
        }
    }
}
