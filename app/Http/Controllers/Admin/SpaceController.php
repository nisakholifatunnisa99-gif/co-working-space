<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\Ruangan;
use App\Models\TarifRuangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SpaceController extends Controller
{
    public function index(): View
    {
        $ruangans = Ruangan::query()
            ->with([
                'tarifPerJamAktif',
                'fasilitas',
            ])
            ->withCount('kursiAktif')
            ->orderBy('id_ruangan')
            ->get();

        $spaces = $ruangans->map(function (Ruangan $ruangan) {
            $fasilitasText = $ruangan->fasilitas
                ->pluck('nama_fasilitas')
                ->implode(', ');

            $deskripsi = filled($ruangan->deskripsi)
                ? $ruangan->deskripsi
                : ($fasilitasText ?: 'Ruang kerja nyaman di Pangrango Space.');

            return [
                'id'         => $ruangan->id_ruangan,
                'name'       => $ruangan->nama_ruangan,
                'category'   => $ruangan->isPrivate() ? 'Private' : 'Shared',
                'seats'      => $ruangan->jumlahKursiEfektif(),
                'price'      => $ruangan->hargaPerJam(),
                'desc'       => $deskripsi,
                'image'      => $ruangan->fotoUrl(),
                'edit_url'   => route('admin.spaces.edit', $ruangan->id_ruangan),
                'delete_url' => route('admin.spaces.destroy', $ruangan->id_ruangan),
            ];
        })->values()->all();

        return view('admin.spaces', [
            'spaces' => $spaces,
        ]);
    }

    public function create(): View
    {
        return view('admin.spaces-form', [
            'space'             => null,
            'facilityOptions'   => Fasilitas::query()->orderBy('nama_fasilitas')->get(),
            'menuOptions'       => Menu::query()->orderBy('nama_menu')->get(['id_menu', 'nama_menu']),
            'selectedFacilities'=> [],
            'bonusCatalog'      => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSpace($request);

        DB::transaction(function () use ($request, $validated) {
            $kapasitas = $this->extractPositiveInt($validated['kapasitas'] ?? null, (int) $validated['jumlah_kursi']);
            $jumlahKursi = max(1, (int) $validated['jumlah_kursi']);
            $harga = max(0, (int) $validated['harga_ruangan']);
            $jenis = $this->mapJenisRuangan($validated['jenis_ruangan']);
            $aktif = ($validated['status'] ?? 'Aktif') === 'Aktif';

            $fotoPath = $this->uploadFoto($request);

            $ruangan = Ruangan::create([
                'nama_ruangan'       => $validated['nama_ruangan'],
                'slug'               => $this->generateUniqueSlug($validated['nama_ruangan']),
                'deskripsi'          => $validated['deskripsi'] ?? null,
                'jenis_ruangan'      => $jenis,
                'kapasitas'          => $kapasitas,
                'jumlah_kursi'       => $jumlahKursi,
                'foto_ruangan'       => $fotoPath,
                'harga_ruangan'      => $harga,
                'status_persetujuan' => 'disetujui',
                'status_aktif'       => $aktif,
            ]);

            $this->syncTarifPerJam($ruangan, $harga);
            $this->syncFasilitas($ruangan, $request->input('facilities', []));
            $this->syncBonuses($ruangan, $request->input('bonuses', []));
            $this->ensureDefaultSeats($ruangan, $jumlahKursi);
        });

        return redirect()
            ->route('admin.spaces')
            ->with('success', 'Ruangan baru berhasil disimpan ke database.');
    }

    public function edit(Ruangan $ruangan): View
    {
        $ruangan->load(['tarifPerJamAktif', 'fasilitas', 'menuBonus']);

        $bonusCatalog = $ruangan->menuBonus->map(fn (Menu $m) => [
            'id_menu' => $m->id_menu,
            'name'    => $m->nama_menu,
            'qty'     => (int) ($m->pivot->jumlah_bonus ?? 1),
        ])->values()->all();

        return view('admin.spaces-form', [
            'space'              => $ruangan,
            'facilityOptions'    => Fasilitas::query()->orderBy('nama_fasilitas')->get(),
            'menuOptions'        => Menu::query()->orderBy('nama_menu')->get(['id_menu', 'nama_menu']),
            'selectedFacilities' => $ruangan->fasilitas->pluck('id_fasilitas')->map(fn ($id) => (int) $id)->all(),
            'bonusCatalog'       => $bonusCatalog,
        ]);
    }

    public function update(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $validated = $this->validateSpace($request);

        DB::transaction(function () use ($request, $validated, $ruangan) {
            $kapasitas = $this->extractPositiveInt($validated['kapasitas'] ?? null, (int) $validated['jumlah_kursi']);
            $jumlahKursi = max(1, (int) $validated['jumlah_kursi']);
            $harga = max(0, (int) $validated['harga_ruangan']);
            $jenis = $this->mapJenisRuangan($validated['jenis_ruangan']);
            $aktif = ($validated['status'] ?? 'Aktif') === 'Aktif';

            $fotoPath = $this->uploadFoto($request) ?? $ruangan->foto_ruangan;

            $ruangan->update([
                'nama_ruangan'       => $validated['nama_ruangan'],
                'slug'               => $this->generateUniqueSlug($validated['nama_ruangan'], $ruangan->id_ruangan),
                'deskripsi'          => $validated['deskripsi'] ?? null,
                'jenis_ruangan'      => $jenis,
                'kapasitas'          => $kapasitas,
                'jumlah_kursi'       => $jumlahKursi,
                'foto_ruangan'       => $fotoPath,
                'harga_ruangan'      => $harga,
                'status_persetujuan' => 'disetujui',
                'status_aktif'       => $aktif,
                'versi'              => (int) $ruangan->versi + 1,
            ]);

            $this->syncTarifPerJam($ruangan, $harga);
            $this->syncFasilitas($ruangan, $request->input('facilities', []));
            $this->syncBonuses($ruangan, $request->input('bonuses', []));
        });

        return redirect()
            ->route('admin.spaces')
            ->with('success', 'Data ruangan berhasil diperbarui.');
    }

    public function destroy(Ruangan $ruangan): RedirectResponse
    {
        DB::transaction(function () use ($ruangan) {
            $ruangan->status_aktif = false;
            $ruangan->save();
            $ruangan->delete();
        });

        return redirect()
            ->route('admin.spaces')
            ->with('success', 'Ruangan "' . $ruangan->nama_ruangan . '" berhasil dihapus.');
    }

    private function validateSpace(Request $request): array
    {
        return $request->validate([
            'nama_ruangan'  => ['required', 'string', 'max:150'],
            'deskripsi'     => ['nullable', 'string'],
            'jenis_ruangan' => ['required', 'string', 'max:40'],
            'kapasitas'     => ['nullable', 'string', 'max:50'],
            'jumlah_kursi'  => ['required', 'integer', 'min:1'],
            'harga_ruangan' => ['required', 'integer', 'min:0'],
            'status'        => ['nullable', 'in:Aktif,Nonaktif'],
            'foto_ruangan'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'facilities'    => ['nullable', 'array'],
            'facilities.*'  => ['integer', 'exists:fasilitas,id_fasilitas'],
        ]);
    }

    private function extractPositiveInt(?string $raw, int $fallback): int
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        $value = (int) $digits;

        return $value > 0 ? $value : max(1, $fallback);
    }

    private function mapJenisRuangan(string $input): string
    {
        return Str::contains(Str::lower($input), 'private') ? 'private' : 'shared';
    }

    private function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'ruangan';
        $slug = $base;
        $counter = 2;

        while (
            Ruangan::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id_ruangan', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function uploadFoto(Request $request): ?string
    {
        if (! $request->hasFile('foto_ruangan')) {
            return null;
        }

        $file = $request->file('foto_ruangan');
        $dir = public_path('images/ruangan');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            . '-' . time() . '.' . $file->getClientOriginalExtension();

        $file->move($dir, $filename);

        return 'images/ruangan/' . $filename;
    }

    private function syncTarifPerJam(Ruangan $ruangan, int $harga): void
    {
        $tarif = TarifRuangan::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->where('nama_paket', 'per_jam')
            ->whereNull('berlaku_sampai')
            ->first();

        if ($tarif) {
            $tarif->update([
                'harga_tarif' => $harga,
                'versi'       => (int) $tarif->versi + 1,
            ]);
            return;
        }

        TarifRuangan::create([
            'id_ruangan'      => $ruangan->id_ruangan,
            'nama_paket'      => 'per_jam',
            'harga_tarif'     => $harga,
            'durasi_minimal'  => 60,
            'durasi_maksimal' => 480,
            'berlaku_mulai'   => now(),
        ]);
    }

    private function syncFasilitas(Ruangan $ruangan, array $facilityIds): void
    {
        $ids = collect($facilityIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        $ruangan->fasilitas()->sync($ids);
    }

    private function syncBonuses(Ruangan $ruangan, array $bonuses): void
    {
        DB::table('menu_bonus_ruangan')
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->delete();

        $now = now();
        $rows = [];

        foreach ($bonuses as $bonus) {
            $idMenu = (int) ($bonus['id_menu'] ?? 0);
            $qty = max(1, (int) ($bonus['qty'] ?? 1));

            if ($idMenu <= 0) {
                continue;
            }

            $rows[$idMenu] = [
                'id_ruangan'     => $ruangan->id_ruangan,
                'id_menu'        => $idMenu,
                'jumlah_bonus'   => $qty,
                'status_aktif'   => true,
                'tanggal_dibuat' => $now,
                'tanggal_diubah' => $now,
            ];
        }

        if (! empty($rows)) {
            DB::table('menu_bonus_ruangan')->insert(array_values($rows));
        }
    }

    private function ensureDefaultSeats(Ruangan $ruangan, int $jumlahKursi): void
    {
        if ($ruangan->kursiAktif()->exists()) {
            return;
        }

        $prefix = $ruangan->isPrivate() ? 'P' : 'S';
        $zona = $ruangan->isPrivate() ? 'MEJA PRIVATE' : 'MEJA SHARED';

        for ($i = 1; $i <= $jumlahKursi; $i++) {
            KursiRuangan::create([
                'id_ruangan'   => $ruangan->id_ruangan,
                'kode_kursi'   => $prefix . $ruangan->id_ruangan . '-' . $i,
                'zona_meja'    => $zona,
                'keterangan'   => 'Kursi ' . $i,
                'status_aktif' => true,
            ]);
        }
    }
}
