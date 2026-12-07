<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poin extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'poin';

    protected $primaryKey = 'id_poin';

    protected $fillable = [
        'id_pengguna',
        'total_poin',
        'poin_hutang',
    ];

    protected function casts(): array
    {
        return [
            'total_poin' => 'integer',
            'poin_hutang' => 'integer',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiPoin::class, 'id_poin', 'id_poin');
    }

    public function tahanPoin(): HasMany
    {
        return $this->hasMany(TahanPoin::class, 'id_poin', 'id_poin');
    }
}
