<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountStatusMiddlewareTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Route::middleware(['web', 'auth', 'auth.active'])->match(['GET', 'POST'], '/test-active-account', function () {
            session()->put('protected-action', true);

            return response('Protected access allowed');
        });
    }

    public function test_guest_is_redirected_by_auth_and_active_account_is_allowed(): void
    {
        $this->get('/test-active-account')->assertRedirect('/masuk');
        $this->assertGuest();
        $user = $this->loginAccount();
        $before = $user->fresh()->getRawOriginal();
        $this->get('/test-active-account')->assertOk()->assertSessionHas('protected-action', true);
        $this->assertAuthenticatedAs($user);
        $this->assertSame($before, $user->fresh()->getRawOriginal());
    }

    #[DataProvider('inactiveStatuses')]
    public function test_status_changed_after_login_revokes_real_session_and_cannot_be_bypassed(string $status): void
    {
        $user = $this->loginAccount();
        $oldId = session()->getId();
        $oldToken = session()->token();
        $this->withSession(['private-marker' => 'must-be-cleared', 'url.intended' => '/test-active-account']);
        DB::table('users')->where('id', $user->id)->update(['status' => $status]);
        $before = $user->fresh()->getRawOriginal();

        // Simulate a new HTTP request resolving the user from its session cookie.
        app('auth')->forgetGuards();
        $this->withCookie(config('session.cookie'), $oldId)
            ->post('/test-active-account?status=active', ['status' => 'active', 'role' => 'admin'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['phone' => 'Sesi Anda telah berakhir. Silakan masuk kembali.'])
            ->assertSessionMissing('private-marker')->assertSessionMissing('url.intended')
            ->assertSessionMissing('protected-action');

        $this->assertGuest();
        $newId = session()->getId();
        $this->assertNotSame($oldId, $newId);
        $this->assertNotSame($oldToken, session()->token());
        $this->assertDatabaseMissing('sessions', ['id' => $oldId]);
        $this->assertSame($before['role'], $user->fresh()->getRawOriginal('role'));
        $this->assertSame($status, $user->fresh()->getRawOriginal('status'));

        $this->withCookie(config('session.cookie'), $newId)->get('/masuk')
            ->assertOk()->assertSee('Sesi Anda telah berakhir. Silakan masuk kembali.')
            ->assertDontSee($status);
        $this->get('/')->assertOk();
        $this->get('/daftar')->assertOk();
        app('auth')->forgetGuards();
        $this->withCookie(config('session.cookie'), $oldId)->get('/test-active-account')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public static function inactiveStatuses(): array
    {
        return [[UserStatus::Suspended->value], [UserStatus::Blocked->value]];
    }

    public function test_status_is_refreshed_even_when_guard_has_cached_an_active_user(): void
    {
        $user = $this->loginAccount();
        DB::table('users')->where('id', $user->id)->update(['status' => 'blocked']);
        $this->assertSame(UserStatus::Active, auth()->user()->status);
        $this->post('/test-active-account')->assertRedirect('/masuk')->assertSessionMissing('protected-action');
        $this->assertGuest();
    }

    public function test_soft_deleted_account_is_denied_when_resolving_an_existing_session(): void
    {
        $user = $this->loginAccount();
        $oldId = session()->getId();
        $user->delete();
        app('auth')->forgetGuards();
        $this->withCookie(config('session.cookie'), $oldId)->get('/test-active-account')
            ->assertRedirect('/masuk')->assertSessionMissing('protected-action');
        $this->assertGuest();
        $this->withCookie(config('session.cookie'), session()->getId())->get('/masuk')->assertOk();
        $this->assertSoftDeleted($user);
    }

    public function test_soft_deleted_account_is_denied_even_with_a_cached_guard_user(): void
    {
        $user = $this->loginAccount();
        $oldId = session()->getId();
        DB::table('users')->where('id', $user->id)->update(['deleted_at' => now()]);
        $this->get('/test-active-account')->assertRedirect('/masuk')->assertSessionMissing('protected-action');
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['id' => $oldId]);
        $this->assertSoftDeleted($user);
    }

    public function test_public_routes_do_not_run_account_status_middleware_and_logout_remains_available(): void
    {
        foreach (['/', 'masuk', 'daftar'] as $uri) {
            $route = collect(Route::getRoutes())->first(fn ($route) => $route->uri() === $uri && in_array('GET', $route->methods()));
            $this->assertNotNull($route);
            $this->assertNotContains(EnsureAccountIsActive::class, app('router')->gatherRouteMiddleware($route));
        }

        $user = $this->loginAccount();
        DB::table('users')->where('id', $user->id)->update(['status' => 'suspended']);
        app('auth')->forgetGuards();
        $this->get('/')->assertOk();
        $this->assertAuthenticated();
        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/masuk')->assertOk();
        $this->get('/daftar')->assertOk();
    }

    private function loginAccount(): User
    {
        $user = User::factory()->create([
            'phone' => '+6281234567890', 'password' => 'test-password123', 'remember_token' => null,
        ]);
        $this->post('/masuk', ['phone' => '081234567890', 'password' => 'test-password123'])->assertRedirect();
        $this->withCookie(config('session.cookie'), session()->getId());

        return $user;
    }
}
