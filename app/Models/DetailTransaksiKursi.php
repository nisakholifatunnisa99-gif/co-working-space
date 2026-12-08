<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksiKursi extends Model
{
    protected $table = 'detail_transaksi_kursi';
    protected $primaryKey = 'id_detail_kursi';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_transaksi',
        'id_ruangan',
        'id_kursi',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function kursi(): BelongsTo
    {
        return $this->belongsTo(KursiRuangan::class, 'id_kursi', 'id_kursi');
    }
}
