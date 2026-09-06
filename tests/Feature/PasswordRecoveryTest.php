<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Identity\DisabledPasswordRecoveryNotifier;
use App\Services\Identity\PasswordRecoveryNotifier;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FakePasswordRecoveryNotifier;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use DatabaseMigrations;

    private FakePasswordRecoveryNotifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->notifier = new FakePasswordRecoveryNotifier;
        $this->app->instance(PasswordRecoveryNotifier::class, $this->notifier);
    }

    public function test_forms_are_labeled_and_contain_csrf_without_prefilling_secrets(): void
    {
        foreach (['/lupa-password', '/reset-password'] as $url) {
            $this->get($url)->assertOk()->assertSee('name="_token"', false)->assertSee('for="phone"', false);
        }
        $this->get('/reset-password')->assertSee('for="recovery_token"', false)
            ->assertSee('for="password_confirmation"', false);
    }

    #[DataProvider('phoneFormats')]
    public function test_known_and_unknown_numbers_return_identical_generic_response(string $phone): void
    {
        $this->requestRecovery($phone);
        $this->assertCount(0, $this->notifier->deliveries);
        $this->assertDatabaseCount('password_recovery_challenges', 0);
        $this->verifiedUser();
        $this->requestRecovery($phone);
        $this->assertCount(1, $this->notifier->deliveries);
        $this->assertSame('+6281234567890', $this->notifier->deliveries[0]['phone']);
    }

    public static function phoneFormats(): array
    {
        return [['081234567890'], ['6281234567890'], ['+6281234567890']];
    }

    public function test_token_is_hashed_and_new_request_replaces_old_token(): void
    {
        $user = $this->verifiedUser();
        $this->requestRecovery();
        $first = $this->token();
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $first);
        $row = DB::table('password_recovery_challenges')->first();
        $this->assertSame(hash('sha256', $first), $row->token_hash);
        $this->assertNotSame($first, $row->token_hash);
        $this->assertSame($user->id, $row->user_id);
        $this->assertEquals($this->notifier->deliveries[0]['expiresAt']->format('Y-m-d H:i:s'), $row->expires_at);
        $this->requestRecovery();
        $this->assertNotSame($first, $this->token());
        $this->assertDatabaseCount('password_recovery_challenges', 1);
        $this->post('/reset-password', $this->resetInput($first))->assertSessionHasErrors('recovery_token');
        $this->post('/reset-password', $this->resetInput())->assertRedirect('/masuk')->assertSessionHasNoErrors();
    }

    public function test_valid_reset_is_single_use_revokes_sessions_and_preserves_account_fields(): void
    {
        $user = $this->verifiedUser();
        $before = $user->fresh();
        DB::table('sessions')->insert([
            ['id' => str_repeat('a', 40), 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => str_repeat('b', 40), 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
        ]);
        $this->requestRecovery();
        $token = $this->token();
        $this->post('/reset-password', $this->resetInput($token) + ['role' => 'admin', 'status' => 'blocked', 'phone_verified_at' => '2000-01-01'])
            ->assertRedirect('/masuk')->assertSessionHas('status')->assertSessionHasNoErrors();
        $this->assertGuest();
        $after = $user->fresh();
        $this->assertTrue(Hash::check('new-password123', $after->password));
        $this->assertFalse(Hash::check('old-password123', $after->password));
        foreach (['role', 'status', 'phone_verified_at', 'email_verified_at', 'consent_at', 'phone', 'email'] as $field) {
            $this->assertEquals($before->$field, $after->$field);
        }
        $this->assertNotSame($before->remember_token, $after->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertDatabaseCount('password_recovery_challenges', 0);
        $this->post('/reset-password', $this->resetInput($token))->assertSessionHasErrors('recovery_token');
        $this->post('/masuk', ['phone' => '081234567890', 'password' => 'old-password123'])->assertSessionHasErrors('phone');
        $this->post('/masuk', ['phone' => '081234567890', 'password' => 'new-password123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_expiry_is_enforced_at_the_deadline(): void
    {
        $user = $this->verifiedUser();
        $this->requestRecovery();
        $token = $this->token();
        $this->travelTo($this->notifier->deliveries[0]['expiresAt']);
        $this->post('/reset-password', $this->resetInput($token))->assertSessionHasErrors('recovery_token');
        $this->assertTrue(Hash::check('old-password123', $user->fresh()->password));
    }

    public function test_wrong_token_and_other_identity_cannot_consume_challenge(): void
    {
        $this->verifiedUser();
        $this->requestRecovery();
        $this->post('/reset-password', $this->resetInput(str_repeat('0', 64)))->assertSessionHasErrors('recovery_token');
        $this->post('/reset-password', array_replace($this->resetInput(), ['phone' => '081234567891']))->assertSessionHasErrors('recovery_token');
        $this->assertDatabaseCount('password_recovery_challenges', 1);
    }

    #[DataProvider('ineligibleAccounts')]
    public function test_ineligible_accounts_receive_generic_response_and_are_not_changed(string $state): void
    {
        $user = $this->verifiedUser();
        $this->requestRecovery();
        $token = $this->token();
        if ($state === 'deleted') {
            $user->delete();
        } elseif ($state === 'unverified') {
            $user->phone_verified_at = null;
            $user->save();
        } else {
            $user->status = UserStatus::from($state);
            $user->save();
        }
        $before = User::withTrashed()->findOrFail($user->id)->getRawOriginal();
        $this->requestRecovery();
        $this->assertCount(1, $this->notifier->deliveries);
        $this->post('/reset-password', $this->resetInput($token))->assertSessionHasErrors('recovery_token');
        $this->assertSame($before, User::withTrashed()->findOrFail($user->id)->getRawOriginal());
    }

    public static function ineligibleAccounts(): array
    {
        return [['suspended'], ['blocked'], ['deleted'], ['unverified']];
    }

    #[DataProvider('invalidResetInputs')]
    public function test_password_rules_match_registration_and_secrets_are_not_flashed(array $override, string $field): void
    {
        $this->verifiedUser();
        $this->requestRecovery();
        $this->from('/reset-password')->post('/reset-password', array_replace($this->resetInput(), $override))
            ->assertSessionHasErrors($field)->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation')->assertSessionMissing('_old_input.recovery_token');
        $this->assertDatabaseCount('password_recovery_challenges', 1);
    }

    public static function invalidResetInputs(): array
    {
        return [
            [['password_confirmation' => 'mismatch'], 'password'],
            [['password_confirmation' => null], 'password_confirmation'],
            [['password' => 'short1', 'password_confirmation' => 'short1'], 'password'],
            [['password' => 'letters-only-password', 'password_confirmation' => 'letters-only-password'], 'password'],
            [['password' => str_repeat('é', 36).'a1', 'password_confirmation' => str_repeat('é', 36).'a1'], 'password'],
            [['recovery_token' => null], 'recovery_token'],
            [['phone' => 'invalid'], 'phone'],
        ];
    }

    public function test_request_and_reset_rate_limits_use_normalized_identity(): void
    {
        foreach (['081234567890', '6281234567890', '+6281234567890', '0812-3456-7890', '+62 812 3456 7890'] as $phone) {
            $this->requestRecovery($phone);
            $this->post('/reset-password', array_replace($this->resetInput(str_repeat('0', 64)), ['phone' => $phone]))
                ->assertSessionHasErrors('recovery_token');
        }
        $this->post('/lupa-password', ['phone' => '+6281234567890'])->assertStatus(429)->assertHeader('Retry-After');
        $this->post('/reset-password', $this->resetInput(str_repeat('0', 64)))->assertStatus(429);
    }

    public function test_disabled_or_failing_notifier_leaves_no_usable_challenge(): void
    {
        $this->verifiedUser();
        $this->app->instance(PasswordRecoveryNotifier::class, new DisabledPasswordRecoveryNotifier);
        $this->requestRecovery();
        $this->assertDatabaseCount('password_recovery_challenges', 0);
        $this->get('/lupa-password')->assertSee('Pengiriman instruksi pemulihan belum tersedia.');

        $mock = \Mockery::mock(PasswordRecoveryNotifier::class);
        $mock->shouldReceive('send')->once()->andThrow(new \RuntimeException('Delivery unavailable'));
        $this->app->instance(PasswordRecoveryNotifier::class, $mock);
        $this->requestRecovery();
        $this->assertDatabaseCount('password_recovery_challenges', 0);
    }

    public function test_recovery_requires_csrf(): void
    {
        $this->app['env'] = 'local';
        $this->post('/lupa-password', ['phone' => '081234567890'])->assertStatus(419);
        $this->post('/reset-password', $this->resetInput(str_repeat('0', 64)))->assertStatus(419);
    }

    public function test_challenge_cannot_follow_a_changed_phone_identity(): void
    {
        $user = $this->verifiedUser();
        $this->requestRecovery();
        $user->phone = '+6281234567891';
        $user->save();
        $this->post('/reset-password', array_replace($this->resetInput(), ['phone' => '081234567891']))
            ->assertSessionHasErrors('recovery_token');
        $this->assertTrue(Hash::check('old-password123', $user->fresh()->password));
    }

    public function test_real_previous_session_cookie_cannot_authenticate_after_reset(): void
    {
        $user = $this->verifiedUser();
        $this->post('/masuk', ['phone' => '081234567890', 'password' => 'old-password123'])->assertRedirect('/');
        $oldSession = session()->getId();
        $this->assertDatabaseHas('sessions', ['id' => $oldSession, 'user_id' => $user->id]);

        // A separate browser initiates recovery without logging out the old session.
        $this->refreshApplication();
        $this->withoutVite();
        $this->app->instance(PasswordRecoveryNotifier::class, $this->notifier);
        $this->requestRecovery();
        $this->post('/reset-password', $this->resetInput())->assertRedirect('/masuk');
        $this->assertDatabaseMissing('sessions', ['id' => $oldSession]);
        $this->assertGuest();
        $this->refreshApplication();
        $this->withoutVite();
        $this->withCookie(config('session.cookie'), $oldSession)->get('/masuk')->assertOk();
        $this->assertGuest();
    }

    public function test_recovery_migration_rolls_back_and_reapplies_on_test_database(): void
    {
        $this->assertTrue(Schema::hasTable('password_recovery_challenges'));
        $this->assertTrue(Schema::hasIndex('password_recovery_challenges', ['user_id'], 'primary'));
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_09_06_000001_create_password_recovery_challenges_table.php',
            '--no-interaction' => true,
        ])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('password_recovery_challenges'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
        $this->assertTrue(Schema::hasTable('password_recovery_challenges'));
    }

    private function verifiedUser(): User
    {
        return User::factory()->create(['phone' => '+6281234567890', 'password' => 'old-password123', 'phone_verified_at' => now()]);
    }

    private function requestRecovery(string $phone = '081234567890'): void
    {
        $this->post('/lupa-password', ['phone' => $phone])->assertRedirect('/lupa-password')
            ->assertSessionHas('status', 'Jika data sesuai, instruksi pemulihan akan dikirim.')->assertSessionHasNoErrors();
    }

    private function token(): string
    {
        return $this->notifier->deliveries[array_key_last($this->notifier->deliveries)]['token'];
    }

    private function resetInput(?string $token = null): array
    {
        return ['phone' => '081234567890', 'recovery_token' => $token ?? $this->token(),
            'password' => 'new-password123', 'password_confirmation' => 'new-password123'];
    }
}
