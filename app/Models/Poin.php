<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poin extends Model
{
    protected $table = 'poin';
    protected $primaryKey = 'id_poin';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $fillable = [
        'id_pengguna',
        'total_poin',
        'poin_hutang',
    ];

    protected $casts = [
        'total_poin' => 'integer',
        'poin_hutang' => 'integer',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiPoin::class, 'id_poin', 'id_poin');
    }
}
