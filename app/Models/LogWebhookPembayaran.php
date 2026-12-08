<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogWebhookPembayaran extends Model
{
    public $timestamps = false;

    protected $table = 'log_webhook_pembayaran';

    protected $primaryKey = 'id_webhook';

    protected $fillable = [
        'id_pembayaran',
        'kunci_kejadian',
        'isi_payload_tersaring',
        'tanda_tangan_valid',
        'status_proses',
        'pesan_error',
        'waktu_diterima',
    ];

    protected function casts(): array
    {
        return [
            'isi_payload_tersaring' => 'array',
            'tanda_tangan_valid' => 'boolean',
            'waktu_diterima' => 'datetime',
        ];
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }
}
