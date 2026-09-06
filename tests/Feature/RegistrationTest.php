<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_registration_page_has_labeled_fields_csrf_and_explicit_development_consent(): void
    {
        $response = $this->get(route('register'))->assertOk()
            ->assertSee('Placeholder pengembangan')->assertSee('belum final')
            ->assertSee('name="_token"', false)->assertSee('method="POST"', false);

        foreach (array_keys($this->validInput()) as $field) {
            $response->assertSee('name="'.$field.'"', false)->assertSee('for="'.$field.'"', false);
        }

        $response->assertDontSee('name="role"', false)->assertDontSee('name="status"', false);
    }

    public function test_registration_persists_safe_defaults_and_rotates_a_real_database_session(): void
    {
        $this->get('/daftar')->assertOk();
        $oldId = session()->getId();
        $oldToken = session()->token();
        $this->assertDatabaseHas('sessions', ['id' => $oldId]);

        $this->withCookie(config('session.cookie'), $oldId)
            ->withSession(['url.intended' => 'https://untrusted.example.test'])
            ->post(route('register.store'), $this->validInput())
            ->assertRedirect('/')->assertSessionHasNoErrors()->assertSessionHas('status');

        $user = User::sole();
        $this->assertSame('+6281234567890', $user->phone);
        $this->assertNull($user->email);
        $this->assertSame('Sangkapura', $user->district);
        $this->assertSame('Sawahmulya', $user->village);
        $this->assertTrue(Hash::check($this->validInput()['password'], $user->password));
        $this->assertSame(UserRole::Member, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertNotNull($user->consent_at);
        $this->assertTrue($user->consent_at->between(now()->subMinute(), now()));
        foreach (['phone_verified_at', 'email_verified_at', 'last_login_at', 'remember_token'] as $field) {
            $this->assertNull($user->$field);
        }
        $this->assertAuthenticatedAs($user, 'web');
        $newId = session()->getId();
        $this->assertNotSame($oldId, $newId);
        $this->assertNotSame($oldToken, session()->token());
        $this->assertDatabaseMissing('sessions', ['id' => $oldId]);
        $this->assertDatabaseHas('sessions', ['id' => $newId, 'user_id' => $user->id]);
        $this->assertFalse(Schema::hasTable('seller_profiles'));

        // Resolve auth from the new cookie, rather than a cached guard instance.
        app('auth')->forgetGuards();
        $this->withCookie(config('session.cookie'), $newId)->get('/')->assertOk()->assertSee('Akun berhasil dibuat');
        $this->assertAuthenticatedAs($user, 'web');
        $this->get('/daftar')->assertRedirect('/');
        $this->post('/daftar', $this->validInput())->assertRedirect('/');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_bcrypt_shaped_password_is_hashed_as_a_plaintext_literal(): void
    {
        $literal = Hash::make('x');

        $this->post(route('register.store'), array_replace($this->validInput(), [
            'password' => $literal,
            'password_confirmation' => $literal,
        ]))->assertRedirect('/')->assertSessionHasNoErrors();

        $user = User::sole();
        $this->assertNotSame($literal, $user->password);
        $this->assertTrue(Hash::check($literal, $user->password));
        $this->assertFalse(Hash::check('x', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_registration_is_rejected_without_creating_or_authenticating_a_user(array $override, string $field): void
    {
        $this->from('/daftar')->post('/daftar', array_replace($this->validInput(), $override))
            ->assertRedirect('/daftar')->assertSessionHasErrors($field)
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
        $this->withCookie(config('session.cookie'), session()->getId())
            ->get('/daftar')->assertOk()->assertSee('Periksa kembali isian Anda');
    }

    public static function invalidInputs(): array
    {
        return [
            'missing name' => [['name' => null], 'name'],
            'blank name' => [['name' => '   '], 'name'],
            'long name' => [['name' => str_repeat('a', 101)], 'name'],
            'missing phone' => [['phone' => null], 'phone'],
            'invalid phone' => [['phone' => '021123456789'], 'phone'],
            'phone array' => [['phone' => ['081234567890']], 'phone'],
            'foreign phone' => [['phone' => '+447700900001'], 'phone'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'email array' => [['email' => ['user@example.test']], 'email'],
            'missing district' => [['district' => null], 'district'],
            'unsupported district' => [['district' => 'Surabaya'], 'district'],
            'missing village' => [['village' => null], 'village'],
            'long village' => [['village' => str_repeat('a', 101)], 'village'],
            'missing password' => [['password' => null], 'password'],
            'missing confirmation' => [['password_confirmation' => null], 'password_confirmation'],
            'mismatched confirmation' => [['password_confirmation' => 'different-password1'], 'password'],
            'short password' => [['password' => 'short1', 'password_confirmation' => 'short1'], 'password'],
            'no number' => [['password' => 'only-letters-here', 'password_confirmation' => 'only-letters-here'], 'password'],
            'no letter' => [['password' => '123456789012', 'password_confirmation' => '123456789012'], 'password'],
            'bcrypt byte limit' => [['password' => str_repeat('é', 36).'a1', 'password_confirmation' => str_repeat('é', 36).'a1'], 'password'],
            'null byte' => [['password' => "test-password1\0", 'password_confirmation' => "test-password1\0"], 'password'],
            'missing consent' => [['consent' => null], 'consent'],
            'declined consent' => [['consent' => '0'], 'consent'],
        ];
    }

    public function test_duplicate_phone_is_rejected_after_normalization_including_soft_deleted_users(): void
    {
        $user = User::factory()->create(['phone' => '+6281234567890']);
        $user->delete();

        foreach (['0812-3456-7890', '6281234567890', '+62 812 3456 7890'] as $phone) {
            $this->from('/daftar')->post('/daftar', array_replace($this->validInput(), ['phone' => $phone]))
                ->assertSessionHasErrors('phone');
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_optional_email_is_stored_and_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'registered@example.test']);
        $this->from('/daftar')->post('/daftar', array_replace($this->validInput(), ['email' => 'REGISTERED@example.test']))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/daftar', array_replace($this->validInput(), ['email' => 'new@example.test']))
            ->assertRedirect('/')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['phone' => '+6281234567890', 'email' => 'new@example.test', 'email_verified_at' => null]);
    }

    public function test_empty_email_becomes_null_and_privileged_client_fields_are_ignored(): void
    {
        $this->post('/daftar', array_replace($this->validInput(), [
            'email' => '', 'id' => 99999, 'role' => 'admin', 'status' => 'blocked',
            'phone_verified_at' => '2000-01-01', 'email_verified_at' => '2000-01-01',
            'consent_at' => '2000-01-01', 'last_login_at' => '2000-01-01',
            'deleted_at' => '2000-01-01', 'created_at' => '2000-01-01',
            'remember_token' => 'injected-token', 'seller_type' => 'merchant',
        ]))->assertRedirect('/')->assertSessionHasNoErrors();

        $user = User::sole();
        $this->assertNotSame(99999, $user->id);
        $this->assertSame(UserRole::Member, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertTrue($user->consent_at->isToday());
        $this->assertTrue($user->created_at->isToday());
        foreach (['email', 'phone_verified_at', 'email_verified_at', 'last_login_at', 'deleted_at', 'remember_token'] as $field) {
            $this->assertNull($user->$field);
        }
    }

    public function test_unique_constraint_race_returns_validation_error_without_authentication(): void
    {
        $connection = DB::connection();
        $connection->beforeExecuting(function (string $query) {
            if (str_starts_with($query, 'insert into `users`')) {
                throw new UniqueConstraintViolationException('mysql', $query, [], new \RuntimeException('Simulated unique constraint race'));
            }
        });

        $this->from('/daftar')->post('/daftar', $this->validInput())
            ->assertRedirect('/daftar')->assertSessionHasErrors('phone');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/daftar')->post('/daftar', [])->assertSessionHasErrors('phone');
        }
        $this->post('/daftar', $this->validInput())->assertStatus(429)->assertHeader('Retry-After');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_csrf_is_enforced_outside_the_test_bypass(): void
    {
        $this->app['env'] = 'local';
        $this->post('/daftar', $this->validInput())->assertStatus(419);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    private function validInput(): array
    {
        return [
            'name' => 'Akun uji', 'phone' => '081234567890', 'email' => null,
            'district' => 'Sangkapura', 'village' => 'Sawahmulya',
            'password' => 'test-password123', 'password_confirmation' => 'test-password123',
            'consent' => '1',
        ];
    }
}
