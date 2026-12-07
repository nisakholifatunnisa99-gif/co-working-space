<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KursiRuangan extends Model
{
    protected $table = 'kursi_ruangan';
    protected $primaryKey = 'id_kursi';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $fillable = [
        'id_ruangan',
        'kode_kursi',
        'zona_meja',
        'keterangan',
        'status_aktif',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
    ];
}
