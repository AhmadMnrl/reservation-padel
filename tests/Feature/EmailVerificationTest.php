<?php

namespace Tests\Feature;

use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_a_verification_email_and_does_not_verify_the_address_automatically(): void
    {
        Notification::fake();

        $this->post('/register', [
            'nama' => 'Pemain Baru',
            'email' => 'pemain@example.test',
            'password' => 'StrongPassword12!',
            'password_confirmation' => 'StrongPassword12!',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'pemain@example.test')->firstOrFail();

        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_accepts_a_seven_character_password_containing_a_digit(): void
    {
        Notification::fake();

        $this->post('/register', [
            'nama' => 'Pemain Password',
            'email' => 'password@example.test',
            'password' => 'abcde1f',
            'password_confirmation' => 'abcde1f',
        ])->assertRedirect(route('verification.notice'));
    }

    public function test_registration_rejects_short_or_digit_free_passwords(): void
    {
        foreach ([
            ['password' => 'abc12', 'email' => 'short@example.test'],
            ['password' => 'abcdefg', 'email' => 'nodigit@example.test'],
        ] as $case) {
            $this->from('/register')->post('/register', [
                'nama' => 'Pemain Password',
                'email' => $case['email'],
                'password' => $case['password'],
                'password_confirmation' => $case['password'],
            ])->assertRedirect('/register')->assertSessionHasErrors('password');
        }
    }

    public function test_unverified_player_is_redirected_to_email_verification_before_booking(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/booking')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_signed_verification_link_marks_email_verified_and_queues_welcome_email(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        Mail::assertQueued(WelcomeMail::class);
    }

    public function test_player_can_resend_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/email/verification-notification')
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
