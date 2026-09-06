<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsersSchemaTest extends TestCase
{
    use DatabaseMigrations;

    public function test_users_columns_types_and_indexes_match_the_specification(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
        $columns = collect(DB::select(
            'SELECT COLUMN_NAME AS name, DATA_TYPE AS type, CHARACTER_MAXIMUM_LENGTH AS length, IS_NULLABLE AS nullable FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['users'],
        ))->keyBy('name');

        foreach (['name' => 100, 'district' => 30, 'village' => 100, 'phone' => 20, 'email' => 150, 'password' => 255, 'role' => 20, 'status' => 20, 'remember_token' => 100] as $name => $length) {
            $this->assertSame('varchar', $columns[$name]->type);
            $this->assertSame($length, (int) $columns[$name]->length);
        }

        foreach (['phone', 'email', 'remember_token', 'phone_verified_at', 'email_verified_at', 'consent_at', 'last_login_at', 'deleted_at'] as $name) {
            $this->assertSame('YES', $columns[$name]->nullable);
        }

        foreach (['created_at', 'updated_at', 'deleted_at', 'phone_verified_at', 'email_verified_at', 'consent_at', 'last_login_at'] as $name) {
            $this->assertSame('timestamp', $columns[$name]->type);
        }

        foreach (['name', 'district', 'village', 'password', 'role', 'status'] as $name) {
            $this->assertSame('NO', $columns[$name]->nullable);
        }

        $this->assertFalse($columns->has('seller_type'));
        $this->assertFalse($columns->has('is_merchant'));
        $this->assertTrue(Schema::hasIndex('users', ['phone'], 'unique'));
        $this->assertTrue(Schema::hasIndex('users', ['email'], 'unique'));
        $this->assertTrue(Schema::hasIndex('users', ['status']));
    }

    public function test_multiple_users_can_have_null_email_and_unset_verification(): void
    {
        $first = $this->insertUser(['phone' => '+6281200000001']);
        $this->insertUser(['phone' => '+6281200000002']);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', [
            'id' => $first,
            'email' => null,
            'role' => 'member',
            'status' => 'active',
            'phone_verified_at' => null,
            'email_verified_at' => null,
            'consent_at' => null,
            'last_login_at' => null,
            'deleted_at' => null,
        ]);
    }

    public function test_duplicate_phone_is_rejected_even_for_a_soft_deleted_row(): void
    {
        $this->insertUser(['phone' => '+6281200000001', 'deleted_at' => now()]);

        try {
            $this->insertUser(['phone' => '+6281200000001']);
            $this->fail('Duplicate phone was accepted.');
        } catch (QueryException $exception) {
            $this->assertSame(1062, $exception->errorInfo[1]);
        }
    }

    public function test_duplicate_non_null_email_is_rejected(): void
    {
        $this->insertUser(['phone' => '+6281200000001', 'email' => 'schema@example.test']);

        try {
            $this->insertUser(['phone' => '+6281200000002', 'email' => 'schema@example.test']);
            $this->fail('Duplicate email was accepted.');
        } catch (QueryException $exception) {
            $this->assertSame(1062, $exception->errorInfo[1]);
        }
    }

    public function test_consent_verification_and_lifecycle_timestamps_can_be_persisted(): void
    {
        $time = '2026-09-06 12:00:00';
        $id = $this->insertUser([
            'phone' => '+6281200000003',
            'consent_at' => $time,
            'phone_verified_at' => $time,
            'email_verified_at' => $time,
            'last_login_at' => $time,
            'created_at' => $time,
            'updated_at' => $time,
            'deleted_at' => $time,
        ]);

        $row = DB::table('users')->find($id);
        foreach (['consent_at', 'phone_verified_at', 'email_verified_at', 'last_login_at', 'created_at', 'updated_at', 'deleted_at'] as $column) {
            $this->assertSame($time, $row->$column);
        }
    }

    public function test_users_migration_can_be_rolled_back_and_reapplied(): void
    {
        $this->artisan('migrate:rollback', ['--no-interaction' => true])->assertSuccessful();

        foreach (['users', 'password_reset_tokens', 'sessions'] as $table) {
            $this->assertFalse(Schema::hasTable($table));
        }

        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();

        foreach (['users', 'password_reset_tokens', 'sessions'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
    }

    private function insertUser(array $attributes = []): int
    {
        return DB::table('users')->insertGetId(array_merge([
            'name' => 'Schema test',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'password' => password_hash('schema-test-only', PASSWORD_BCRYPT, ['cost' => 4]),
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
