<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fasilitas extends Model
{
    protected $table = 'fasilitas';
    protected $primaryKey = 'id_fasilitas';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $fillable = [
        'nama_fasilitas',
        'deskripsi',
    ];
}
