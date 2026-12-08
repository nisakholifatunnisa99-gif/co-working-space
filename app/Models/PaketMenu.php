<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PaketMenu extends Model
{
    use SoftDeletes;

    protected $table = 'paket_menu';
    protected $primaryKey = 'id_paket_menu';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';
    public const DELETED_AT = 'dihapus_pada';

    protected $fillable = [
        'id_kategori',
        'nama_paket',
        'slug',
        'foto',
        'deskripsi',
        'harga',
        'harga_promo',
        'status',
        'status_tersedia',
        'tampil_beranda',
        'status_persetujuan',
        'alasan_penolakan',
        'id_pengaju',
        'versi',
    ];

    protected $casts = [
        'harga' => 'integer',
        'harga_promo' => 'integer',
        'status_tersedia' => 'boolean',
        'tampil_beranda' => 'boolean',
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

    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(
            Menu::class,
            'detail_paket_menu',
            'id_paket_menu',
            'id_menu',
            'id_paket_menu',
            'id_menu'
        )->withPivot('jumlah');
    }

    public function hargaAktif(): int
    {
        return (int) ($this->harga_promo ?? $this->harga ?? 0);
    }

    public function fotoUrl(): string
    {
        $path = $this->foto;

        if (blank($path)) {
            return asset('images/sandwich.jpg');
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
