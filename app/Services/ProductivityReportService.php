<?php

namespace App\Services;

use App\Models\LogAudit;
use App\Models\Pengguna;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun laporan produktivitas akun berdasarkan data aktual di tabel
 * `pengguna` dan `log_audit` (tanpa tabel tambahan / data fiktif).
 */
class ProductivityReportService
{
    public const STAFF_ROLES = [
        Pengguna::PERAN_OWNER,
        Pengguna::PERAN_SUPERADMIN,
        Pengguna::PERAN_ADMIN,
        Pengguna::PERAN_FINANCE,
        Pengguna::PERAN_KASIR,
    ];

    /** Jeda maksimal antar aktivitas untuk tetap dihitung sebagai satu sesi aktif (detik). */
    private const IDLE_GAP_SECONDS = 1800;

    private const ACTIVITY_DETAIL_LIMIT = 150;

    /**
     * @param  array{search?: string, role?: ?string, date_start?: ?string, date_end?: ?string}  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters = [], ?string $exportedBy = null): array
    {
        $tz = AvailabilityService::OPERATIONAL_TZ;
        $now = Carbon::now($tz);

        $start = isset($filters['date_start']) && $filters['date_start'] !== ''
            ? Carbon::parse($filters['date_start'], $tz)->startOfDay()
            : null;
        $end = isset($filters['date_end']) && $filters['date_end'] !== ''
            ? Carbon::parse($filters['date_end'], $tz)->endOfDay()
            : null;

        $search = trim((string) ($filters['search'] ?? ''));
        $role = trim((string) ($filters['role'] ?? ''));
        if ($role !== '' && ! in_array($role, self::STAFF_ROLES, true)) {
            $role = '';
        }

        $accountsQuery = Pengguna::query()
            ->whereIn('peran', self::STAFF_ROLES)
            ->where('email', '!=', Pengguna::WALKIN_EMAIL)
            ->orderBy('peran')
            ->orderBy('nama')
            ->orderBy('id_pengguna');

        if ($role !== '') {
            $accountsQuery->where('peran', $role);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $accountsQuery->where(function ($q) use ($like): void {
                $q->where('nama', 'ilike', $like)
                    ->orWhere('email', 'ilike', $like)
                    ->orWhere('peran', 'ilike', $like);
            });
        }

        $accounts = $accountsQuery->get();
        $accountIds = $accounts->pluck('id_pengguna')->map(fn ($id) => (int) $id)->all();

        $logsByUser = [];
        if ($accountIds !== []) {
            $logsQuery = LogAudit::query()
                ->whereNotNull('id_pelaku')
                ->whereIn('id_pelaku', $accountIds)
                ->orderBy('waktu_kejadian')
                ->orderBy('id_log_audit');

            if ($start !== null) {
                $logsQuery->where('waktu_kejadian', '>=', $start);
            }
            if ($end !== null) {
                $logsQuery->where('waktu_kejadian', '<=', $end);
            }

            /** @var Collection<int, LogAudit> $logs */
            $logs = $logsQuery->get();

