<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksiKursi extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = null;

    protected $table = 'detail_transaksi_kursi';

    protected $primaryKey = 'id_detail_kursi';

    protected $fillable = [
        'id_transaksi',
        'id_ruangan',
        'id_kursi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dibuat' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function kursi(): BelongsTo
    {
        return $this->belongsTo(KursiRuangan::class, 'id_kursi', 'id_kursi');
    }
}
