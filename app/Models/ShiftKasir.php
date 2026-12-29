<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftKasir extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'shift_kasir';

    protected $primaryKey = 'id_shift';

    protected $fillable = [
        'nama_shift',
        'jam_mulai',
        'jam_akhir',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'id_shift_kasir', 'id_shift');
    }

    public function jamMulaiRingkas(): string
    {
        return substr((string) $this->jam_mulai, 0, 5);
    }

    public function jamAkhirRingkas(): string
    {
        return substr((string) $this->jam_akhir, 0, 5);
    }

    public function labelWaktu(): string
    {
        return $this->jamMulaiRingkas().'–'.$this->jamAkhirRingkas().' WIB';
    }
}
