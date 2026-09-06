<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use DatabaseMigrations;

    public function test_user_creation_defaults_enum_casts_and_password_hashing(): void
    {
        $user = User::create([
            'name' => 'Model test',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'phone' => '+447700900001',
            'email' => null,
            'password' => 'model-test-password',
        ]);

        $this->assertSame(UserRole::Member, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $user->refresh();
        $this->assertSame(UserRole::Member, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertTrue(Hash::check('model-test-password', $user->password));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'member', 'status' => 'active']);
    }

    public function test_trusted_enum_and_datetime_assignments_round_trip(): void
    {
        $user = User::factory()->create();
        $fields = ['phone_verified_at', 'email_verified_at', 'consent_at', 'last_login_at'];
        foreach ($fields as $field) {
            $this->assertNull($user->$field);
            $user->$field = '2026-09-06 12:00:00';
        }
        $user->role = UserRole::Admin;
        $user->status = UserStatus::Suspended;
        $user->save();
        $user->refresh();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame(UserStatus::Suspended, $user->status);
        foreach ($fields as $field) {
            $this->assertInstanceOf(CarbonInterface::class, $user->$field);
            $this->assertSame('2026-09-06 12:00:00', $user->$field->format('Y-m-d H:i:s'));
        }
        $user->status = UserStatus::Blocked;
        $user->save();
        $this->assertSame(UserStatus::Blocked, $user->fresh()->status);
    }

    public function test_sensitive_fields_are_hidden_in_array_and_json_serialization(): void
    {
        $user = User::factory()->create();
        foreach ([$user->toArray(), json_decode($user->toJson(), true)] as $data) {
            $this->assertArrayNotHasKey('password', $data);
            $this->assertArrayNotHasKey('remember_token', $data);
            $this->assertSame($user->name, $data['name']);
            $this->assertSame('member', $data['role']);
        }
    }

    public function test_mass_assignment_cannot_set_privilege_or_system_timestamps(): void
    {
        $untrusted = [
            'role' => 'admin',
            'status' => 'blocked',
            'phone_verified_at' => '2026-09-06 12:00:00',
            'email_verified_at' => '2026-09-06 12:00:00',
            'consent_at' => '2026-09-06 12:00:00',
            'last_login_at' => '2026-09-06 12:00:00',
            'deleted_at' => '2026-09-06 12:00:00',
            'remember_token' => 'untrusted-token',
        ];

        $user = User::create(array_merge($untrusted, [
            'name' => 'Mass assignment test',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'phone' => '+447700900002',
            'password' => 'model-test-password',
        ]));
        $user->update(array_merge($untrusted, ['name' => 'Updated name']));
        $user->refresh();

        $this->assertSame('Updated name', $user->name);
        $this->assertSame(UserRole::Member, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        foreach (array_diff(array_keys($untrusted), ['role', 'status']) as $field) {
            $this->assertNull($user->$field);
        }
    }

    public function test_soft_delete_excludes_user_from_queries_and_auth_provider_until_restored(): void
    {
        $user = User::factory()->create();
        $provider = app('auth')->createUserProvider('users');
        $this->assertInstanceOf(User::class, $provider->createModel());
        $this->assertTrue($provider->retrieveById($user->id)->is($user));

        $user->delete();
        $this->assertSoftDeleted($user);
        $this->assertNull(User::find($user->id));
        $this->assertNull($provider->retrieveById($user->id));
        $this->assertInstanceOf(CarbonInterface::class, User::withTrashed()->findOrFail($user->id)->deleted_at);

        $user->restore();
        $this->assertNotSoftDeleted($user);
        $this->assertTrue($provider->retrieveById($user->id)->is($user));
    }

    public function test_factory_produces_unique_fictitious_unverified_users(): void
    {
        $this->assertInstanceOf(UserFactory::class, User::factory());
        $users = User::factory()->count(3)->create();
        $this->assertCount(3, $users->pluck('phone')->unique());
        foreach ($users as $user) {
            $this->assertMatchesRegularExpression('/^\+447700900[0-9]{3}$/', $user->phone);
            $this->assertStringEndsWith('@example.test', $user->email);
            $this->assertSame(UserRole::Member, $user->role);
            $this->assertSame(UserStatus::Active, $user->status);
            $this->assertNull($user->phone_verified_at);
            $this->assertNull($user->email_verified_at);
            $this->assertNull($user->consent_at);
            $this->assertNull($user->last_login_at);
        }
    }
}
