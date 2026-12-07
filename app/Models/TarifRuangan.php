<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifRuangan extends Model
{
    protected $table = 'tarif_ruangan';
    protected $primaryKey = 'id_tarif';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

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

    protected $casts = [
        'harga_tarif' => 'integer',
        'durasi_minimal' => 'integer',
        'durasi_maksimal' => 'integer',
        'berlaku_mulai' => 'datetime',
        'berlaku_sampai' => 'datetime',
        'versi' => 'integer',
    ];
}
