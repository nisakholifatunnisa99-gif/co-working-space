<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckInOut extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'check_in_out';

    protected $primaryKey = 'id_checkin';

    protected $fillable = [
        'id_transaksi',
        'waktu_check_in',
        'waktu_check_out',
        'id_kasir_check_in',
        'id_kasir_check_out',
    ];

    protected function casts(): array
    {
        return [
            'waktu_check_in' => 'datetime',
            'waktu_check_out' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function kasirCheckIn(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_kasir_check_in', 'id_pengguna');
    }

    public function kasirCheckOut(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_kasir_check_out', 'id_pengguna');
    }
}
