<?php

namespace Database\Factories;

use App\Enums\AdminLevel;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    public function configure(): static
    {
        return $this->afterMaking(function (User $user): void {
            if ($user->role === UserRole::Admin && $user->admin_level === null) {
                $user->admin_level = AdminLevel::SuperAdmin;
            }
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            // Ofcom drama-only mobile range; never use real subscriber numbers.
            // https://www.ofcom.org.uk/phones-and-broadband/phone-numbers/numbers-for-drama
            'phone' => '+447700900'.str_pad((string) fake()->unique()->numberBetween(0, 999), 3, '0', STR_PAD_LEFT),
            'email' => fake()->unique()->userName().'@example.test',
            'role' => UserRole::Member,
            'admin_level' => null,
            'status' => UserStatus::Active,
            'phone_verified_at' => null,
            'email_verified_at' => null,
            'consent_at' => null,
            'last_login_at' => null,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's phone and email should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'phone_verified_at' => null,
            'email_verified_at' => null,
        ]);
    }

    public function moderator(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'admin_level' => AdminLevel::Moderator,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'admin_level' => AdminLevel::SuperAdmin,
        ]);
    }
}
