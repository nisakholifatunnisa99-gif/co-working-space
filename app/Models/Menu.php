<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use SoftDeletes;

    protected $table = 'menu';
    protected $primaryKey = 'id_menu';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';
    public const DELETED_AT = 'dihapus_pada';

    protected $casts = [
        'harga' => 'integer',
        'harga_promo' => 'integer',
        'status_tersedia' => 'boolean',
        'tampil_beranda' => 'boolean',
        'label_menu' => 'array',
    ];
}
