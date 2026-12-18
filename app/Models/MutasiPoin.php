<?php

namespace App\Models;

use App\Observers\MutasiPoinObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[ObservedBy(MutasiPoinObserver::class)]
class MutasiPoin extends Model
{
    public $timestamps = false;

    protected $table = 'mutasi_poin';

    protected $primaryKey = 'id_mutasi';

    protected $fillable = [
        'id_poin',
        'id_transaksi',
        'kunci_kejadian',
        'perubahan_poin',
        'jenis_mutasi',
        'versi_aturan',
        'keterangan',
        'id_pelaku',
        'waktu_kejadian',
    ];

    protected function casts(): array
    {
        return [
            'perubahan_poin' => 'integer',
            'versi_aturan' => 'integer',
            'waktu_kejadian' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Tabel mutasi_poin bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('Tabel mutasi_poin bersifat append-only dan tidak boleh dihapus.');
        });
    }

    public function poin(): BelongsTo
    {
        return $this->belongsTo(Poin::class, 'id_poin', 'id_poin');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pelaku', 'id_pengguna');
    }
}
