<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksiMenu extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'detail_transaksi_menu';

    protected $primaryKey = 'id_detail_menu';

    protected $fillable = [
        'id_transaksi',
        'id_menu',
        'id_paket_menu',
        'id_bonus',
        'nama_item_saat_pesan',
        'jumlah',
        'jumlah_gratis',
        'harga_satuan_saat_pesan',
        'subtotal',
        'status_penyajian',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'jumlah_gratis' => 'integer',
            'harga_satuan_saat_pesan' => 'integer',
            'subtotal' => 'integer',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    public function paketMenu(): BelongsTo
    {
        return $this->belongsTo(PaketMenu::class, 'id_paket_menu', 'id_paket_menu');
    }

    public function bonus(): BelongsTo
    {
        return $this->belongsTo(MenuBonusRuangan::class, 'id_bonus', 'id_bonus');
    }
}
