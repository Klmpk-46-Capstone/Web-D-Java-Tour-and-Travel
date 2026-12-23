<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Tests\TestCase;

class PasswordResetFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_and_reset_password_pages_render_responsive_ui_and_toggles(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa Password?')
            ->assertSee('Kirim Tautan Reset');

        $user = User::factory()->create([
            'email' => 'user@example.com',
            'role' => 'customer',
        ]);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'user@example.com']))
            ->assertOk()
            ->assertSee('Buat Password Baru')
            ->assertSee('data-toggle-password="password"', false)
            ->assertSee('data-toggle-password="password_confirmation"', false);

        $this->get(route('en.password.reset', ['token' => $token, 'email' => 'user@example.com']))
            ->assertOk()
            ->assertSee('Create New Password');

        $this->get(route('password.reset', ['token' => 'bogus-token', 'email' => 'user@example.com']))
            ->assertOk()
            ->assertSee('Tautan reset tidak valid atau kedaluwarsa');
    }

    public function test_send_reset_link_handles_mixed_case_email_and_sends_localized_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'Aabid.User@Example.com',
            'role' => 'customer',
        ]);

        $this->post(route('password.email'), [
            'email' => '  aabid.user@example.com ',
        ])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
            $mail = $notification->toMail($user);

            return str_contains($mail->actionUrl, '/reset-password/' . $notification->token)
                && ! str_contains($mail->actionUrl, '/en/reset-password/');
        });

        // Request via English route sends /en/reset-password URL
        $enUser = User::factory()->create([
            'email' => 'english.user@example.com',
            'role' => 'customer',
        ]);

        $this->post(route('en.password.email'), [
            'email' => 'ENGLISH.USER@example.com',
        ])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($enUser, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($enUser) {
            $mail = $notification->toMail($enUser);

            return str_contains($mail->actionUrl, '/en/reset-password/' . $notification->token);
        });
    }

    public function test_blacklisted_user_cannot_request_or_complete_password_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'blocked@example.com',
            'is_blacklisted' => true,
        ]);

        $this->post(route('password.email'), ['email' => 'blocked@example.com'])
            ->assertRedirect()
            ->assertSessionHasErrors(['email']);

        Notification::assertNothingSent();

        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'blocked@example.com',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors(['email']);
    }

    public function test_mail_transport_failure_is_handled_gracefully_without_server_error(): void
    {
        $user = User::factory()->create([
            'email' => 'smtpfail@example.com',
            'role' => 'customer',
        ]);

        Password::shouldReceive('sendResetLink')
            ->once()
            ->with(['email' => $user->email])
            ->andThrow(new RuntimeException('SMTP connection timed out'));

        $this->post(route('password.email'), [
            'email' => 'smtpfail@example.com',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors(['email']);
    }

    public function test_reset_password_updates_credentials_and_blocks_token_reuse(): void
    {
        $user = User::factory()->create([
            'email' => 'Reset.Me@Example.com',
            'password' => Hash::make('OldPass123'),
            'role' => 'customer',
        ]);

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'reset.me@example.com']))
            ->assertOk()
            ->assertDontSee('Tautan reset tidak valid atau kedaluwarsa');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'reset.me@example.com',
            'password' => 'StrongPass99',
            'password_confirmation' => 'StrongPass99',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('StrongPass99', $user->password));
        $this->assertFalse(Hash::check('OldPass123', $user->password));

        // Token sudah hangus setelah dipakai; membuka ulang URL reset langsung menampilkan peringatan kadaluarsa
        $this->get(route('password.reset', ['token' => $token, 'email' => 'reset.me@example.com']))
            ->assertOk()
            ->assertSee('Tautan reset tidak valid atau kedaluwarsa');
    }

    public function test_reset_password_url_respects_https_reverse_proxy_headers(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'proxy@example.com',
            'role' => 'customer',
        ]);

        $this->withServerVariables([
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'djavatour.example.com',
            'HTTP_X_FORWARDED_PORT' => '443',
        ])->post(route('password.email'), [
            'email' => 'proxy@example.com',
        ])->assertRedirect();

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
            $mail = $notification->toMail($user);

            return str_starts_with($mail->actionUrl, 'https://');
        });
    }
}
