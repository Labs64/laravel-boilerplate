<?php

namespace Database\Factories;

use App\Models\Auth\User\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= bcrypt('secret'),
            'active' => true,
            'confirmed' => true,
            'confirmation_code' => (string) Str::uuid(),
            'remember_token' => Str::random(10),
        ];
    }
}
