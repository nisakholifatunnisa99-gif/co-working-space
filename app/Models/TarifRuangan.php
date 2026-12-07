<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifRuangan extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'tarif_ruangan';

    protected $primaryKey = 'id_tarif';

    protected $fillable = [
        'id_ruangan',
        'nama_paket',
        'harga_tarif',
        'durasi_minimal',
        'durasi_maksimal',
        'berlaku_mulai',
        'berlaku_sampai',
        'versi',
    ];

    protected function casts(): array
    {
        return [
            'harga_tarif' => 'integer',
            'durasi_minimal' => 'integer',
            'durasi_maksimal' => 'integer',
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
            'versi' => 'integer',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }
}
