<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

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
        'jam_selesai',
        'warna',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    /**
     * Kolom jam selesai di database dapat berupa `jam_selesai` (skema baru)
     * atau `jam_akhir` (skema lama). Deteksi otomatis agar tidak error di kedua skema.
     */
    public static function endTimeColumn(): string
    {
        return Schema::hasColumn('shift_kasir', 'jam_selesai') ? 'jam_selesai' : 'jam_akhir';
    }

    /**
     * @return array<string, string>
     */
    public static function uniqueAttributes(string $namaShift, string $jamMulai, string $jamAkhir): array
    {
        return [
            'nama_shift' => $namaShift,
            'jam_mulai' => $jamMulai,
            self::endTimeColumn() => $jamAkhir,
        ];
    }

    public function getJamAkhirAttribute(mixed $value): mixed
    {
        $column = self::endTimeColumn();

        return $column === 'jam_selesai' ? ($this->attributes['jam_selesai'] ?? $value) : $value;
    }

    public function setJamAkhirAttribute(mixed $value): void
    {
        $this->attributes[self::endTimeColumn()] = $value;
    }

    public function getJamSelesaiAttribute(mixed $value): mixed
    {
        $column = self::endTimeColumn();

        return $column === 'jam_selesai' ? $value : ($this->attributes['jam_akhir'] ?? $value);
    }

    public function setJamSelesaiAttribute(mixed $value): void
    {
        $this->attributes[self::endTimeColumn()] = $value;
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
