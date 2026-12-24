<?php

namespace Philsquare\DevLogin\Tests;

use Illuminate\Support\Facades\Route;
use Philsquare\DevLogin\DevLogin;
use Philsquare\DevLogin\Tests\Fixtures\User;

class TurnedOffTest extends TestCase
{
    protected array $startsWith = [
        'test_it_is_off_without_an_email' => [
            'dev-login.emails' => '',
        ],
        'test_it_is_off_outside_the_configured_environments' => [
            'env' => 'staging',
        ],
        'test_it_is_off_in_production_even_when_production_is_listed' => [
            'env' => 'production',
            'dev-login.environments' => ['local', 'production'],
        ],
        'test_it_is_off_when_no_environment_is_listed' => [
            'dev-login.environments' => [],
        ],
    ];

    public function test_it_is_off_without_an_email(): void
    {
        $this->assertTurnedOff();
    }

    public function test_it_is_off_outside_the_configured_environments(): void
    {
        $this->assertTurnedOff();
    }

    public function test_it_is_off_in_production_even_when_production_is_listed(): void
    {
        $this->assertTurnedOff();
    }

    public function test_it_is_off_when_no_environment_is_listed(): void
    {
        $this->assertTurnedOff();
    }

    public function test_the_route_refuses_once_the_app_stops_being_local(): void
    {
        // The route was registered at boot; the environment changes after.
        $this->assertTrue(Route::has('dev-login'));
        User::factory()->create(['email' => 'dev@example.com']);

        $this->app->detectEnvironment(fn (): string => 'production');

        $this->post('/dev-login', ['email' => 'dev@example.com'])->assertNotFound();
        $this->assertGuest();
        $this->assertSame('', $this->buttons());
    }

    protected function assertTurnedOff(): void
    {
        $this->assertFalse(app(DevLogin::class)->enabled());
        $this->assertFalse(Route::has('dev-login'));
        $this->assertSame('', $this->buttons());

        $this->post('/dev-login', ['email' => 'dev@example.com'])->assertNotFound();
        $this->assertGuest();
    }
}
