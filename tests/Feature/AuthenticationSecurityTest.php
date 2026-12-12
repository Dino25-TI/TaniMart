<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) $this->markTestSkipped('SQLite required');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'logging.default' => 'null']);
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
    }

    public function test_login_is_limited_and_recovers_after_cooldown(): void
    {
        $user = User::factory()->create(['password' => Hash::make('ValidPassword123')]);
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_ip_limit_also_blocks_attempts_across_different_emails(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['email' => "unknown{$i}@example.test", 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 'different@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan masuk. Tunggu satu menit lalu coba lagi.']);
        $this->assertGuest();
    }

    public function test_successful_login_clears_failed_attempt_counter(): void
    {
        $user = User::factory()->create(['password' => Hash::make('ValidPassword123')]);
        for ($i = 0; $i < 4; $i++) $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123'])->assertRedirect('/');
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_request_is_generic_even_when_mail_delivery_fails(): void
    {
        $user = User::factory()->create();
        Password::shouldReceive('sendResetLink')->once()->with(['email' => $user->email])
            ->andThrow(new \RuntimeException('SMTP failed'));
        Password::shouldReceive('sendResetLink')->once()->with(['email' => 'missing@example.test'])
            ->andReturn(Password::INVALID_USER);
        foreach ([$user->email, 'missing@example.test'] as $email) {
            $this->from('/lupa-password')->post('/lupa-password', compact('email'))
                ->assertRedirect('/lupa-password')->assertSessionHasNoErrors()
                ->assertSessionHas('success', 'Jika email terdaftar, petunjuk pemulihan akan dikirim.');
        }
    }

    public function test_reset_tokens_are_single_use_and_rotate_remember_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['remember_token' => 'old-token']);
        $this->post('/lupa-password', ['email' => $user->email])->assertSessionHas('success');
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notice) use (&$token) {
            $token = $notice->token;
            return true;
        });
        $data = ['email' => $user->email, 'token' => $token, 'password' => 'Replacement123', 'password_confirmation' => 'Replacement123'];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check('Replacement123', $user->fresh()->password));
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_expired_reset_token_is_rejected_and_reset_requests_are_throttled(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $oldHash = $user->password;
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['email' => $user->email, 'token' => $token,
            'password' => 'Replacement123', 'password_confirmation' => 'Replacement123'])->assertSessionHasErrors('email');
        $this->assertSame($oldHash, $user->fresh()->password);
        for ($i = 0; $i < 5; $i++) $this->post('/lupa-password', ['email' => $user->email]);
        $this->post('/lupa-password', ['email' => $user->email])->assertStatus(429);
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_session_with_previous_password_hash_is_revoked(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;
        $user->forceFill(['password' => Hash::make('Replacement123')])->save();
        $this->actingAs($user)->withSession(['auth_password_hash' => [$user->id => $oldHash]])
            ->get('/pesanan-saya')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_remember_cookie_with_previous_password_hash_is_rejected(): void
    {
        $user = User::factory()->create(['remember_token' => 'remember-test-token']);
        $oldHash = $user->password;
        $user->forceFill(['password' => Hash::make('Replacement123')])->save();
        $cookie = Auth::guard('web')->getRecallerName();
        $this->withCookie($cookie, $user->id . '|remember-test-token|' . $oldHash)
            ->get('/pesanan-saya')->assertRedirect('/login');
        $this->assertGuest();
    }
}
