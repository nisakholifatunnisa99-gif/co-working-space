<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LogAudit extends Model
{
    public $timestamps = false;

    protected $table = 'log_audit';

    protected $primaryKey = 'id_log_audit';

    protected $fillable = [
        'id_pelaku',
        'aksi',
        'modul',
        'tabel_target',
        'id_target',
        'nilai_lama',
        'nilai_baru',
        'alamat_ip',
        'waktu_kejadian',
    ];

    protected function casts(): array
    {
        return [
            'nilai_lama' => 'array',
            'nilai_baru' => 'array',
            'waktu_kejadian' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Tabel log_audit bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('Tabel log_audit bersifat append-only dan tidak boleh dihapus.');
        });
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pelaku', 'id_pengguna');
    }
}
