<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_development_admin_and_player_accounts_are_seeded_as_verified(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@padel.space')->firstOrFail();
        $player = User::where('email', 'player@padel.space')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->hasVerifiedEmail());
        $this->assertTrue(Hash::check('AdminTest123!', $admin->password));

        $this->assertSame('user', $player->role);
        $this->assertTrue($player->hasVerifiedEmail());
        $this->assertTrue(Hash::check('PlayerTest123!', $player->password));
    }
}
