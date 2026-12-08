<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KursiRuangan extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'kursi_ruangan';

    protected $primaryKey = 'id_kursi';

    protected $fillable = [
        'id_ruangan',
        'kode_kursi',
        'zona_meja',
        'keterangan',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }
}
