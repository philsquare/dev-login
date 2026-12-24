<?php

namespace Philsquare\DevLogin\Tests\Fixtures;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => 'Dev User',
            'email' => 'user'.random_int(1000, 999999).'@example.com',
            'password' => 'password',
        ];
    }
}
