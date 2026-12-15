<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_cannot_create_player_reservations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);

        $this->actingAs($admin)->get('/booking')->assertForbidden();
        $this->actingAs($admin)->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '10:00',
            'durasi' => 1,
        ])->assertForbidden();
    }

    public function test_admin_is_redirected_away_from_public_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/courts')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_booking_time_error_returns_to_form_with_a_field_message(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 12, 12, 0, 0, config('app.timezone')));
        $player = User::factory()->create();
        $court = Lapangan::create(['nama' => 'Court Test', 'harga_per_jam' => 150000, 'status' => 'aktif']);

        $response = $this->actingAs($player)->from('/booking')->post('/booking', [
            'lapangan_id' => $court->id,
            'tanggal' => now()->format('Y-m-d'),
            'jam_mulai' => now()->subHour()->format('H:i'),
            'durasi' => 1,
        ]);

        $response->assertRedirect('/booking')->assertSessionHasErrors('jam_mulai');
        $this->assertDatabaseCount('reservasi', 0);
        Carbon::setTestNow();
    }
}
