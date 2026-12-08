<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TahanPoin extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'tahan_poin';

    protected $primaryKey = 'id_tahan_poin';

    protected $fillable = [
        'id_poin',
        'id_transaksi',
        'jumlah_poin',
        'status_tahan',
        'waktu_kedaluwarsa',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_poin' => 'integer',
            'waktu_kedaluwarsa' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function poin(): BelongsTo
    {
        return $this->belongsTo(Poin::class, 'id_poin', 'id_poin');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }
}
