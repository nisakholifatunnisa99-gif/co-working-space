<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Menu extends Model
{
    use SoftDeletes;

    protected $table = 'menu';
    protected $primaryKey = 'id_menu';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';
    public const DELETED_AT = 'dihapus_pada';

    protected $fillable = [
        'id_kategori',
        'nama_menu',
        'slug',
        'deskripsi',
        'foto_menu',
        'harga',
        'harga_promo',
        'status',
        'status_tersedia',
        'tampil_beranda',
        'status_persetujuan',
        'alasan_penolakan',
        'id_pengaju',
        'label_menu',
        'versi',
    ];

    protected $casts = [
        'harga' => 'integer',
        'harga_promo' => 'integer',
        'status_tersedia' => 'boolean',
        'tampil_beranda' => 'boolean',
        'label_menu' => 'array',
        'versi' => 'integer',
    ];

    public function scopeTersedia(Builder $query): Builder
    {
        return $query
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'id_kategori', 'id_kategori');
    }

    public function hargaAktif(): int
    {
        return (int) ($this->harga_promo ?? $this->harga ?? 0);
    }

    public function fotoUrl(): string
    {
        $path = $this->foto_menu;

        if (blank($path)) {
            return asset('images/latte.jpg');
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
