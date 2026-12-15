<?php

namespace Tests\Feature;

use App\Mail\ReservationStatusMail;
use App\Models\Lapangan;
use App\Models\Reservasi;
use App\Models\User;
use App\Services\Booking\ExpirePendingReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationExpirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_expiring_a_pending_reservation_also_expires_its_payment(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Expiry Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id,
            'lapangan_id' => $court->id,
            'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'total_harga' => 150000,
            'status' => 'pending_payment',
            'expires_at' => now()->subMinute(),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);

        $this->assertTrue(app(ExpirePendingReservation::class)->expireIfDue($reservation->id));
        $this->assertFalse(app(ExpirePendingReservation::class)->expireIfDue($reservation->id));

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'expired']);
        $this->assertDatabaseHas('pembayaran', ['reservasi_id' => $reservation->id, 'status' => 'expired']);
        Mail::assertQueued(ReservationStatusMail::class, fn (ReservationStatusMail $mail): bool => $mail->status === 'expired');
        Mail::assertQueuedCount(1);
    }

    public function test_player_cannot_start_payment_after_reservation_expiry(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Expired Pay Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id,
            'lapangan_id' => $court->id,
            'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'total_harga' => 150000,
            'status' => 'pending_payment',
            'expires_at' => now()->subMinute(),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);

        $this->actingAs($user)->post("/transactions/{$reservation->id}/pay")->assertUnprocessable();

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'expired']);
        $this->assertDatabaseHas('pembayaran', ['reservasi_id' => $reservation->id, 'status' => 'expired']);
    }
}
