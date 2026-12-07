<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuBonusRuangan extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'menu_bonus_ruangan';

    protected $primaryKey = 'id_bonus';

    protected $fillable = [
        'id_ruangan',
        'id_menu',
        'jumlah_bonus',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bonus' => 'integer',
            'status_aktif' => 'boolean',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}