            foreach ($logs as $log) {
                $logsByUser[(int) $log->id_pelaku][] = $log;
            }
        }

        $rows = [];
        foreach ($accounts as $account) {
            $rows[] = $this->buildAccountRow($account, $logsByUser[(int) $account->id_pengguna] ?? [], $tz, $end ?? $now);
        }

        $totalActiveSeconds = array_sum(array_column($rows, 'active_seconds'));
        $totalActivities = array_sum(array_column($rows, 'activity_count'));
        $activeAccounts = count(array_filter($rows, fn (array $row): bool => $row['activity_count'] > 0));

        $statusCounts = [
            'produktif' => 0,
            'cukup' => 0,
            'kurang' => 0,
            'tidak_aktif' => 0,
        ];
        foreach ($rows as $row) {
            $statusCounts[$row['status_key']]++;
        }

        $periodLabel = $this->periodLabel($start, $end, $tz);
        $filterParts = [];
        if ($role !== '') {
            $filterParts[] = 'Role: '.$this->roleLabel($role);
        }
        if ($search !== '') {
            $filterParts[] = 'Pencarian: '.$search;
        }

        return [
            'rows' => $rows,
            'summary' => [
                'total_accounts' => count($rows),
                'active_accounts' => $activeAccounts,
                'total_activities' => $totalActivities,
                'total_active_seconds' => $totalActiveSeconds,
                'total_active_label' => $this->formatDuration($totalActiveSeconds),
                'avg_active_seconds' => count($rows) > 0 ? (int) round($totalActiveSeconds / count($rows)) : 0,
                'avg_active_label' => $this->formatDuration(count($rows) > 0 ? (int) round($totalActiveSeconds / count($rows)) : 0),
                'status_counts' => $statusCounts,
            ],
            'filters' => [
                'search' => $search,
                'role' => $role,
                'date_start' => $start?->format('Y-m-d'),
                'date_end' => $end?->format('Y-m-d'),
            ],
            'roleOptions' => collect(self::STAFF_ROLES)
                ->map(fn (string $r): array => ['value' => $r, 'label' => $this->roleLabel($r)])
                ->values()
                ->all(),
            'periodLabel' => $periodLabel,
            'filterSummary' => $filterParts !== [] ? implode(' · ', $filterParts) : 'Semua Akun Staf',
            'exportedAt' => $now->locale('id')->translatedFormat('d M Y, H:i').' WIB',
            'exportedBy' => $exportedBy ?? 'Owner',
            'statusLegend' => [
                ['key' => 'produktif', 'label' => 'Produktif', 'rule' => '≥ 4 jam aktif & ≥ 10 aktivitas'],
                ['key' => 'cukup', 'label' => 'Cukup Produktif', 'rule' => '≥ 1 jam aktif & ≥ 4 aktivitas'],
                ['key' => 'kurang', 'label' => 'Kurang Produktif', 'rule' => 'Ada aktivitas, di bawah ambang batas'],
                ['key' => 'tidak_aktif', 'label' => 'Tidak Aktif', 'rule' => 'Belum ada aktivitas tercatat pada periode'],
            ],
            'activitySourceNote' => 'Data dihitung dari log_audit (termasuk sesi login/logout & aktivitas sistem). '
                .'Sesi aktif: pasangan login–logout, atau rentang aktivitas beruntun dengan jeda ≤ 30 menit untuk log historis.',
        ];
    }

    /**
     * @param  list<LogAudit>  $logs
     * @return array<string, mixed>
     */
    private function buildAccountRow(Pengguna $account, array $logs, string $tz, Carbon $periodEnd): array
    {
        $tz = $tz === '' ? AvailabilityService::OPERATIONAL_TZ : $tz;
        $events = [];
        $activities = [];

        foreach ($logs as $log) {
            $at = $log->waktu_kejadian?->copy()->timezone($tz);
            if ($at === null) {
                continue;
            }

            $aksiRaw = (string) $log->aksi;
            $events[] = ['at' => $at, 'aksi_raw' => $aksiRaw];

            if (count($activities) < self::ACTIVITY_DETAIL_LIMIT) {
                $activities[] = [
                    'id' => (int) $log->id_log_audit,
                    'waktu' => $at->locale('id')->translatedFormat('d M Y, H:i'),
                    'aksi' => ucfirst(str_replace('_', ' ', $aksiRaw)),
                    'aksi_raw' => $aksiRaw,
                    'modul' => $this->formatModuleLabel((string) $log->modul),
                    'target' => trim((string) $log->tabel_target).($log->id_target ? ' #'.$log->id_target : ''),
                    'detail' => $this->buildAuditDetail($log),
                    'ip' => (string) ($log->alamat_ip ?: '-'),
                ];
            }
        }

        usort($events, fn (array $a, array $b): int => $a['at']->getTimestamp() <=> $b['at']->getTimestamp());

        $activeSeconds = $this->computeActiveSeconds($events, $periodEnd, $tz);
        $activeMinutes = $activeSeconds / 60;
        $activityCount = count($events);

        if ($activityCount === 0) {
            $statusKey = 'tidak_aktif';
            $statusLabel = 'Tidak Aktif';
        } elseif ($activeMinutes >= 240 && $activityCount >= 10) {
            $statusKey = 'produktif';
            $statusLabel = 'Produktif';
        } elseif ($activeMinutes >= 60 && $activityCount >= 4) {
            $statusKey = 'cukup';
            $statusLabel = 'Cukup Produktif';
        } else {
            $statusKey = 'kurang';
            $statusLabel = 'Kurang Produktif';
        }

        $first = $events[0]['at'] ?? null;
        $last = $events[count($events) - 1]['at'] ?? null;

        return [
            'id' => (int) $account->id_pengguna,
            'nama' => (string) $account->nama,
            'email' => (string) $account->email,
            'role' => $this->roleLabel((string) $account->peran),
            'role_key' => (string) $account->peran,
            'status_akun' => (bool) $account->status_aktif ? 'Aktif' : 'Nonaktif',
            'mulai_aktif' => $first?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Belum ada aktivitas',
            'mulai_aktif_iso' => $first?->format('Y-m-d H:i') ?? '',
            'terakhir_aktif' => $last?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Belum ada aktivitas',
            'terakhir_aktif_iso' => $last?->format('Y-m-d H:i') ?? '',
            'active_seconds' => $activeSeconds,
            'active_minutes' => (int) round($activeMinutes),
            'total_waktu_aktif' => $this->formatDuration($activeSeconds),
            'activity_count' => $activityCount,
            'status_key' => $statusKey,
            'status_produktivitas' => $statusLabel,
            'activities' => array_reverse($activities),
        ];
    }

    /**
     * Menghitung durasi aktif dari event log_audit:
     * - Sesi login/logout dihitung dari selisih waktu login hingga logout.
     * - Log historis tanpa login/logout dikelompokkan dalam jendela aktivitas
     *   beruntun (jeda ≤ 30 menit) agar tidak mengarang durasi dari satu baris log.
     *
     * @param  list<array{at: Carbon, aksi_raw: string}>  $events
     */
    private function computeActiveSeconds(array $events, Carbon $periodEnd, string $tz): int
    {
        $seconds = 0;
        $openLoginAt = null;
        $windowStart = null;
        $windowEnd = null;

        $closeWindow = static function () use (&$seconds, &$windowStart, &$windowEnd): void {
            if ($windowStart !== null && $windowEnd !== null) {
                $seconds += max(0, $windowEnd->getTimestamp() - $windowStart->getTimestamp());
            }
            $windowStart = null;
            $windowEnd = null;
        };

        foreach ($events as $event) {
            $at = $event['at'];
            $aksi = strtolower($event['aksi_raw']);

            if ($aksi === 'login') {
                $closeWindow();
                if ($openLoginAt === null) {
                    $openLoginAt = $at;
                }
                continue;
            }

            if ($aksi === 'logout') {
                if ($openLoginAt !== null) {
                    $seconds += max(0, $at->getTimestamp() - $openLoginAt->getTimestamp());
                    $openLoginAt = null;
                } else {
                    $closeWindow();
                }
                continue;
            }

            if ($openLoginAt !== null) {
                continue;
            }

            if ($windowEnd !== null && ($at->getTimestamp() - $windowEnd->getTimestamp()) > self::IDLE_GAP_SECONDS) {
                $closeWindow();
            }

            if ($windowStart === null) {
                $windowStart = $at;
            }
            $windowEnd = $at;
        }

        if ($openLoginAt !== null) {
            $cap = Carbon::now($tz)->lessThan($periodEnd) ? Carbon::now($tz) : $periodEnd;
            $seconds += max(0, $cap->getTimestamp() - $openLoginAt->getTimestamp());
        }
        $closeWindow();

        return $seconds;
    }

    private function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0m';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return "{$hours}j ".str_pad((string) $minutes, 2, '0', STR_PAD_LEFT).'m';
        }

        return max(1, $minutes).'m';
    }

    private function periodLabel(?Carbon $start, ?Carbon $end, string $tz): string
    {
        $fmt = static fn (Carbon $c): string => $c->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y');

        if ($start !== null && $end !== null) {
            return $fmt($start).' – '.$fmt($end);
        }
        if ($start !== null) {
            return 'Sejak '.$fmt($start);
        }
        if ($end !== null) {
            return 'Hingga '.$fmt($end);
        }

        return 'Semua Data';
    }

    private function roleLabel(string $peran): string
    {
        return match ($peran) {
            Pengguna::PERAN_OWNER => 'Owner',
            Pengguna::PERAN_SUPERADMIN => 'Super Admin',
            Pengguna::PERAN_ADMIN => 'Admin',
            Pengguna::PERAN_FINANCE => 'Finance',
            Pengguna::PERAN_KASIR => 'Kasir',
            Pengguna::PERAN_PELANGGAN => 'Customer',
            default => ucfirst($peran),
        };
    }

    private function formatModuleLabel(string $modul): string
    {
        $clean = trim($modul);

        return $clean === '' ? 'Sistem' : ucwords(str_replace(['_', '-'], ' ', $clean));
    }

    private function buildAuditDetail(LogAudit $log): string
    {
        $target = trim((string) $log->tabel_target).($log->id_target ? ' #'.$log->id_target : '');
        $parts = [];

        if ($target !== '') {
            $parts[] = "Target: {$target}";
        }

        $payload = is_array($log->nilai_baru) && $log->nilai_baru !== []
            ? ['Perubahan', $log->nilai_baru]
            : (is_array($log->nilai_lama) && $log->nilai_lama !== [] ? ['Data sebelumnya', $log->nilai_lama] : null);

        if ($payload !== null) {
            $summary = collect($payload[1])
                ->take(4)
                ->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)))
                ->implode(', ');
            $parts[] = $payload[0].': '.$summary;
        }

        if ($parts === []) {
            return ucfirst(str_replace('_', ' ', (string) $log->aksi))
                .' pada modul '.$this->formatModuleLabel((string) $log->modul).'.';
        }

        return implode(' · ', $parts);
    }
}
