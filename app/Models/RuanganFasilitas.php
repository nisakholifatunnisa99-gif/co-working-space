<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuanganFasilitas extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = null;

    protected $table = 'ruangan_fasilitas';

    protected $primaryKey = 'id_ruangan_fasilitas';

    protected $fillable = [
        'id_ruangan',
        'id_fasilitas',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dibuat' => 'datetime',
        ];
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class, 'id_fasilitas', 'id_fasilitas');
    }
}
