<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\LogAudit;
use App\Models\Pengguna;
use App\Models\ShiftKasir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminShiftManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_add_edit_and_delete_master_shifts_and_assign_them_to_kasir(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();

        $this->actingAs($superadmin)
            ->get(route('superadmin.accounts'))
            ->assertOk()
            ->assertSee('Kelola Shift Kasir')
            ->assertSee('Nama Shift')
            ->assertSee('Jam Mulai')
            ->assertSee('Jam Selesai')
            ->assertSee('Shift Pagi')
            ->assertSee('update_url');

        // Tambah master shift baru
        $create = $this->actingAs($superadmin)
            ->postJson(route('superadmin.shifts.store'), [
                'nama_shift' => 'Shift Siang',
                'jam_mulai' => '11:00',
                'jam_akhir' => '15:00',
            ])
            ->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('shift.nama_shift', 'Shift Siang')
            ->assertJsonPath('shift.jam_mulai', '11:00')
            ->assertJsonPath('shift.jam_akhir', '15:00');

        $shiftId = (int) $create->json('shift.id');
        $this->assertDatabaseHas('shift_kasir', [
            'id_shift' => $shiftId,
            'nama_shift' => 'Shift Siang',
            'jam_mulai' => '11:00:00',
            ShiftKasir::endTimeColumn() => '15:00:00',
        ]);

        // Edit master shift
        $this->actingAs($superadmin)
            ->putJson(route('superadmin.shifts.update', ['shiftKasir' => $shiftId]), [
                'nama_shift' => 'Shift Siang Plus',
                'jam_mulai' => '10:30',
                'jam_akhir' => '15:30',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('shift.nama_shift', 'Shift Siang Plus')
            ->assertJsonPath('shift.jam_mulai', '10:30')
            ->assertJsonPath('shift.jam_akhir', '15:30');

        $this->assertDatabaseHas('shift_kasir', [
            'id_shift' => $shiftId,
            'nama_shift' => 'Shift Siang Plus',
            'jam_mulai' => '10:30:00',
            ShiftKasir::endTimeColumn() => '15:30:00',
        ]);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'ubah_shift_kasir',
            'tabel_target' => 'shift_kasir',
            'id_target' => $shiftId,
        ]);

        // Validasi: jam sama & duplikat persis ditolak
        $this->actingAs($superadmin)
            ->putJson(route('superadmin.shifts.update', ['shiftKasir' => $shiftId]), [
                'nama_shift' => 'Shift Siang Plus',
                'jam_mulai' => '10:30',
                'jam_akhir' => '10:30',
            ])
            ->assertStatus(422);

        $otherShift = ShiftKasir::query()->where('nama_shift', 'Shift Pagi')->firstOrFail();
        $this->actingAs($superadmin)
            ->putJson(route('superadmin.shifts.update', ['shiftKasir' => $shiftId]), [
                'nama_shift' => $otherShift->nama_shift,
                'jam_mulai' => $otherShift->jamMulaiRingkas(),
                'jam_akhir' => $otherShift->jamAkhirRingkas(),
            ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        // Tambah akun Kasir dengan memilih master shift berdasarkan ID
        $kasirRes = $this->actingAs($superadmin)
            ->postJson(route('superadmin.accounts.store'), [
                'name' => 'Kasir Terjadwal',
                'email' => 'kasir.terjadwal@example.com',
                'phone' => '081211122233',
                'role' => 'Kasir',
                'kasir_shifts' => [
                    [
                        'id' => $shiftId,
                        'nama_shift' => 'Shift Siang Plus',
                        'jam_mulai' => '10:30',
                        'jam_akhir' => '15:30',
                    ],
                ],
                'status' => 'Aktif',
                'password' => 'Rahasia123!',
            ])
            ->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('account.shift_id', $shiftId)
            ->assertJsonPath('account.shift_label', 'Shift Siang Plus (10:30–15:30)');

        $kasir = Pengguna::query()->findOrFail((int) $kasirRes->json('account.id'));
        $this->assertDatabaseHas('pengguna_shift_kasir', [
            'id_pengguna' => $kasir->id_pengguna,
            'id_shift' => $shiftId,
        ]);

        // Edit akun Kasir: pilih master shift lain berdasarkan ID
        $this->actingAs($superadmin)
            ->putJson(route('superadmin.accounts.update', ['pengguna' => $kasir->id_pengguna]), [
                'name' => 'Kasir Terjadwal',
                'email' => 'kasir.terjadwal@example.com',
                'phone' => '081211122233',
                'role' => 'Kasir',
                'kasir_shifts' => [
                    [
                        'id' => $otherShift->id_shift,
                        'nama_shift' => $otherShift->nama_shift,
                        'jam_mulai' => $otherShift->jamMulaiRingkas(),
                        'jam_akhir' => $otherShift->jamAkhirRingkas(),
                    ],
                ],
                'status' => 'Aktif',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('account.shift_id', $otherShift->id_shift);

        $this->assertDatabaseMissing('pengguna_shift_kasir', [
            'id_pengguna' => $kasir->id_pengguna,
            'id_shift' => $shiftId,
        ]);

        // ID shift tidak ditemukan -> ditolak dengan jelas
        $this->actingAs($superadmin)
            ->putJson(route('superadmin.accounts.update', ['pengguna' => $kasir->id_pengguna]), [
                'name' => 'Kasir Terjadwal',
                'email' => 'kasir.terjadwal@example.com',
                'role' => 'Kasir',
                'kasir_shifts' => [
                    [
                        'id' => 999999,
                        'nama_shift' => 'Shift Pagi',
                        'jam_mulai' => '08:00',
                        'jam_akhir' => '16:00',
                    ],
                ],
                'status' => 'Aktif',
            ])
            ->assertStatus(422);

        // Hapus master shift yang sedang dipakai -> relasi dilepas tanpa error FK
        $this->actingAs($superadmin)
            ->putJson(route('superadmin.accounts.update', ['pengguna' => $kasir->id_pengguna]), [
                'name' => 'Kasir Terjadwal',
                'email' => 'kasir.terjadwal@example.com',
                'role' => 'Kasir',
                'kasir_shifts' => [
                    [
                        'id' => $shiftId,
                        'nama_shift' => 'Shift Siang Plus',
                        'jam_mulai' => '10:30',
                        'jam_akhir' => '15:30',
                    ],
                ],
                'status' => 'Aktif',
            ])
            ->assertOk();

        $this->actingAs($superadmin)
            ->deleteJson(route('superadmin.shifts.destroy', ['shiftKasir' => $shiftId]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_id', $shiftId);

        $this->assertNull(ShiftKasir::query()->find($shiftId));
        $this->assertNull($kasir->fresh()->id_shift_kasir);
        $this->assertDatabaseMissing('pengguna_shift_kasir', [
            'id_pengguna' => $kasir->id_pengguna,
            'id_shift' => $shiftId,
        ]);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'hapus_shift_kasir',
            'tabel_target' => 'shift_kasir',
            'id_target' => $shiftId,
        ]);
    }

    public function test_non_superadmin_cannot_manage_master_shifts(): void
    {
        $owner = Pengguna::factory()->peran(Pengguna::PERAN_OWNER)->create();
        $shift = ShiftKasir::query()->firstOrFail();

        $this->actingAs($owner)->postJson(route('superadmin.shifts.store'), [
            'nama_shift' => 'Shift Liar',
            'jam_mulai' => '01:00',
            'jam_akhir' => '05:00',
        ])->assertStatus(403);

        $this->actingAs($owner)->putJson(route('superadmin.shifts.update', ['shiftKasir' => $shift->id_shift]), [
            'nama_shift' => 'Shift Liar',
            'jam_mulai' => '01:00',
            'jam_akhir' => '05:00',
        ])->assertStatus(403);

        $this->actingAs($owner)->deleteJson(route('superadmin.shifts.destroy', ['shiftKasir' => $shift->id_shift]))
            ->assertStatus(403);

        $this->assertDatabaseHas('shift_kasir', ['id_shift' => $shift->id_shift]);
        $this->assertDatabaseMissing('shift_kasir', ['nama_shift' => 'Shift Liar']);
    }
}
