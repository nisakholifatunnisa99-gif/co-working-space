<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPaketMenu extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = null;

    protected $table = 'detail_paket_menu';

    protected $primaryKey = 'id_detail_paket';

    protected $fillable = [
        'id_paket_menu',
        'id_menu',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'tanggal_dibuat' => 'datetime',
        ];
    }

    public function paketMenu(): BelongsTo
    {
        return $this->belongsTo(PaketMenu::class, 'id_paket_menu', 'id_paket_menu');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}
