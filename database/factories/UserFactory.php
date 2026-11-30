<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Factory for the LEGACY users table (phone login, role, businessid pointer).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        $phone = '07'.fake()->unique()->numerify('########');

        return [
            'businessid' => 'MB000000',
            'name' => fake()->name(),
            'phone' => $phone,
            'email' => fake()->unique()->safeEmail(),
            'username' => $phone,
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'Owner',
            'userimg' => 'def.png',
            'online' => 0,
            'expdate' => now()->addDays(30)->toDateTimeString(),
        ];
    }

    public function role(string $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }
}
