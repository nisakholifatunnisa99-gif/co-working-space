<?php

namespace App\Services;

use App\Models\LogAudit;
use App\Models\Pengguna;

class AuditLogService
{
    public function record(
        string $aksi,
        string $modul,
        ?Pengguna $pelaku = null,
        ?string $tabelTarget = null,
        ?int $idTarget = null,
        ?array $nilaiLama = null,
        ?array $nilaiBaru = null,
        ?string $alamatIp = null
    ): LogAudit {
        $ip = $alamatIp ?? request()?->ip();
        if ($ip !== null && filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $ip = null;
        }

        return LogAudit::query()->create([
            'id_pelaku' => $pelaku?->id_pengguna,
            'aksi' => $aksi,
            'modul' => $modul,
            'tabel_target' => $tabelTarget,
            'id_target' => $idTarget,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alamat_ip' => $ip,
            'waktu_kejadian' => now(),
        ]);
    }
}
