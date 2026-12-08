<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use SoftDeletes;

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';
    public const DELETED_AT = 'dihapus_pada';

    protected $table = 'menu';

    protected $primaryKey = 'id_menu';

    protected $fillable = [
        'id_kategori',
        'nama_menu',
        'slug',
        'deskripsi',
        'foto_menu',
        'harga',
        'harga_promo',
        'status_tersedia',
        'tampil_beranda',
        'status_persetujuan',
        'alasan_penolakan',
        'id_pengaju',
        'label_menu',
        'versi',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'harga_promo' => 'integer',
            'status_tersedia' => 'boolean',
            'tampil_beranda' => 'boolean',
            'label_menu' => 'array',
            'versi' => 'integer',
            'dihapus_pada' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'id_kategori', 'id_kategori');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengaju', 'id_pengguna');
    }

    public function detailPaket(): HasMany
    {
        return $this->hasMany(DetailPaketMenu::class, 'id_menu', 'id_menu');
    }

    public function bonusRuangan(): HasMany
    {
        return $this->hasMany(MenuBonusRuangan::class, 'id_menu', 'id_menu');
    }
}
