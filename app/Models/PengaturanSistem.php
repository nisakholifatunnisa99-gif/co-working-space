<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanSistem extends Model
{
    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'pengaturan_sistem';

    protected $primaryKey = 'id_pengaturan';

    protected $fillable = [
        'kunci_pengaturan',
        'nilai_pengaturan',
        'versi',
    ];

    protected function casts(): array
    {
        return [
            'nilai_pengaturan' => 'array',
            'versi' => 'integer',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public static function nilai(string $kunci, mixed $default = null): mixed
    {
        $row = static::query()->where('kunci_pengaturan', $kunci)->first();

        return $row?->nilai_pengaturan ?? $default;
    }
}
