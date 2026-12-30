<?php

namespace Tests\Feature\Kasir;

use App\Models\CheckInOut;
use App\Models\Pengguna;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalkinDirectCheckinTimeGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_walkin_booking_before_start_time_is_not_checked_in_directly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
        $room = Ruangan::query()->where('status_persetujuan', 'disetujui')->firstOrFail();

        // Jam 09:20 WIB, namun tamu memesan slot 12:00 hari ini dengan opsi check-in langsung
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 9, 20, 0, 'Asia/Jakarta'));

        try {
            $res = $this->actingAs($kasir)
                ->postJson(route('kasir.rooms.store'), [
                    'ruangan_id' => $room->id_ruangan,
                    'date' => Carbon::now('Asia/Jakarta')->toDateString(),
                    'start_hour' => 12,
                    'duration' => 2,
                    'participants' => 1,
                    'nama_tamu' => 'Tamu Datang Lebih Awal',
                    'payment_method' => 'tunai',
                    'direct_checkin' => true,
                ])
                ->assertStatus(201)
                ->assertJsonPath('ok', true)
                ->assertJsonPath('status_transaksi', 'terkonfirmasi');

            $trx = Transaksi::query()->findOrFail((int) $res->json('id_transaksi'));
            $this->assertSame('terkonfirmasi', (string) $trx->status_transaksi);
            $this->assertFalse((bool) ($trx->snapshot_harga['direct_checkin_on_pay'] ?? false));
            $this->assertNull(CheckInOut::query()->where('id_transaksi', $trx->id_transaksi)->first());
        } finally {
            Carbon::setTestNow();
        }
    }
}
