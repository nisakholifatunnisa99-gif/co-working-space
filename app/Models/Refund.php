<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'refund';

    protected $primaryKey = 'id_refund';

    protected $fillable = [
        'kode_refund',
        'id_transaksi',
        'id_pembayaran',
        'id_pengaju',
        'id_pemeriksa',
        'metode_refund',
        'no_rekening_tujuan',
        'alasan_refund',
        'nominal_kotor',
        'potongan_admin',
        'total_dana_refund',
        'poin_dikembalikan',
        'poin_ditarik',
        'status_refund',
        'alasan_ditolak',
        'catatan_keputusan',
        'referensi_refund_gateway',
        'bukti_transfer_path',
        'waktu_diajukan',
        'waktu_diputuskan',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'nominal_kotor' => 'integer',
            'potongan_admin' => 'integer',
            'total_dana_refund' => 'integer',
            'poin_dikembalikan' => 'integer',
            'poin_ditarik' => 'integer',
            'waktu_diajukan' => 'datetime',
            'waktu_diputuskan' => 'datetime',
            'waktu_selesai' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengaju', 'id_pengguna');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pemeriksa', 'id_pengguna');
    }
}
