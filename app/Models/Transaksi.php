<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaksi extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'kode_transaksi',
        'nomor_invoice',
        'id_pelanggan',
        'id_kasir_pencatat',
        'id_ruangan',
        'id_aturan_poin',
        'sumber_transaksi',
        'nama_tamu',
        'no_hp_tamu',
        'email_tamu',
        'waktu_mulai',
        'waktu_selesai',
        'jumlah_orang',
        'subtotal_ruangan',
        'subtotal_menu',
        'poin_digunakan',
        'nilai_diskon_poin',
        'pajak',
        'poin_didapatkan',
        'total_bayar',
        'snapshot_harga',
        'status_transaksi',
        'batas_waktu_bayar',
        'jumlah_reschedule',
        'waktu_setuju_snk',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'jumlah_orang' => 'integer',
            'subtotal_ruangan' => 'integer',
            'subtotal_menu' => 'integer',
            'poin_digunakan' => 'integer',
            'nilai_diskon_poin' => 'integer',
            'pajak' => 'integer',
            'poin_didapatkan' => 'integer',
            'total_bayar' => 'integer',
            'snapshot_harga' => 'array',
            'batas_waktu_bayar' => 'datetime',
            'jumlah_reschedule' => 'integer',
            'waktu_setuju_snk' => 'datetime',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function orderNumber(): string
    {
        $code = trim((string) $this->kode_transaksi);
        if ($code !== '' && ctype_digit($code)) {
            return $code;
        }

        return str_pad((string) $this->id_transaksi, 3, '0', STR_PAD_LEFT);
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pelanggan', 'id_pengguna');
    }

    public function kasirPencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_kasir_pencatat', 'id_pengguna');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function aturanPoin(): BelongsTo
    {
        return $this->belongsTo(AturanPoin::class, 'id_aturan_poin', 'id_aturan_poin');
    }

    public function detailKursi(): HasMany
    {
        return $this->hasMany(DetailTransaksiKursi::class, 'id_transaksi', 'id_transaksi');
    }

    public function detailMenu(): HasMany
    {
        return $this->hasMany(DetailTransaksiMenu::class, 'id_transaksi', 'id_transaksi');
    }

    public function checkInOut(): HasOne
    {
        return $this->hasOne(CheckInOut::class, 'id_transaksi', 'id_transaksi');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_transaksi', 'id_transaksi');
    }

    public function tahanPoin(): HasOne
    {
        return $this->hasOne(TahanPoin::class, 'id_transaksi', 'id_transaksi');
    }

    public function mutasiPoin(): HasMany
    {
        return $this->hasMany(MutasiPoin::class, 'id_transaksi', 'id_transaksi');
    }

    public function refund(): HasMany
    {
        return $this->hasMany(Refund::class, 'id_transaksi', 'id_transaksi');
    }
}
