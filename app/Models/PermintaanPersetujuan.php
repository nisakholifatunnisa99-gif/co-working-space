<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermintaanPersetujuan extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'permintaan_persetujuan';

    protected $primaryKey = 'id_persetujuan';

    protected $fillable = [
        'jenis_aksi',
        'tabel_target',
        'id_target',
        'data_usulan',
        'versi_data',
        'status_persetujuan',
        'alasan_pengajuan',
        'catatan_keputusan',
        'id_pengaju',
        'id_pemeriksa',
        'waktu_diputuskan',
    ];

    protected function casts(): array
    {
        return [
            'data_usulan' => 'array',
            'versi_data' => 'integer',
            'waktu_diputuskan' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengaju', 'id_pengguna');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pemeriksa', 'id_pengguna');
    }
}
