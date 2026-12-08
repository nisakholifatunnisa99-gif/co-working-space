<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusTransaksi extends Model
{
    protected $table = 'riwayat_status_transaksi';
    protected $primaryKey = 'id_riwayat';

    public $timestamps = false;

    protected $fillable = [
        'id_transaksi',
        'status_sebelumnya',
        'status_sesudahnya',
        'jadwal_lama',
        'jadwal_baru',
        'id_pelaku',
        'alasan',
        'waktu_kejadian',
    ];

    protected $casts = [
        'waktu_kejadian' => 'datetime',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }
}
