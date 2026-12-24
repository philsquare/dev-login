<?php

namespace Philsquare\DevLogin\Tests\Fixtures;

use Illuminate\Database\Seeder;

/**
 * The users in testbench.yaml's DEV_LOGIN_EMAIL. Safe to run again: `composer
 * serve` keeps its database between runs.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['boss@example.com', 'member@example.com', 'dev@example.com'] as $email) {
            if (User::where('email', $email)->doesntExist()) {
                User::factory()->create(['email' => $email]);
            }
        }
    }
}
