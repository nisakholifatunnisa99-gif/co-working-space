<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusTransaksi extends Model
{
    public $timestamps = false;

    protected $table = 'riwayat_status_transaksi';

    protected $primaryKey = 'id_riwayat';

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

    protected function casts(): array
    {
        return [
            'waktu_kejadian' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pelaku', 'id_pengguna');
    }
}
