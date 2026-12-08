<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengguna extends Model
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $fillable = [
        'nama',
        'email',
        'no_hp',
        'kata_sandi',
        'peran',
        'status_aktif',
        'status_persetujuan',
        'id_pengaju',
        'alasan_penolakan',
        'email_terverifikasi_pada',
        'token_ingat_saya',
    ];

    protected $hidden = [
        'kata_sandi',
        'token_ingat_saya',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
        'email_terverifikasi_pada' => 'datetime',
    ];

    public function poin(): HasOne
    {
        return $this->hasOne(Poin::class, 'id_pengguna', 'id_pengguna');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_pelanggan', 'id_pengguna');
    }
}
