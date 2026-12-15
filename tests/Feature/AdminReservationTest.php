<?php

namespace Tests\Feature;

use App\Mail\ReservationStatusMail;
use App\Models\Lapangan;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_a_paid_reservation_manually(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create(['nama' => 'Pemain Contoh']);
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $player->id,
            'lapangan_id' => $court->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'total_harga' => 150000,
            'status' => 'menunggu_persetujuan',
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'paid']);

        $this->actingAs($admin)->post("/admin/reservations/{$reservation->id}/approve")->assertRedirect();
        $this->actingAs($admin)->post("/admin/reservations/{$reservation->id}/approve")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'disetujui']);
        Mail::assertQueued(ReservationStatusMail::class, fn (ReservationStatusMail $mail): bool => $mail->status === 'disetujui');
        Mail::assertQueuedCount(1);
    }

    public function test_admin_cannot_create_a_court_with_fractional_rupiah_price(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from('/admin/courts')->post('/admin/courts', [
            'nama' => 'Fractional Court',
            'harga_per_jam' => '150000.50',
            'status' => 'aktif',
        ])->assertSessionHasErrors('harga_per_jam');

        $this->assertDatabaseMissing('lapangan', ['nama' => 'Fractional Court']);
    }

    public function test_admin_cannot_update_a_court_with_price_outside_database_range(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $court = Lapangan::create(['nama' => 'Court Original', 'harga_per_jam' => 150000, 'status' => 'aktif']);

        $this->actingAs($admin)->from('/admin/courts')->put("/admin/courts/{$court->id}", [
            'nama' => 'Court Updated',
            'harga_per_jam' => '10000000000',
            'status' => 'aktif',
        ])->assertRedirect('/admin/courts')->assertSessionHasErrors('harga_per_jam');

        $this->assertDatabaseHas('lapangan', ['id' => $court->id, 'nama' => 'Court Original', 'harga_per_jam' => 150000]);
    }

    public function test_deleting_a_court_with_reservations_returns_a_notice_instead_of_an_error_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Reserved Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        Reservasi::create([
            'user_id' => $player->id,
            'lapangan_id' => $court->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'total_harga' => 150000,
            'status' => 'disetujui',
        ]);

        $this->actingAs($admin)->from('/admin/courts')->delete("/admin/courts/{$court->id}")
            ->assertRedirect('/admin/courts')
            ->assertSessionHas('error', 'Lapangan tidak dapat dihapus karena sudah memiliki riwayat reservasi.');

        $this->assertDatabaseHas('lapangan', ['id' => $court->id]);
    }

    public function test_admin_cannot_approve_a_reservation_before_payment_is_verified(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $player->id,
            'lapangan_id' => $court->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'total_harga' => 150000,
            'status' => 'pending_payment',
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);

        $this->actingAs($admin)->from('/admin/reservations')
            ->post("/admin/reservations/{$reservation->id}/approve")
            ->assertRedirect('/admin/reservations')
            ->assertSessionHas('error', 'Reservasi belum dapat disetujui. Pastikan pembayaran sudah terverifikasi.');

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'pending_payment']);
    }

    public function test_admin_reservation_list_includes_player_and_payment_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create(['nama' => 'Pemain Detail']);
        $court = Lapangan::create(['nama' => 'Court Detail', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $player->id,
            'lapangan_id' => $court->id,
            'tanggal' => '2026-11-27',
            'jam_mulai' => '19:00',
            'jam_selesai' => '20:00',
            'total_harga' => 150000,
            'status' => 'menunggu_persetujuan',
        ]);
        $reservation->pembayaran()->create([
            'amount' => 150000,
            'status' => 'paid',
            'payment_method' => 'qris',
            'payment_gateway_id' => 'midtrans-detail-123',
            'paid_at' => '2026-11-26 12:30:00',
        ]);

        $this->actingAs($admin)->get('/admin/reservations')
            ->assertInertia(fn ($page) => $page
                ->where('reservations.0.user.nama', 'Pemain Detail')
                ->where('reservations.0.user.email', $player->email)
                ->where('reservations.0.jam_mulai', '19:00')
                ->where('reservations.0.pembayaran.status', 'paid')
                ->where('reservations.0.pembayaran.payment_method', 'qris')
                ->where('reservations.0.pembayaran.payment_gateway_id', 'midtrans-detail-123')
                ->has('reservations.0.pembayaran.paid_at'));
    }
}
