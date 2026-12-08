<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembayaran extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_transaksi',
        'kode_order',
        'penyedia_pembayaran',
        'referensi_penyedia',
        'token_snap',
        'metode_pembayaran',
        'no_rekening_pengirim',
        'jumlah_dibayar',
        'mata_uang',
        'status_pembayaran',
        'waktu_bayar',
        'batas_waktu_bayar',
        'kunci_idempoten',
        'id_pencatat',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_dibayar' => 'integer',
            'waktu_bayar' => 'datetime',
            'batas_waktu_bayar' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pencatat', 'id_pengguna');
    }

    public function logWebhook(): HasMany
    {
        return $this->hasMany(LogWebhookPembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function pengecualian(): HasMany
    {
        return $this->hasMany(PengecualianPembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function refund(): HasMany
    {
        return $this->hasMany(Refund::class, 'id_pembayaran', 'id_pembayaran');
    }
}
