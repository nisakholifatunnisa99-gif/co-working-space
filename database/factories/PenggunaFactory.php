<?php

namespace Database\Factories;

use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pengguna>
 */
class PenggunaFactory extends Factory
{
    protected $model = Pengguna::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'no_hp' => '08'.fake()->numerify('##########'),
            'kata_sandi' => static::$password ??= Hash::make('Password123!'),
            'peran' => Pengguna::PERAN_PELANGGAN,
            'status_aktif' => true,
            'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
            'id_pengaju' => null,
            'alasan_penolakan' => null,
            'email_terverifikasi_pada' => now(),
            'token_ingat_saya' => Str::random(10),
        ];
    }

    public function peran(string $peran): static
    {
        return $this->state(fn (array $attributes) => [
            'peran' => $peran,
        ]);
    }

    public function menungguPersetujuan(?int $idPengaju = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => false,
            'status_persetujuan' => Pengguna::PERSETUJUAN_MENUNGGU,
            'id_pengaju' => $idPengaju,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => false,
        ]);
    }

    public function ditolak(string $alasan = 'Data tidak lengkap'): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => false,
            'status_persetujuan' => Pengguna::PERSETUJUAN_DITOLAK,
            'alasan_penolakan' => $alasan,
        ]);
    }
}
