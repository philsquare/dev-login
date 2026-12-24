<?php

namespace Philsquare\DevLogin\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase as Orchestra;
use Philsquare\DevLogin\DevLoginServiceProvider;
use Philsquare\DevLogin\Tests\Fixtures\User;

#[WithMigration]
abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [DevLoginServiceProvider::class];
    }

    /**
     * The config a test starts with instead of the defaults below, keyed by
     * test method. The key "env" sets APP_ENV. It has to be in place before
     * the app boots, because the route is registered at boot.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $startsWith = [];

    protected function setUp(): void
    {
        parent::setUp();

        // The app runs as "local" here, so Laravel checks CSRF tokens as it
        // would in a browser. These tests post without a page to take one from.
        $this->withoutMiddleware(array_filter([
            'Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery',
            'Illuminate\\Foundation\\Http\\Middleware\\ValidateCsrfToken',
            'Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken',
        ], class_exists(...)));
    }

    protected function defineEnvironment($app): void
    {
        $config = [
            'env' => 'local',
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'auth.providers.users.model' => User::class,
            // Stopping `composer serve` abruptly can leave its .env behind in the
            // Testbench skeleton; the tests must not pick its session driver up.
            'session.driver' => 'array',
            'dev-login.emails' => 'dev@example.com',
            ...($this->startsWith[$this->name()] ?? []),
        ];

        $environment = $config['env'];
        unset($config['env']);

        $app->detectEnvironment(fn (): string => $environment);

        foreach ($config as $key => $value) {
            $app['config']->set($key, $value);
        }
    }

    protected function buttons(array $data = []): string
    {
        return trim(view('dev-login::buttons', $data)->render());
    }
}
