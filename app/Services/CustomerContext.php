<?php

namespace App\Services;

use App\Models\AturanPoin;
use App\Models\MutasiPoin;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerContext
{
    /**
     * Ambil akun pelanggan aktif (dari auth jika login, atau pelanggan default di tabel pengguna).
     */
    public function currentPelanggan(): Pengguna
    {
        if (auth()->check()) {
            $user = auth()->user();

            $pengguna = Pengguna::query()
                ->where('email', $user->email)
                ->first();

            if ($pengguna) {
                return $pengguna;
            }

            return Pengguna::create([
                'nama'               => $user->name ?? 'Pelanggan Pangrango',
                'email'              => $user->email,
                'kata_sandi'         => $user->password ?? Hash::make(Str::random(16)),
                'peran'              => 'pelanggan',
                'status_aktif'       => true,
                'status_persetujuan' => 'disetujui',
            ]);
        }

        $pelanggan = Pengguna::query()
            ->where('peran', 'pelanggan')
            ->where('status_aktif', true)
            ->orderBy('id_pengguna')
            ->first();

        if ($pelanggan) {
            return $pelanggan;
        }

        return Pengguna::create([
            'nama'               => 'Dina Aulia',
            'email'              => 'dina.aulia@pangrangospace.id',
            'no_hp'              => '081234567890',
            'kata_sandi'         => Hash::make('pangrango123'),
            'peran'              => 'pelanggan',
            'status_aktif'       => true,
            'status_persetujuan' => 'disetujui',
        ]);
    }

    public function activeAturanPoin(): AturanPoin
    {
        $aturan = AturanPoin::query()
            ->where('status_aktif', true)
            ->latest('versi')
            ->first();

        if ($aturan) {
            return $aturan;
        }

        return AturanPoin::create([
            'versi'                  => 1,
            'minimal_transaksi'      => 10000,
            'nominal_per_poin'       => 10000,
            'poin_diperoleh'         => 1,
            'nilai_rupiah_per_poin'  => 100,
            'minimal_tukar_poin'     => 10,
            'maksimal_persen_potong' => 30,
            'status_aktif'           => true,
        ]);
    }

    public function currentPoin(Pengguna $pelanggan): Poin
    {
        return Poin::firstOrCreate(
            ['id_pengguna' => $pelanggan->id_pengguna],
            ['total_poin' => 0, 'poin_hutang' => 0]
        );
    }

    public function calculateEarnedPoints(int $totalBayar, AturanPoin $aturan): int
    {
        if ($totalBayar < (int) $aturan->minimal_transaksi) {
            return 0;
        }

        $nominal = max(1, (int) $aturan->nominal_per_poin);
        $perStep = max(1, (int) $aturan->poin_diperoleh);

        return intdiv($totalBayar, $nominal) * $perStep;
    }

    /**
     * Berikan poin secara idempoten berdasarkan transaksi yang sudah dibayar/terkonfirmasi.
     */
    public function awardPointsForTransaction(Transaksi $transaksi, Pengguna $pelanggan, ?AturanPoin $aturan = null): int
    {
        $aturan = $aturan ?? $this->activeAturanPoin();
        $poinRecord = $this->currentPoin($pelanggan);

        $kunci = 'earn_' . $transaksi->kode_transaksi;

        if (MutasiPoin::where('kunci_kejadian', $kunci)->exists()) {
            return (int) $transaksi->poin_didapatkan;
        }

        $earned = $this->calculateEarnedPoints((int) $transaksi->total_bayar, $aturan);

        if ($earned <= 0) {
            return 0;
        }

        $label = $transaksi->isMenuOnly()
            ? 'Pesanan Menu F&B (' . $transaksi->kode_transaksi . ')'
            : 'Booking ' . ($transaksi->ruangan?->nama_ruangan ?? 'Ruangan') . ' (' . $transaksi->kode_transaksi . ')';

        MutasiPoin::create([
            'id_poin'        => $poinRecord->id_poin,
            'id_transaksi'   => $transaksi->id_transaksi,
            'kunci_kejadian' => $kunci,
            'perubahan_poin' => $earned,
            'jenis_mutasi'   => 'dapat',
            'versi_aturan'   => (int) $aturan->versi,
            'keterangan'     => $label,
            'id_pelaku'      => $pelanggan->id_pengguna,
            'waktu_kejadian' => now(),
        ]);

        $poinRecord->increment('total_poin', $earned);
        $transaksi->update(['poin_didapatkan' => $earned]);

        return $earned;
    }

    public function sidebarCustomer(): object
    {
        $pelanggan = $this->currentPelanggan();
        $poin = $this->currentPoin($pelanggan);

        return (object) [
            'id'         => $pelanggan->id_pengguna,
            'name'       => $pelanggan->nama,
            'email'      => $pelanggan->email,
            'membership' => 'Member Dedicated · Bogor',
            'points'     => (int) $poin->total_poin,
        ];
    }

    public function generateUniqueCode(string $prefix): string
    {
        do {
            $code = strtoupper($prefix) . '-' . now()->format('ymd') . '-' . random_int(1000, 9999);
        } while (Transaksi::where('kode_transaksi', $code)->exists());

        return $code;
    }
}
