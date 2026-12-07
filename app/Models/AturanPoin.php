<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AturanPoin extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'aturan_poin';

    protected $primaryKey = 'id_aturan_poin';

    protected $fillable = [
        'versi',
        'nominal_per_poin',
        'poin_diperoleh',
        'nilai_rupiah_per_poin',
        'minimal_tukar_poin',
        'maksimal_persen_potong',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'nominal_per_poin' => 'integer',
            'poin_diperoleh' => 'integer',
            'nilai_rupiah_per_poin' => 'integer',
            'minimal_tukar_poin' => 'integer',
            'maksimal_persen_potong' => 'integer',
            'status_aktif' => 'boolean',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_aturan_poin', 'id_aturan_poin');
    }
}
