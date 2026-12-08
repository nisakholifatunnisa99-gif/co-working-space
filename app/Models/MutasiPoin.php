<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiPoin extends Model
{
    protected $table = 'mutasi_poin';
    protected $primaryKey = 'id_mutasi_poin';

    public $timestamps = false;

    protected $fillable = [
        'id_poin',
        'id_transaksi',
        'kunci_kejadian',
        'perubahan_poin',
        'jenis_mutasi',
        'versi_aturan',
        'keterangan',
        'id_pelaku',
        'waktu_kejadian',
    ];

    protected $casts = [
        'perubahan_poin' => 'integer',
        'versi_aturan' => 'integer',
        'waktu_kejadian' => 'datetime',
    ];

    public function poin(): BelongsTo
    {
        return $this->belongsTo(Poin::class, 'id_poin', 'id_poin');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }
}
