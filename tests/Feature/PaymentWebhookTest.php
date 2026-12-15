<?php

namespace Tests\Feature;

use App\Mail\PaymentSuccessMail;
use App\Mail\ReservationStatusMail;
use App\Models\Lapangan;
use App\Models\Reservasi;
use App\Models\User;
use App\Services\Payment\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_settlement_marks_reservation_as_waiting_for_admin_approval_idempotently(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-key']);
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Webhook Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'total_harga' => 150000,
            'status' => 'pending_payment', 'expires_at' => now()->addMinutes(15),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);
        $payload = [
            'order_id' => $reservation->id . '-123',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-123',
            'payment_type' => 'qris',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'sandbox-key');

        $this->postJson('/midtrans/notification', $payload)->assertOk();
        $this->postJson('/midtrans/notification', $payload)->assertOk();

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'menunggu_persetujuan']);
        $this->assertDatabaseHas('pembayaran', ['reservasi_id' => $reservation->id, 'status' => 'paid']);
    }

    public function test_invalid_webhook_signature_is_rejected(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-key']);
        $this->postJson('/midtrans/notification', ['order_id' => '1-123', 'status_code' => '200', 'gross_amount' => '100', 'signature_key' => 'invalid'])->assertForbidden();
    }

    public function test_late_settlement_does_not_reactivate_an_expired_reservation(): void
    {
        Mail::fake();
        config(['services.midtrans.server_key' => 'sandbox-key']);
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Expired Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'total_harga' => 150000,
            'status' => 'pending_payment', 'expires_at' => now()->subMinute(),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);
        $payload = [
            'order_id' => $reservation->id . '-late',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-late',
            'payment_type' => 'qris',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'sandbox-key');

        $this->postJson('/midtrans/notification', $payload)->assertOk();

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'expired']);
        $this->assertDatabaseHas('pembayaran', ['reservasi_id' => $reservation->id, 'status' => 'paid']);
        Mail::assertQueued(ReservationStatusMail::class, fn (ReservationStatusMail $mail): bool => $mail->status === 'expired');
        Mail::assertNotQueued(PaymentSuccessMail::class);
    }

    public function test_midtrans_expiration_queues_one_reservation_expired_email(): void
    {
        Mail::fake();
        config(['services.midtrans.server_key' => 'sandbox-key']);
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Expired Webhook Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'total_harga' => 150000,
            'status' => 'pending_payment', 'expires_at' => now()->addMinutes(15),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);
        $payload = [
            'order_id' => $reservation->id . '-expired',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'expire',
            'transaction_id' => 'midtrans-expired',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'sandbox-key');

        $this->postJson('/midtrans/notification', $payload)->assertOk();
        $this->postJson('/midtrans/notification', $payload)->assertOk();

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'expired']);
        Mail::assertQueued(ReservationStatusMail::class, fn (ReservationStatusMail $mail): bool => $mail->status === 'expired');
        Mail::assertQueuedCount(1);
    }

    public function test_late_settlement_after_expiration_queues_one_reconciliation_email(): void
    {
        Mail::fake();
        config(['services.midtrans.server_key' => 'sandbox-key']);
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Late Payment Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'total_harga' => 150000,
            'status' => 'expired', 'expires_at' => now()->subMinute(),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'expired']);
        $payload = [
            'order_id' => $reservation->id . '-late-expired',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-late-expired',
            'payment_type' => 'qris',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'sandbox-key');

        $this->postJson('/midtrans/notification', $payload)->assertOk();
        $this->postJson('/midtrans/notification', $payload)->assertOk();

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'expired']);
        $this->assertDatabaseHas('pembayaran', ['reservasi_id' => $reservation->id, 'status' => 'paid']);
        Mail::assertQueued(ReservationStatusMail::class, fn (ReservationStatusMail $mail): bool => $mail->status === 'expired');
        Mail::assertQueuedCount(1);
    }

    public function test_webhook_does_not_require_csrf_token(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-key']);
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'CSRF Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'total_harga' => 150000,
            'status' => 'pending_payment', 'expires_at' => now()->addMinutes(15),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);
        $payload = [
            'order_id' => $reservation->id . '-csrf',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-csrf',
            'payment_type' => 'qris',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'sandbox-key');

        $this->postJson('/midtrans/notification', $payload)->assertOk();
    }

    public function test_player_can_check_payment_status_for_owned_reservation(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Status Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'total_harga' => 150000,
            'status' => 'pending_payment', 'expires_at' => now()->addMinutes(15),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);

        $this->actingAs($user)->getJson("/transactions/{$reservation->id}/status")
            ->assertOk()
            ->assertJson(['reservation_status' => 'pending_payment', 'payment_status' => 'pending']);
    }

    public function test_player_can_sync_a_successful_midtrans_payment_from_snap_callback(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Sync Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'tanggal' => now()->addDay(),
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'total_harga' => 150000,
            'status' => 'pending_payment', 'expires_at' => now()->addMinutes(15),
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'pending']);
        $transactionId = 'midtrans-sync-123';
        $this->partialMock(MidtransService::class, function ($mock) use ($transactionId, $reservation): void {
            $mock->shouldReceive('transactionStatus')
                ->once()
                ->with($transactionId)
                ->andReturn([
                    'transaction_id' => $transactionId,
                    'order_id' => $reservation->id . '-123',
                    'gross_amount' => '150000.00',
                    'transaction_status' => 'settlement',
                    'payment_type' => 'qris',
                ]);
        });

        $this->actingAs($user)->postJson("/transactions/{$reservation->id}/sync-status", [
            'transaction_id' => $transactionId,
        ])->assertOk()->assertJson([
            'reservation_status' => 'menunggu_persetujuan',
            'payment_status' => 'paid',
        ]);

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'menunggu_persetujuan']);
        $this->assertDatabaseHas('pembayaran', ['reservasi_id' => $reservation->id, 'status' => 'paid']);
    }
}
