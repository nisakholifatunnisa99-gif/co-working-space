<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $fillable = [
        'id_transaksi',
        'kode_order',
        'penyedia_pembayaran',
        'referensi_penyedia',
        'token_snap',
        'metode_pembayaran',
        'no_rekening_pembayaran',
        'jumlah_dibayar',
        'mata_uang',
        'status_pembayaran',
        'waktu_bayar',
        'batas_waktu_bayar',
        'kunci_idempoten',
        'id_pencatat',
    ];

    protected $casts = [
        'jumlah_dibayar' => 'integer',
        'waktu_bayar' => 'datetime',
        'batas_waktu_bayar' => 'datetime',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }
}
