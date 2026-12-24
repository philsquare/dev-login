<?php

namespace Philsquare\DevLogin\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;

/**
 * Sets up the app that `composer serve` runs, so the button can be clicked
 * in a browser. See testbench.yaml.
 */
class DemoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['auth.providers.users.model' => User::class]);
    }
}
