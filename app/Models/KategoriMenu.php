<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KategoriMenu extends Model
{
    use SoftDeletes;

    protected $table = 'kategori_menu';
    protected $primaryKey = 'id_kategori';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';
    public const DELETED_AT = 'dihapus_pada';

    protected $fillable = [
        'nama_kategori',
        'slug',
        'urutan',
        'status_aktif',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'status_aktif' => 'boolean',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class, 'id_kategori', 'id_kategori');
    }

    public function paketMenus(): HasMany
    {
        return $this->hasMany(PaketMenu::class, 'id_kategori', 'id_kategori');
    }
}
