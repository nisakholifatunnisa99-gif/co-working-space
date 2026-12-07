<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JamOperasionalRuangan extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'jam_operasional_ruangan';

    protected $primaryKey = 'id_jam_operasional';

    protected $fillable = [
        'id_ruangan',
        'hari_dalam_minggu',
        'jam_buka',
        'jam_tutup',
        'status_buka',
    ];

    protected function casts(): array
    {
        return [
            'hari_dalam_minggu' => 'integer',
            'status_buka' => 'boolean',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }
}
