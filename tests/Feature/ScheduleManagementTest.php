<?php

namespace Tests\Feature;

use App\Models\JadwalTutup;
use App\Models\Lapangan;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_close_all_courts_for_a_date_and_booking_slots_are_removed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        Lapangan::create(['nama' => 'Court Lain', 'harga_per_jam' => 175000, 'status' => 'aktif']);
        $date = now()->addDays(3)->toDateString();

        $this->actingAs($admin)->post('/admin/schedules', [
            'tanggal' => $date,
            'catatan' => 'Libur nasional',
        ])->assertRedirect();

        $this->assertDatabaseHas('jadwal_tutup', ['catatan' => 'Libur nasional']);
        $this->assertSame($date, JadwalTutup::firstOrFail()->tanggal->toDateString());
        $availability = $this->actingAs($player)->getJson("/availability?tanggal={$date}&durasi=1");
        $availability->assertOk()->assertJsonCount(2, 'courts')->assertJsonPath('courts.0.closed', true)->assertJsonPath('courts.0.slots', [])->assertJsonPath('courts.1.closed', true)->assertJsonPath('courts.1.slots', []);

        $this->actingAs($player)->post('/booking', [
            'lapangan_id' => Lapangan::where('nama', 'Court Lain')->value('id'),
            'tanggal' => $date,
            'jam_mulai' => '10:00',
            'durasi' => 1,
        ])->assertSessionHasErrors('tanggal');
    }

    public function test_admin_cannot_close_a_date_with_an_active_reservation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        Lapangan::create(['nama' => 'Court Lain', 'harga_per_jam' => 175000, 'status' => 'aktif']);
        $date = now()->addDays(3)->toDateString();
        $this->actingAs($player)->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => $date,
            'jam_mulai' => '10:00',
            'durasi' => 1,
        ])->assertRedirect();

        $this->actingAs($admin)->from('/admin/schedules')->post('/admin/schedules', [
            'tanggal' => $date,
        ])->assertRedirect('/admin/schedules')->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('jadwal_tutup', 0);
    }

    public function test_admin_cannot_close_a_date_reached_by_a_previous_night_reservation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $date = now()->addDays(3);
        Reservasi::create([
            'user_id' => $player->id,
            'lapangan_id' => $court->id,
            'tanggal' => $date->copy()->subDay()->toDateString(),
            'jam_mulai' => '23:00',
            'jam_selesai' => '02:00',
            'total_harga' => 450000,
            'status' => 'disetujui',
        ]);

        $this->actingAs($admin)->from('/admin/schedules')->post('/admin/schedules', [
            'tanggal' => $date->toDateString(),
        ])->assertRedirect('/admin/schedules')->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('jadwal_tutup', 0);
    }

    public function test_existing_reservation_on_a_closed_date_is_preserved_and_shown_to_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $date = now()->addDays(3)->toDateString();
        JadwalTutup::create(['tanggal' => $date]);
        $reservation = Reservasi::create([
            'user_id' => $player->id,
            'lapangan_id' => $court->id,
            'tanggal' => $date,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'total_harga' => 150000,
            'status' => 'disetujui',
        ]);

        $this->actingAs($admin)->get('/admin/schedules')
            ->assertInertia(fn ($page) => $page
                ->where('closures.0.conflicts.0.id', $reservation->id)
                ->where('closures.0.conflicts.0.user.nama', $player->nama)
                ->where('closures.0.conflicts.0.lapangan.nama', $court->nama));

        $this->actingAs($player)->getJson("/availability?tanggal={$date}&durasi=1")
            ->assertOk()
            ->assertJsonPath('courts.0.closed', true)
            ->assertJsonPath('courts.0.slots', []);

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'disetujui']);
    }

    public function test_admin_can_reopen_a_closed_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $closure = JadwalTutup::create(['tanggal' => now()->addDay()->toDateString()]);

        $this->actingAs($admin)->delete("/admin/schedules/{$closure->id}")->assertRedirect();

        $this->assertDatabaseMissing('jadwal_tutup', ['id' => $closure->id]);
    }
}
