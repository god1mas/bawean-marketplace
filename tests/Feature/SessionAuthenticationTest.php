<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SessionAuthenticationTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // This route exists only inside the test application.
        Route::middleware(['web', 'auth'])->get('/test-protected', fn () => 'Protected test page');
    }

    public function test_login_page_has_labels_csrf_and_registration_link(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('for="phone"', false)->assertSee('for="password"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee(route('register'))->assertDontSee('name="remember"', false);
    }

    #[DataProvider('phoneFormats')]
    public function test_active_user_can_login_with_each_supported_phone_format(string $phone): void
    {
        $user = $this->account();
        $this->post('/masuk', ['phone' => $phone, 'password' => 'test-password123', 'remember' => '1'])
            ->assertRedirect('/')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNull($user->fresh()->remember_token);
        $this->get('/masuk')->assertRedirect('/');
        $this->post('/masuk', $this->credentials())->assertRedirect('/');
    }

    public static function phoneFormats(): array
    {
        return [['081234567890'], ['6281234567890'], ['+6281234567890'], ['0812-3456-7890']];
    }

    #[DataProvider('failedAccounts')]
    public function test_failed_credentials_and_inactive_accounts_have_the_same_error(string $scenario): void
    {
        if ($scenario !== 'unknown') {
            $user = $this->account();
            if (in_array($scenario, ['suspended', 'blocked'], true)) {
                $user->status = UserStatus::from($scenario);
                $user->save();
            } elseif ($scenario === 'deleted') {
                $user->delete();
            }
        }
        $credentials = $this->credentials();
        if ($scenario === 'wrong password') {
            $credentials['password'] = 'incorrect-password123';
        }
        $this->post('/masuk', $credentials + ['status' => 'active', 'role' => 'admin'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['phone' => 'Nomor WhatsApp atau kata sandi tidak sesuai.'])
            ->assertSessionHas('_old_input.phone', '081234567890')
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
        $this->withCookie(config('session.cookie'), session()->getId())->get('/masuk')
            ->assertOk()->assertSee('Nomor WhatsApp atau kata sandi tidak sesuai.')
            ->assertDontSee($credentials['password']);
    }

    public static function failedAccounts(): array
    {
        return [['wrong password'], ['unknown'], ['suspended'], ['blocked'], ['deleted']];
    }

    #[DataProvider('invalidCredentials')]
    public function test_invalid_input_fails_without_flashing_password(array $override, string $field): void
    {
        $this->from('/masuk')->post('/masuk', array_replace($this->credentials(), $override))
            ->assertRedirect('/masuk')->assertSessionHasErrors($field)
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    public static function invalidCredentials(): array
    {
        return [
            [['phone' => null], 'phone'], [['phone' => '021123456789'], 'phone'],
            [['phone' => ['081234567890']], 'phone'], [['phone' => '<script>alert(1)</script>'], 'phone'],
            [['password' => null], 'password'], [['password' => ['invalid']], 'password'],
        ];
    }

    public function test_guest_intended_redirect_session_rotation_and_auth_recovery_from_cookie(): void
    {
        $user = $this->account();
        $this->get('/test-protected?from=account')->assertRedirect('/masuk');
        $oldId = session()->getId();
        $oldToken = session()->token();
        $this->withCookie(config('session.cookie'), $oldId)->post('/masuk', $this->credentials())
            ->assertRedirect('/test-protected?from=account')->assertSessionMissing('url.intended');
        $newId = session()->getId();
        $this->assertNotSame($oldId, $newId);
        $this->assertNotSame($oldToken, session()->token());
        $this->assertDatabaseMissing('sessions', ['id' => $oldId]);
        $this->assertDatabaseHas('sessions', ['id' => $newId, 'user_id' => $user->id]);
        app('auth')->forgetGuards();
        $this->withCookie(config('session.cookie'), $newId)->get('/test-protected')->assertOk();
        $this->assertAuthenticatedAs($user, 'web');
    }

    #[DataProvider('intendedLocations')]
    public function test_only_safe_local_intended_locations_are_used(mixed $intended, string $expected): void
    {
        $this->account();
        $this->withSession(['url.intended' => $intended])->post('/masuk', $this->credentials())
            ->assertRedirect($expected)->assertSessionMissing('url.intended');
    }

    public static function intendedLocations(): array
    {
        return [
            ['/test-protected?from=login', '/test-protected?from=login'],
            ['https://outside.example.test', '/'], ['//outside.example.test', '/'],
            ['/\\outside.example.test', '/'], ['/%2foutside.example.test', '/'],
            ['/%5coutside.example.test', '/'], ["/\noutside.example.test", '/'],
            ['javascript:alert(1)', '/'], ['http://localhost:9999/test-protected', '/'],
            ['http://user:pass@localhost/test-protected', '/'],
            ['/masuk', '/'], ['/daftar', '/'], ['/keluar', '/'], [['invalid'], '/'],
        ];
    }

    public function test_failed_attempts_cannot_bypass_throttling_with_phone_format_variations(): void
    {
        $this->account();
        foreach (['081234567890', '6281234567890', '+6281234567890', '0812-3456-7890', '+62 812 3456 7890'] as $phone) {
            $this->post('/masuk', ['phone' => $phone, 'password' => 'incorrect'])
                ->assertRedirect('/masuk')->assertSessionHasErrors('phone');
        }
        $this->post('/masuk', $this->credentials())->assertStatus(429)->assertHeader('Retry-After');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/masuk', $this->credentials())->assertRedirect('/')->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_ip_limit_also_bounds_attempts_across_different_numbers(): void
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->post('/masuk', ['phone' => '+628120000'.str_pad((string) $attempt, 4, '0', STR_PAD_LEFT), 'password' => 'incorrect'])
                ->assertRedirect('/masuk');
        }
        $this->post('/masuk', $this->credentials())->assertStatus(429);
        $this->assertGuest();
    }

    public function test_post_logout_invalidates_session_rotates_csrf_and_prevents_old_session_reuse(): void
    {
        $this->account();
        $this->post('/masuk', $this->credentials())->assertRedirect('/');
        $oldId = session()->getId();
        $oldToken = session()->token();
        $this->withCookie(config('session.cookie'), $oldId)->withSession(['private-marker' => 'remove-on-logout']);
        $this->get('/keluar')->assertStatus(405);
        $this->assertAuthenticated();
        $this->post(route('logout'))->assertRedirect('/')->assertSessionMissing('private-marker');
        $this->assertGuest();
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertDatabaseMissing('sessions', ['id' => $oldId]);
        app('auth')->forgetGuards();
        $this->withCookie(config('session.cookie'), $oldId)->get('/test-protected')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_login_and_logout_enforce_csrf_and_logout_requires_auth(): void
    {
        $user = $this->account();
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->app['env'] = 'local';
        $this->post('/masuk', $this->credentials())->assertStatus(419);
        $this->assertGuest();
        $this->actingAs($user)->post('/keluar')->assertStatus(419);
        $this->assertAuthenticatedAs($user);
    }

    private function account(): User
    {
        return User::factory()->create(['phone' => '+6281234567890', 'password' => 'test-password123', 'remember_token' => null]);
    }

    private function credentials(): array
    {
        return ['phone' => '081234567890', 'password' => 'test-password123'];
    }
}
