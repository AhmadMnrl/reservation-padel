<?php

namespace Tests\Feature;

use App\Mail\ReservationCreatedMail;
use App\Models\JadwalTutup;
use App\Models\Lapangan;
use App\Models\Reservasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_reservation_with_server_calculated_price(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $date = now(config('app.timezone'))->addDay()->toDateString();

        $response = $this->actingAs($user)->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => $date,
            'jam_mulai' => '10:00',
            'durasi' => 2,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reservasi', ['user_id' => $user->id, 'total_harga' => 300000, 'status' => 'pending_payment']);
        $this->assertDatabaseHas('pembayaran', ['amount' => 300000, 'status' => 'pending']);
        $this->assertSame($date, Reservasi::firstOrFail()->tanggal->toDateString());
        Mail::assertQueued(ReservationCreatedMail::class);
    }

    public function test_booking_rejects_a_fractional_hourly_price(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Fractional Court', 'harga_per_jam' => 150000.50, 'status' => 'aktif']);

        $this->actingAs($user)->from('/booking')->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => now(config('app.timezone'))->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'durasi' => 1,
        ])->assertSessionHasErrors('lapangan_id');

        $this->assertDatabaseCount('reservasi', 0);
    }

    public function test_booking_date_minimum_uses_the_application_timezone(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 15, 0, 15, 0, config('app.timezone')));
        $user = User::factory()->create();

        $this->actingAs($user)->get('/booking')
            ->assertInertia(fn ($page) => $page->where('today', '2026-11-15'));

        Carbon::setTestNow();
    }

    public function test_reservation_date_is_serialized_as_a_date_only_value(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id,
            'lapangan_id' => $court->id,
            'tanggal' => '2026-11-26',
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'total_harga' => 150000,
            'status' => 'disetujui',
        ]);
        $reservation->pembayaran()->create([
            'amount' => 150000,
            'status' => 'paid',
            'payment_method' => 'qris',
            'payment_gateway_id' => 'midtrans-user-detail-123',
            'paid_at' => '2026-11-26 12:30:00',
        ]);

        $this->actingAs($user)->get('/transactions')
            ->assertInertia(fn ($page) => $page->where('transactions.0.tanggal', '2026-11-26'));

        $this->actingAs($user)->get("/transactions/{$reservation->id}")
            ->assertInertia(fn ($page) => $page
                ->where('transaction.tanggal', '2026-11-26')
                ->where('transaction.user.nama', $user->nama)
                ->where('transaction.user.email', $user->email)
                ->where('transaction.pembayaran.status', 'paid')
                ->where('transaction.pembayaran.payment_method', 'qris')
                ->where('transaction.pembayaran.payment_gateway_id', 'midtrans-user-detail-123')
                ->has('transaction.pembayaran.paid_at'));
    }

    public function test_overlapping_active_reservation_is_rejected(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $payload = ['lapangan_id' => $court->id, 'tanggal' => now()->addDay()->format('Y-m-d'), 'jam_mulai' => '10:00', 'durasi' => 2];

        $this->actingAs($first)->post('/booking', $payload)->assertRedirect();
        $this->actingAs($second)->post('/booking', [...$payload, 'jam_mulai' => '11:00'])->assertSessionHasErrors('slot');
        $this->assertDatabaseCount('reservasi', 1);
    }

    public function test_availability_lists_active_courts_and_excludes_reserved_slots(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $date = now()->addDay()->format('Y-m-d');

        $this->actingAs($user)->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => $date,
            'jam_mulai' => '10:00',
            'durasi' => 2,
        ])->assertRedirect();

        $response = $this->actingAs($user)->getJson("/availability?tanggal={$date}&durasi=1");

        $response->assertOk()->assertJsonPath('courts.0.nama', 'Court Test');
        $this->assertNotContains('10:00', $response->json('courts.0.slots'));
        $this->assertNotContains('11:00', $response->json('courts.0.slots'));
    }

    public function test_today_availability_starts_at_the_current_hour(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 12, 22, 4, 0, 'Asia/Jakarta'));
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);

        $response = $this->actingAs($user)->getJson('/availability?tanggal=2026-11-12&durasi=1');

        $response->assertOk();
        $slots = $response->json('courts.0.slots');
        $this->assertNotContains('21:00', $slots);
        $this->assertContains('22:00', $slots);
        Carbon::setTestNow();
    }

    public function test_today_can_be_booked_at_23_for_one_hour_until_midnight(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 12, 23, 0, 0, 'Asia/Jakarta'));
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Late Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);

        $availability = $this->actingAs($user)->getJson('/availability?tanggal=2026-11-12&durasi=1');
        $availability->assertOk();
        $this->assertContains('23:00', $availability->json('courts.0.slots'));

        $this->actingAs($user)->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => '2026-11-12',
            'jam_mulai' => '23:00',
            'durasi' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('reservasi', ['lapangan_id' => $court->id, 'jam_mulai' => '23:00:00', 'jam_selesai' => '00:00:00']);
        Carbon::setTestNow();
    }

    public function test_booking_can_cross_midnight_and_blocks_the_next_days_early_slot(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Night Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $date = now()->addDay()->format('Y-m-d');

        $this->actingAs($user)->post('/booking', [
            'lapangan_id' => $court->id, 'tanggal' => $date, 'jam_mulai' => '23:00', 'durasi' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('reservasi', ['jam_mulai' => '23:00:00', 'jam_selesai' => '02:00:00']);
        $this->actingAs($other)->post('/booking', [
            'lapangan_id' => $court->id, 'tanggal' => $date, 'jam_mulai' => '22:00', 'durasi' => 2,
        ])->assertSessionHasErrors('slot');
    }

    public function test_availability_and_booking_block_slots_that_reach_a_closed_date(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $bookingDate = now()->addDays(3)->toDateString();
        $closedDate = now()->addDays(4)->toDateString();
        JadwalTutup::create(['tanggal' => $closedDate]);

        $this->actingAs($user)->get('/booking')
            ->assertInertia(fn ($page) => $page->where('closedDates', [$closedDate]));

        $oneHourSlots = $this->actingAs($user)->getJson("/availability?tanggal={$bookingDate}&durasi=1")
            ->assertOk()
            ->json('courts.0.slots');
        $this->assertContains('22:00', $oneHourSlots);
        $this->assertNotContains('23:00', $oneHourSlots);

        $threeHourSlots = $this->actingAs($user)->getJson("/availability?tanggal={$bookingDate}&durasi=3")
            ->assertOk()
            ->json('courts.0.slots');
        $this->assertContains('20:00', $threeHourSlots);
        $this->assertNotContains('21:00', $threeHourSlots);

        $this->actingAs($user)->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => $bookingDate,
            'jam_mulai' => '23:00',
            'durasi' => 1,
        ])->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('reservasi', 0);
    }

    public function test_user_cannot_view_another_users_transaction(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = $this->actingAs($owner)->post('/booking', [
            'lapangan_id' => $court->id, 'tanggal' => now()->addDay()->format('Y-m-d'), 'jam_mulai' => '10:00', 'durasi' => 1,
        ])->getSession()->get('success');

        $reservationId = \App\Models\Reservasi::firstOrFail()->id;
        $this->actingAs($other)->get("/transactions/{$reservationId}")->assertForbidden();
    }

    public function test_player_cannot_cancel_a_paid_reservation_waiting_for_admin_approval(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $reservation = Reservasi::create([
            'user_id' => $user->id,
            'lapangan_id' => $court->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'total_harga' => 150000,
            'status' => 'menunggu_persetujuan',
        ]);
        $reservation->pembayaran()->create(['amount' => 150000, 'status' => 'paid']);

        $this->actingAs($user)->post("/reservations/{$reservation->id}/cancel")->assertUnprocessable();

        $this->assertDatabaseHas('reservasi', ['id' => $reservation->id, 'status' => 'menunggu_persetujuan']);
        $this->assertDatabaseHas('pembayaran', ['reservasi_id' => $reservation->id, 'status' => 'paid']);
    }

    public function test_dashboard_counts_future_reservations_using_database_date(): void
    {
        $user = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Dashboard Court', 'harga_per_jam' => 150000, 'status' => 'aktif']);
        $this->actingAs($user)->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '10:00',
            'durasi' => 2,
        ])->assertRedirect();
        $reservation = Reservasi::firstOrFail();
        $reservation->update(['status' => 'disetujui']);

        $this->actingAs($user)->get('/dashboard')
            ->assertInertia(fn ($page) => $page->where('stats.upcoming', 1)->where('stats.played_hours', 0));
    }
}
