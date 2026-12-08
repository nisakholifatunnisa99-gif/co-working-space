<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengecualianPembayaran extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'pengecualian_pembayaran';

    protected $primaryKey = 'id_pengecualian_bayar';

    protected $fillable = [
        'id_pembayaran',
        'id_transaksi',
        'jenis_masalah',
        'status_penanganan',
        'catatan',
        'id_penanggung_jawab',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'waktu_selesai' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_penanggung_jawab', 'id_pengguna');
    }
}
