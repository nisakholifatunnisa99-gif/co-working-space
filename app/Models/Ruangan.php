<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Ruangan extends Model
{
    use SoftDeletes;

    protected $table = 'ruangan';
    protected $primaryKey = 'id_ruangan';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';
    public const DELETED_AT = 'dihapus_pada';

    protected $fillable = [
        'nama_ruangan',
        'slug',
        'deskripsi',
        'jenis_ruangan',
        'kapasitas',
        'jumlah_kursi',
        'foto_ruangan',
        'harga_ruangan',
        'status_persetujuan',
        'alasan_penolakan',
        'id_pengaju',
        'status_aktif',
        'versi',
    ];

    protected $casts = [
        'kapasitas' => 'integer',
        'jumlah_kursi' => 'integer',
        'harga_ruangan' => 'integer',
        'status_aktif' => 'boolean',
        'versi' => 'integer',
    ];

    public function scopeTersedia(Builder $query): Builder
    {
        return $query
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui');
    }

    public function tarifPerJamAktif(): HasOne
    {
        return $this->hasOne(TarifRuangan::class, 'id_ruangan', 'id_ruangan')
            ->where('nama_paket', 'per_jam')
            ->where('berlaku_mulai', '<=', now())
            ->whereNull('berlaku_sampai')
            ->latest('berlaku_mulai');
    }

    public function tarif(): HasMany
    {
        return $this->hasMany(TarifRuangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function kursiAktif(): HasMany
    {
        return $this->hasMany(KursiRuangan::class, 'id_ruangan', 'id_ruangan')
            ->where('status_aktif', true)
            ->orderBy('kode_kursi');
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
        )->orderBy('fasilitas.nama_fasilitas');
    }

    public function menuBonus(): BelongsToMany
    {
        return $this->belongsToMany(
            Menu::class,
            'menu_bonus_ruangan',
            'id_ruangan',
            'id_menu',
            'id_ruangan',
            'id_menu'
        )
            ->withPivot(['jumlah_bonus', 'status_aktif'])
            ->wherePivot('status_aktif', true)
            ->wherePivot('jumlah_bonus', '>', 0)
            ->where('menu.status_tersedia', true)
            ->where('menu.status_persetujuan', 'disetujui')
            ->orderBy('menu.nama_menu');
    }

    public function hargaPerJam(): int
    {
        if ($this->relationLoaded('tarifPerJamAktif') && $this->tarifPerJamAktif) {
            return (int) $this->tarifPerJamAktif->harga_tarif;
        }

        if ((int) ($this->harga_ruangan ?? 0) > 0) {
            return (int) $this->harga_ruangan;
        }

        return (int) ($this->tarifPerJamAktif()->value('harga_tarif') ?? 0);
    }

    public function jumlahKursiEfektif(): int
    {
        if (isset($this->kursi_aktif_count) && (int) $this->kursi_aktif_count > 0) {
            return (int) $this->kursi_aktif_count;
        }

        if ((int) ($this->jumlah_kursi ?? 0) > 0) {
            return (int) $this->jumlah_kursi;
        }

        return (int) ($this->kapasitas ?? 1);
    }

    public function isPrivate(): bool
    {
        return Str::lower((string) $this->jenis_ruangan) === 'private';
    }

    public function fotoUrl(): string
    {
        $path = $this->foto_ruangan;

        if (blank($path)) {
            return asset($this->isPrivate() ? 'images/private.jpg' : 'images/share.jpg');
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        if (Str::startsWith($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
