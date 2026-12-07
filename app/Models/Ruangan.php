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

    protected $casts = [
        'kapasitas' => 'integer',
        'status_aktif' => 'boolean',
        'versi' => 'integer',
    ];

    /**
     * Scope ruangan yang aktif & sudah disetujui Owner.
     */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui');
    }

    /**
     * Tarif per jam yang sedang berlaku saat ini.
     */
    public function tarifPerJamAktif(): HasOne
    {
        return $this->hasOne(TarifRuangan::class, 'id_ruangan', 'id_ruangan')
            ->where('nama_paket', 'per_jam')
            ->where('berlaku_mulai', '<=', now())
            ->whereNull('berlaku_sampai')
            ->latest('berlaku_mulai');
    }

    /**
     * Semua tarif ruangan (per_jam, sesi_4_jam, seharian_8_jam).
     */
    public function tarif(): HasMany
    {
        return $this->hasMany(TarifRuangan::class, 'id_ruangan', 'id_ruangan');
    }

    /**
     * Kursi aktif milik ruangan.
     */
    public function kursiAktif(): HasMany
    {
        return $this->hasMany(KursiRuangan::class, 'id_ruangan', 'id_ruangan')
            ->where('status_aktif', true);
    }

    /**
     * Relasi many-to-many ke tabel fasilitas melalui ruangan_fasilitas.
     */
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

    /**
     * Relasi many-to-many ke tabel menu melalui menu_bonus_ruangan.
     */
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

    /**
     * Resolve URL foto ruangan (URL penuh, path public/images, storage, atau fallback).
     */
    public function fotoUrl(): string
    {
        $path = $this->foto_ruangan;

        if (blank($path)) {
            return asset($this->jenis_ruangan === 'private' ? 'images/private.jpg' : 'images/share.jpg');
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