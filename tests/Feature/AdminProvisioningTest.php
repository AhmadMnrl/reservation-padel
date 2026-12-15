<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_account_can_be_created_with_an_interactive_password_prompt(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Admin name', 'Production Admin')
            ->expectsQuestion('Admin email', 'production-admin@example.test')
            ->expectsQuestion('Password (minimum 12 characters)', 'StrongPassword12!')
            ->expectsQuestion('Confirm password', 'StrongPassword12!')
            ->expectsOutput('Akun admin berhasil dibuat.')
            ->assertExitCode(0);

        $admin = User::where('email', 'production-admin@example.test')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue(password_verify('StrongPassword12!', $admin->password));
    }
}
