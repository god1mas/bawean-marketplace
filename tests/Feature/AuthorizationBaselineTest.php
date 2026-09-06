<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationBaselineTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Route::middleware(['web', 'auth', 'auth.active'])->get('/test-member-area', fn () => 'Member area');
        Route::middleware(['web', 'auth', 'auth.active', 'can:access-admin'])
            ->match(['GET', 'POST'], '/test-admin-area', function () {
                session()->put('admin-action', true);

                return response('Admin access allowed');
            });
    }

    public function test_guest_cannot_use_admin_gate_and_is_redirected_to_login(): void
    {
        $this->assertFalse(Gate::allows('access-admin'));
        $this->get('/test-admin-area')->assertRedirect('/masuk')->assertSessionMissing('admin-action');
        $this->get('/masuk')->assertOk();
    }

    public function test_active_member_can_use_member_area_but_cannot_access_admin_by_direct_url_or_input(): void
    {
        $user = $this->loginAsRole(UserRole::Member);
        $this->get('/test-member-area')->assertOk();
        $this->get('/test-admin-area?role=admin')->assertForbidden()->assertSessionMissing('admin-action');
        $this->post('/test-admin-area', ['role' => 'admin', 'status' => 'active'])
            ->assertForbidden()->assertSessionMissing('admin-action');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Member, $user->fresh()->role);
        $this->assertFalse(Gate::forUser($user)->allows('access-admin'));
    }

    public function test_active_admin_can_access_admin_area_without_mutating_role_or_status(): void
    {
        $user = $this->loginAsRole(UserRole::Admin);
        $this->get('/test-admin-area')->assertOk()->assertSessionHas('admin-action', true);
        $this->assertTrue(Gate::forUser($user)->allows('access-admin'));
        $this->assertSame(UserRole::Admin, $user->fresh()->role);
        $this->assertSame(UserStatus::Active, $user->fresh()->status);
    }

    #[DataProvider('inactiveStatuses')]
    public function test_admin_status_change_revokes_session_before_admin_action(UserStatus $status): void
    {
        $user = $this->loginAsRole(UserRole::Admin);
        $oldId = session()->getId();
        $oldToken = session()->token();
        DB::table('users')->where('id', $user->id)->update(['status' => $status->value]);
        $this->assertFalse(Gate::forUser($user)->allows('access-admin'));
        app('auth')->forgetGuards();
        $this->post('/test-admin-area', ['status' => 'active'])->assertRedirect('/masuk')
            ->assertSessionMissing('admin-action')
            ->assertSessionHasErrors(['phone' => 'Sesi Anda telah berakhir. Silakan masuk kembali.']);
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['id' => $oldId]);
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertSame($status, $user->fresh()->status);
        $this->assertSame(UserRole::Admin, $user->fresh()->role);
        $this->withCookie(config('session.cookie'), session()->getId())->get('/masuk')->assertOk();
        $this->get('/')->assertOk();
    }

    public static function inactiveStatuses(): array
    {
        return [[UserStatus::Suspended], [UserStatus::Blocked]];
    }

    public function test_soft_deleted_admin_is_denied_by_gate_and_existing_session(): void
    {
        $user = $this->loginAsRole(UserRole::Admin);
        $user->delete();
        $this->assertFalse(Gate::forUser($user)->allows('access-admin'));
        app('auth')->forgetGuards();
        $this->get('/test-admin-area')->assertRedirect('/masuk')->assertSessionMissing('admin-action');
        $this->assertGuest();
        $this->get('/masuk')->assertOk();
    }

    public function test_role_demotion_is_respected_even_with_a_cached_guard_user(): void
    {
        $user = $this->loginAsRole(UserRole::Admin);
        DB::table('users')->where('id', $user->id)->update(['role' => UserRole::Member->value]);
        $this->assertSame(UserRole::Admin, auth()->user()->role);
        $this->get('/test-admin-area')->assertForbidden()->assertSessionMissing('admin-action');
        $this->assertSame(UserRole::Member, $user->fresh()->role);
    }

    public function test_registration_ignores_admin_injection_and_new_member_cannot_access_admin_area(): void
    {
        $this->post('/daftar', [
            'name' => 'Authorization test', 'phone' => '081234567890',
            'district' => 'Sangkapura', 'village' => 'Sawahmulya',
            'password' => 'test-password123', 'password_confirmation' => 'test-password123',
            'consent' => '1', 'role' => 'admin', 'status' => 'blocked',
        ])->assertRedirect('/')->assertSessionHasNoErrors();
        $user = User::sole();
        $this->assertSame(UserRole::Member, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->withCookie(config('session.cookie'), session()->getId())->get('/test-admin-area')->assertForbidden();
    }

    private function loginAsRole(UserRole $role): User
    {
        $user = User::factory()->create([
            'phone' => '+6281234567890', 'password' => 'test-password123',
            'role' => $role, 'remember_token' => null,
        ]);
        $this->post('/masuk', ['phone' => '081234567890', 'password' => 'test-password123', 'role' => 'admin'])
            ->assertRedirect('/')->assertSessionHasNoErrors();
        $this->assertSame($role, $user->fresh()->role);
        $this->withCookie(config('session.cookie'), session()->getId());

        return $user;
    }
}
