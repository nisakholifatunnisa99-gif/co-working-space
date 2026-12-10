<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ruangan extends Model
{
    use SoftDeletes;

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';
    public const DELETED_AT = 'dihapus_pada';

    protected $table = 'ruangan';

    protected $primaryKey = 'id_ruangan';

    protected $fillable = [
        'nama_ruangan',
        'slug',
        'deskripsi',
        'jenis_ruangan',
        'kapasitas',
        'harga_ruangan',
        'foto_ruangan',
        'status_persetujuan',
        'alasan_penolakan',
        'id_pengaju',
        'status_aktif',
        'versi',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'harga_ruangan' => 'integer',
            'status_aktif' => 'boolean',
            'versi' => 'integer',
            'dihapus_pada' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengaju', 'id_pengguna');
    }

    public function kursi(): HasMany
    {
        return $this->hasMany(KursiRuangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function tarif(): HasMany
    {
        return $this->hasMany(TarifRuangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function jamOperasional(): HasMany
    {
        return $this->hasMany(JamOperasionalRuangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function pengecualianJadwal(): HasMany
    {
        return $this->hasMany(PengecualianJadwalRuangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(
            Fasilitas::class,
            'ruangan_fasilitas',
            'id_ruangan',
            'id_fasilitas',
            'id_ruangan',
            'id_fasilitas'
        );
    }

    public function menuBonus(): HasMany
    {
        return $this->hasMany(MenuBonusRuangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_ruangan', 'id_ruangan');
    }
}
