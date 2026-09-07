<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SharedUiFoundationTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_and_auth_pages_render_the_shared_responsive_shell(): void
    {
        foreach (['/', '/daftar', '/masuk', '/lupa-password', '/reset-password'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('id="main-content"', false)
                ->assertSee('max-w-app', false)
                ->assertSee('Bawean Marketplace')
                ->assertSee('Navigasi utama')
                ->assertSee('Navigasi utama bawah');
        }
    }

    public function test_guest_header_has_accessible_available_navigation_only(): void
    {
        $response = $this->get('/')->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('href="'.route('marketplace.umkm').'"', false)
            ->assertSee('href="'.route('marketplace.pasar').'"', false)
            ->assertSee('href="'.route('marketplace.search').'"', false)
            ->assertSee('mobile-bottom-nav fixed', false)
            ->assertSee('md:hidden', false)
            ->assertSee('Halaman saat ini')
            ->assertDontSee('id="mobile-account-actions"', false)
            ->assertDontSee('action="'.route('logout').'"', false);

        foreach (['Favorit'] as $unavailableDestination) {
            $response->assertDontSee('>'.$unavailableDestination.'</a>', false);
        }
    }

    public function test_active_member_and_admin_receive_authenticated_header_without_changing_authorization(): void
    {
        foreach ([UserRole::Member, UserRole::Admin] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $response = $this->actingAs($user)->get('/')->assertOk()
                ->assertSee($user->name)
                ->assertSee('action="'.route('logout').'"', false)
                ->assertSee('name="_token"', false)
                ->assertSee('x-on:click="$dispatch(\'toggle-account-menu\', { trigger: $el })"', false)
                ->assertSee('aria-controls="mobile-account-actions"', false)
                ->assertSee('x-bind:aria-expanded="accountMenuOpen.toString()"', false)
                ->assertSee('x-on:keydown.escape.window="if (accountMenuOpen) { accountMenuOpen = false; $nextTick(() => accountMenuTrigger?.focus()) }"', false)
                ->assertSee('>Akun</span>', false)
                ->assertDontSee('href="'.route('register').'"', false);

            $this->assertSame($role === UserRole::Admin, Gate::forUser($user)->allows('access-admin'));

            auth()->logout();
        }
    }
}
