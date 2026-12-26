<?php

namespace App\Services;

use App\Models\KursiRuangan;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class TableQrService
{
    public const SESSION_KEY = 'scanned_table';

    public const CAFE_TABLE_COUNT = 12;

    public const CAFE_INDOOR_LIMIT = 8;

    /**
     * Seluruh katalog meja & kursi yang valid untuk QR/Barcode Scan.
     *
     * @return array<int, array{
     *     code: string,
     *     label: string,
     *     area: string,
     *     zone: string,
     *     service_type: string,
     *     room_type: string,
     *     room_id: ?int,
     *     seat_code: string,
     *     scan_url: string
     * }>
     */
    public function catalog(): array
    {
        return array_values(array_merge(
            $this->cafeCatalog(),
            $this->coworkSeatCatalog(),
        ));
    }

    /**
     * Katalog meja Area Cafe (MEJA-01 s.d. MEJA-12).
     *
     * @return array<int, array{
     *     code: string,
     *     label: string,
     *     area: string,
     *     zone: string,
     *     service_type: string,
     *     room_type: string,
     *     room_id: ?int,
     *     seat_code: string,
     *     scan_url: string
     * }>
     */
    public function cafeCatalog(): array
    {
        $tables = [];

        for ($number = 1; $number <= self::CAFE_TABLE_COUNT; $number++) {
            $padded = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
            $code = 'MEJA-'.$padded;
            $isIndoor = $number <= self::CAFE_INDOOR_LIMIT;
            $zoneNumber = $isIndoor ? $number : ($number - self::CAFE_INDOOR_LIMIT);
            $zoneCode = ($isIndoor ? 'IN-' : 'OUT-').str_pad((string) $zoneNumber, 2, '0', STR_PAD_LEFT);

            $tables[] = [
                'code' => $code,
                'label' => 'Meja '.$padded,
                'menu_code' => $zoneCode,
                'menu_label' => 'Meja '.$zoneCode,
                'area' => $isIndoor ? 'Area Cafe Indoor' : 'Area Cafe Outdoor',
                'zone' => $isIndoor ? 'Indoor' : 'Outdoor',
                'service_type' => 'cafe',
                'room_type' => 'cafe',
                'room_id' => null,
                'seat_code' => $code,
                'scan_url' => $this->scanUrlFor($code),
            ];
        }

        return $tables;
    }

    /**
     * Katalog kursi Shared Workspace aktif yang disetujui dari database.
     *
     * @return array<int, array{
     *     code: string,
     *     label: string,
     *     area: string,
     *     zone: string,
     *     service_type: string,
     *     room_type: string,
     *     room_id: ?int,
     *     seat_code: string,
     *     scan_url: string
     * }>
     */
    public function coworkSeatCatalog(): array
    {
        $seats = KursiRuangan::query()
            ->where('status_aktif', true)
            ->whereHas('ruangan', function ($query): void {
                $query->where('status_aktif', true)
                    ->where('status_persetujuan', 'disetujui')
                    ->where('jenis_ruangan', 'shared');
            })
            ->with('ruangan')
            ->orderBy('id_ruangan')
            ->orderBy('kode_kursi')
            ->get();

        $catalog = [];
        $seenCodes = [];

        foreach ($seats as $kursi) {
            $code = strtoupper(trim((string) $kursi->kode_kursi));
            if ($code === '' || isset($seenCodes[$code])) {
                continue;
            }
            $seenCodes[$code] = true;

            $roomName = (string) ($kursi->ruangan?->nama_ruangan ?? 'Shared Space');
            $zone = filled($kursi->zona_meja) ? (string) $kursi->zona_meja : 'Shared Space';

            $catalog[] = [
                'code' => $code,
                'label' => 'Kursi '.$code,
                'area' => $roomName,
                'zone' => $zone,
                'service_type' => 'cowork',
                'room_type' => 'shared',
                'room_id' => (int) $kursi->id_ruangan,
                'seat_code' => $code,
                'scan_url' => $this->scanUrlFor($code),
            ];
        }

        return $catalog;
    }

    /**
     * Validasi dan resolusi kode meja mentah atau URL hasil scan QR/Barcode.
     *
     * @return ?array{
     *     code: string,
     *     label: string,
     *     area: string,
     *     zone: string,
     *     service_type: string,
     *     room_type: string,
     *     room_id: ?int,
     *     seat_code: string,
     *     scan_url: string
     * }
     */
    public function resolveTable(string $rawCode): ?array
    {
        $input = trim($rawCode);
        if ($input === '' || strlen($input) > 500) {
            return null;
        }

        $candidate = $this->extractCandidateCode($input);
        if ($candidate === null) {
            return null;
        }

        $normalized = $this->normalizeCode($candidate);
        if ($normalized === null) {
            return null;
        }

        foreach ($this->catalog() as $item) {
            if (strcasecmp($item['code'], $normalized) === 0) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Kunci meja hasil scan di session pengguna.
     *
     * @param  array<string, mixed>  $table
     * @return array<string, mixed>
     */
    public function lockInSession(Request $request, array $table): array
    {
        $code = (string) $table['code'];

        $locked = [
            'code' => $code,
            'label' => (string) ($table['label'] ?? $code),
            'area' => (string) ($table['area'] ?? 'Area Cafe Indoor'),
            'zone' => (string) ($table['zone'] ?? 'Indoor'),
            'service_type' => (string) ($table['service_type'] ?? 'cafe'),
            'room_type' => (string) ($table['room_type'] ?? 'cafe'),
            'room_id' => isset($table['room_id']) ? (int) $table['room_id'] : null,
            'seat_code' => (string) ($table['seat_code'] ?? $code),
            'scan_url' => (string) ($table['scan_url'] ?? $this->scanUrlFor($code)),
            'locked' => true,
            'scanned_at' => now()->toIso8601String(),
        ];

        $request->session()->put(self::SESSION_KEY, $locked);

        return $locked;
    }

    /**
     * Ambil data meja terkunci dari session jika ada.
     *
     * @return ?array<string, mixed>
     */
    public function getLockedTable(Request $request): ?array
    {
        if (! $request->hasSession()) {
            return null;
        }

        $data = $request->session()->get(self::SESSION_KEY);
        if (! is_array($data)) {
            return null;
        }

        if (($data['locked'] ?? false) !== true || blank($data['code'] ?? null)) {
            return null;
        }

        return $data;
    }

    /**
     * Cek apakah nomor meja sedang terkunci oleh hasil scan QR/Barcode.
     */
    public function isLocked(Request $request): bool
    {
        return $this->getLockedTable($request) !== null;
    }

    /**
     * Hapus kunci meja dari session (internal / keperluan sistem saja).
     */
    public function clearLock(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->forget(self::SESSION_KEY);
        }
    }

    /**
     * Paksa nilai lokasi/meja otoritatif dari session jika sudah terkunci,
     * sehingga manipulasi POST (nomor_meja/table_number/seat/location) selalu diabaikan.
     *
     * @return array{
     *     locked: bool,
     *     code: ?string,
     *     label: ?string,
     *     area: ?string,
     *     location: ?string,
     *     table: ?string,
     *     seat: ?string,
     *     service_type: ?string,
     *     room_type: ?string,
     *     room_id: ?int,
     *     scanned_at: ?string
     * }
     */
    public function enforceTableSelection(
        Request $request,
        ?string $submittedLocation,
        ?string $submittedTable,
        ?string $submittedServiceType = null,
        ?int $submittedRoomId = null,
    ): array {
        $locked = $this->getLockedTable($request);

        if ($locked !== null) {
            return [
                'locked' => true,
                'code' => (string) $locked['code'],
                'label' => (string) ($locked['label'] ?? $locked['code']),
                'area' => (string) ($locked['area'] ?? 'Area Cafe Indoor'),
                'location' => (string) ($locked['area'] ?? 'Area Cafe Indoor'),
                'table' => (string) $locked['code'],
                'seat' => (string) ($locked['seat_code'] ?? $locked['code']),
                'service_type' => (string) ($locked['service_type'] ?? 'cafe'),
                'room_type' => (string) ($locked['room_type'] ?? 'cafe'),
                'room_id' => isset($locked['room_id']) ? (int) $locked['room_id'] : null,
                'scanned_at' => isset($locked['scanned_at']) ? (string) $locked['scanned_at'] : null,
            ];
        }

        $cleanLocation = filled($submittedLocation) ? trim((string) $submittedLocation) : null;
        $cleanTable = filled($submittedTable) ? trim((string) $submittedTable) : null;

        return [
            'locked' => false,
            'code' => $cleanTable,
            'label' => $cleanTable,
            'area' => $cleanLocation,
            'location' => $cleanLocation,
            'table' => $cleanTable,
            'seat' => $cleanTable,
            'service_type' => filled($submittedServiceType) ? trim((string) $submittedServiceType) : null,
            'room_type' => null,
            'room_id' => $submittedRoomId,
            'scanned_at' => null,
        ];
    }

    /**
     * Tentukan URL halaman pemesanan menu yang sesuai untuk aktor saat ini.
     */
    public function redirectUrlForActor(Request $request): string
    {
        $user = $request->user();

        if ($user instanceof Pengguna && $user->peran === Pengguna::PERAN_PELANGGAN) {
            return Route::has('customer.menu')
                ? route('customer.menu')
                : url('/dashboard/pesan-menu');
        }

        return Route::has('guest.order.menu')
            ? route('guest.order.menu')
            : url('/pesan/menu');
    }

    /**
     * Bangun URL scan resmi untuk satu kode meja/kursi.
     */
    public function scanUrlFor(string $code): string
    {
        if (Route::has('table.qr.enter')) {
            return route('table.qr.enter', ['tableCode' => $code]);
        }

        return url('/meja/'.rawurlencode($code).'/pesan');
    }

    private function extractCandidateCode(string $input): ?string
    {
        // Format URL atau path: .../meja/MEJA-01/pesan atau .../meja/A1
        if (preg_match('~(?:^|/)meja/([A-Za-z0-9_-]{1,32})(?:/pesan)?(?:/|\?|#|$)~i', $input, $matches) === 1) {
            return $matches[1];
        }

        // URL penuh dengan query parameter (?meja=MEJA-01 atau ?table=MEJA-01)
        if (preg_match('~^https?://~i', $input) === 1) {
            $queryString = parse_url($input, PHP_URL_QUERY);
            if (! is_string($queryString) || $queryString === '') {
                return null;
            }

            parse_str($queryString, $params);
            foreach (['meja', 'table', 'table_code', 'tableCode', 'code'] as $key) {
                if (isset($params[$key]) && is_string($params[$key]) && trim($params[$key]) !== '') {
                    return trim($params[$key]);
                }
            }

            return null;
        }

        // Input kode langsung — tolak karakter aneh / potensi injection
        if (preg_match('/^[A-Za-z0-9 _-]{1,32}$/', $input) !== 1) {
            return null;
        }

        return $input;
    }

    private function normalizeCode(string $candidate): ?string
    {
        $clean = strtoupper(trim($candidate));
        if ($clean === '') {
            return null;
        }

        // Alias meja cafe indoor: IN-01..IN-08, IN1..IN8
        if (preg_match('/^IN[\s_-]?0*(\d{1,2})$/', $clean, $matches) === 1) {
            $number = (int) $matches[1];
            if ($number < 1 || $number > self::CAFE_INDOOR_LIMIT) {
                return null;
            }

            return 'MEJA-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT);
        }

        // Alias meja cafe outdoor: OUT-01..OUT-04, OUT1..OUT4
        $outdoorCount = self::CAFE_TABLE_COUNT - self::CAFE_INDOOR_LIMIT;
        if (preg_match('/^OUT[\s_-]?0*(\d{1,2})$/', $clean, $matches) === 1) {
            $number = (int) $matches[1];
            if ($number < 1 || $number > $outdoorCount) {
                return null;
            }

            return 'MEJA-'.str_pad((string) (self::CAFE_INDOOR_LIMIT + $number), 2, '0', STR_PAD_LEFT);
        }

        // Alias meja cafe: MEJA-01, MEJA-1, MEJA 01, MEJA01, M1, M01..M12
        if (preg_match('/^(?:MEJA|M)[\s_-]?0*(\d{1,2})$/', $clean, $matches) === 1) {
            $number = (int) $matches[1];
            if ($number < 1 || $number > self::CAFE_TABLE_COUNT) {
                return null;
            }

            return 'MEJA-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT);
        }

        // Alias kursi coworking: KURSI-A1, SEAT-A1, A1
        if (preg_match('/^(?:KURSI|SEAT)[\s_-]?([A-Z0-9-]+)$/', $clean, $matches) === 1) {
            return $matches[1];
        }

        return $clean;
    }
}
