<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\FoundationJob;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_application_boots_and_persists_a_guest_session(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk()->assertSee('Bawean Marketplace');
        $this->assertDatabaseCount('sessions', 1);
        $this->get('/up')->assertOk();
    }

    public function test_mysql_runtime_charset_timezone_and_foundation_schema(): void
    {
        $server = DB::selectOne('SELECT VERSION() AS version, @@character_set_database AS charset, @@character_set_connection AS connection_charset, @@session.time_zone AS timezone');

        $this->assertStringStartsWith('8.4.', $server->version);
        $this->assertSame('utf8mb4', $server->charset);
        $this->assertSame('utf8mb4', $server->connection_charset);
        $this->assertSame('+07:00', $server->timezone);
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());

        foreach (['users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'seller_profiles', 'categories', 'products', 'product_images', 'favorites', 'reviews', 'contact_clicks', 'reports', 'report_status_histories', 'verification_requests', 'verification_evidences', 'moderation_actions', 'report_evidences', 'moderation_appeals'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }

        $this->assertDatabaseCount('migrations', 19);
        $this->assertDatabaseHas('migrations', [
            'migration' => '0001_01_01_000000_create_users_table',
        ]);
        $this->assertDatabaseMissing('migrations', [
            'migration' => '0001_01_01_000000_create_sessions_table',
        ]);
    }

    public function test_default_auth_provider_and_user_factory_resolve(): void
    {
        $this->assertInstanceOf(User::class, app(User::class));
        $factory = User::factory();
        $this->assertInstanceOf(UserFactory::class, $factory);

        $user = $factory->create();
        $provider = app('auth')->createUserProvider('users');

        $this->assertInstanceOf(User::class, $provider->createModel());
        $this->assertTrue($provider->retrieveById($user->getAuthIdentifier())->is($user));
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_database_cache_round_trip_and_lock_exclusion(): void
    {
        $key = 'foundation-cache';
        Cache::put($key, "Bawean \u{1F3DD}", 60);
        $this->assertSame("Bawean \u{1F3DD}", Cache::get($key));
        $this->assertDatabaseCount('cache', 1);

        $lock = Cache::lock('foundation-lock', 30);
        $this->assertTrue($lock->get());
        $this->assertFalse(Cache::lock('foundation-lock', 30)->get());
        $lock->release();
        Cache::forget($key);
        $this->assertNull(Cache::get($key));
    }

    public function test_database_queue_worker_executes_and_removes_a_job(): void
    {
        FoundationJob::dispatch('foundation-job')->onQueue('foundation-test');
        $this->assertDatabaseCount('jobs', 1);
        $this->assertNull(Cache::get('foundation-job'));

        $this->artisan('queue:work', [
            'connection' => 'database',
            '--queue' => 'foundation-test',
            '--once' => true,
            '--tries' => 1,
            '--timeout' => 0,
        ])->assertSuccessful();

        $this->assertSame('completed', Cache::get('foundation-job'));
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }
}
