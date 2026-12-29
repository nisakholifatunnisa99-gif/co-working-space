<?php

namespace App\Models;

use Database\Factories\PenggunaFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    /** @use HasFactory<PenggunaFactory> */
    use HasFactory, Notifiable;

    public const PERAN_PELANGGAN = 'pelanggan';
    public const PERAN_KASIR = 'kasir';
    public const PERAN_ADMIN = 'admin';
    public const PERAN_FINANCE = 'finance';
    public const PERAN_OWNER = 'owner';
    public const PERAN_SUPERADMIN = 'superadmin';

    public const SEMUA_PERAN = [
        self::PERAN_PELANGGAN,
        self::PERAN_KASIR,
        self::PERAN_ADMIN,
        self::PERAN_FINANCE,
        self::PERAN_OWNER,
        self::PERAN_SUPERADMIN,
    ];

    public const PERSETUJUAN_MENUNGGU = 'menunggu';
    public const PERSETUJUAN_DISETUJUI = 'disetujui';
    public const PERSETUJUAN_DITOLAK = 'ditolak';

    public const SHIFT_PAGI = 'pagi';
    public const SHIFT_SORE = 'sore';
    public const SHIFT_MALAM = 'malam';
    public const SHIFT_FLEKSIBEL = 'fleksibel';

    public const SEMUA_SHIFT_KASIR = [
        self::SHIFT_PAGI,
        self::SHIFT_SORE,
        self::SHIFT_MALAM,
        self::SHIFT_FLEKSIBEL,
    ];

    public const WALKIN_EMAIL = 'walkin@pangrangoweb.local';

    public const CREATED_AT = 'tanggal_dibuat';
    public const UPDATED_AT = 'tanggal_diubah';

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $fillable = [
        'nama',
        'email',
        'no_hp',
        'kata_sandi',
        'peran',
        'shift_kasir',
        'status_aktif',
        'status_persetujuan',
        'id_pengaju',
        'alasan_penolakan',
        'email_terverifikasi_pada',
    ];

    protected $hidden = [
        'kata_sandi',
        'token_ingat_saya',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'email_terverifikasi_pada' => 'datetime',
            'kata_sandi' => 'hashed',
            'tanggal_dibuat' => 'datetime',
            'tanggal_diubah' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'kata_sandi';
    }

    public function getRememberTokenName(): string
    {
        return 'token_ingat_saya';
    }

    /**
     * Kompatibilitas dengan view Blade Frontend yang mengakses `$user->name`.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->attributes['nama'] ?? null,
        );
    }

    public function isWalkinSystemAccount(): bool
    {
        return strtolower((string) $this->email) === self::WALKIN_EMAIL;
    }

    public function canLogin(): bool
    {
        if ($this->isWalkinSystemAccount()) {
            return false;
        }

        return (bool) $this->status_aktif
            && $this->status_persetujuan === self::PERSETUJUAN_DISETUJUI;
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return in_array($this->peran, $roles, true);
    }

    public function isStaff(): bool
    {
        return $this->peran !== self::PERAN_PELANGGAN;
    }

    /**
     * @return array<int, array{value: string, label: string, schedule: string}>
     */
    public static function kasirShiftOptions(): array
    {
        return [
            ['value' => self::SHIFT_PAGI, 'label' => 'Shift Pagi', 'schedule' => '08:00 – 15:00 WIB'],
            ['value' => self::SHIFT_SORE, 'label' => 'Shift Sore', 'schedule' => '15:00 – 22:00 WIB'],
            ['value' => self::SHIFT_MALAM, 'label' => 'Shift Malam', 'schedule' => '22:00 – 06:00 WIB'],
            ['value' => self::SHIFT_FLEKSIBEL, 'label' => 'Shift Fleksibel', 'schedule' => 'Menyesuaikan jadwal'],
        ];
    }

    public function shiftLabel(): ?string
    {
        if ($this->peran !== self::PERAN_KASIR || blank($this->shift_kasir)) {
            return null;
        }

        return match ((string) $this->shift_kasir) {
            self::SHIFT_PAGI => 'Shift Pagi',
            self::SHIFT_SORE => 'Shift Sore',
            self::SHIFT_MALAM => 'Shift Malam',
            self::SHIFT_FLEKSIBEL => 'Shift Fleksibel',
            default => null,
        };
    }

    public function shiftScheduleLabel(): ?string
    {
        if ($this->peran !== self::PERAN_KASIR || blank($this->shift_kasir)) {
            return null;
        }

        return match ((string) $this->shift_kasir) {
            self::SHIFT_PAGI => '08:00 – 15:00 WIB',
            self::SHIFT_SORE => '15:00 – 22:00 WIB',
            self::SHIFT_MALAM => '22:00 – 06:00 WIB',
            self::SHIFT_FLEKSIBEL => 'Jadwal Fleksibel',
            default => null,
        };
    }

    public function dashboardRouteName(): string
    {
        return match ($this->peran) {
            self::PERAN_KASIR => 'kasir.dashboard',
            self::PERAN_ADMIN => 'admin.dashboard',
            self::PERAN_FINANCE => 'finance.dashboard',
            self::PERAN_OWNER => 'owner.dashboard',
            self::PERAN_SUPERADMIN => 'superadmin.dashboard',
            default => 'dashboard',
        };
    }

    public function layoutViewName(): string
    {
        return match ($this->peran) {
            self::PERAN_KASIR => 'layouts.kasir',
            self::PERAN_ADMIN => 'layouts.admin',
            self::PERAN_FINANCE => 'layouts.finance',
            self::PERAN_OWNER => 'layouts.owner',
            self::PERAN_SUPERADMIN => 'layouts.superadmin',
            default => 'layouts.customer',
        };
    }

    public function roleLabel(): string
    {
        return match ($this->peran) {
            self::PERAN_KASIR => 'Kasir',
            self::PERAN_ADMIN => 'Admin',
            self::PERAN_FINANCE => 'Finance',
            self::PERAN_OWNER => 'Owner',
            self::PERAN_SUPERADMIN => 'Super Admin',
            default => 'Pelanggan',
        };
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_pengaju', 'id_pengguna');
    }

    public function kodeOtp(): HasMany
    {
        return $this->hasMany(KodeOtp::class, 'id_pengguna', 'id_pengguna');
    }

    public function poin(): HasOne
    {
        return $this->hasOne(Poin::class, 'id_pengguna', 'id_pengguna');
    }

    public function transaksiPelanggan(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_pelanggan', 'id_pengguna');
    }

    public function transaksiDicatat(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_kasir_pencatat', 'id_pengguna');
    }

    public function permintaanDiajukan(): HasMany
    {
        return $this->hasMany(PermintaanPersetujuan::class, 'id_pengaju', 'id_pengguna');
    }

    public function permintaanDiperiksa(): HasMany
    {
        return $this->hasMany(PermintaanPersetujuan::class, 'id_pemeriksa', 'id_pengguna');
    }

    public function logAudit(): HasMany
    {
        return $this->hasMany(LogAudit::class, 'id_pelaku', 'id_pengguna');
    }
}
