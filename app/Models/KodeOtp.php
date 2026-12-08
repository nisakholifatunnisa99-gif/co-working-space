<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KodeOtp extends Model
{
    public const TUJUAN_RESET_PASSWORD = 'reset_password';
    public const TUJUAN_VERIFIKASI_EMAIL = 'verifikasi_email';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = null;

    protected $table = 'kode_otp';

    protected $primaryKey = 'id_otp';

    protected $fillable = [
        'id_pengguna',
        'tujuan',
        'kode_otp_hash',
        'percobaan_gagal',
        'maks_percobaan',
        'waktu_kedaluwarsa',
        'waktu_digunakan',
    ];

    protected $hidden = [
        'kode_otp_hash',
    ];

    protected function casts(): array
    {
        return [
            'percobaan_gagal' => 'integer',
            'maks_percobaan' => 'integer',
            'waktu_kedaluwarsa' => 'datetime',
            'waktu_digunakan' => 'datetime',
            'tanggal_dibuat' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->waktu_kedaluwarsa === null || $this->waktu_kedaluwarsa->isPast();
    }

    public function isUsed(): bool
    {
        return $this->waktu_digunakan !== null;
    }

    public function isExhausted(): bool
    {
        return $this->percobaan_gagal >= $this->maks_percobaan;
    }

    public function isUsable(): bool
    {
        return ! $this->isUsed() && ! $this->isExpired() && ! $this->isExhausted();
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
