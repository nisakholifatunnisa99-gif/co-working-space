<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanPoin extends Model
{
    protected $table = 'aturan_poin';
    protected $primaryKey = 'id_aturan_poin';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $fillable = [
        'versi',
        'minimal_transaksi',
        'nominal_per_poin',
        'poin_diperoleh',
        'nilai_rupiah_per_poin',
        'minimal_tukar_poin',
        'maksimal_persen_potong',
        'status_aktif',
    ];

    protected $casts = [
        'versi' => 'integer',
        'minimal_transaksi' => 'integer',
        'nominal_per_poin' => 'integer',
        'poin_diperoleh' => 'integer',
        'nilai_rupiah_per_poin' => 'integer',
        'minimal_tukar_poin' => 'integer',
        'maksimal_persen_potong' => 'integer',
        'status_aktif' => 'boolean',
    ];
}
