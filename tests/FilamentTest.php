<?php

namespace Philsquare\DevLogin\Tests;

use Philsquare\DevLogin\DevLoginServiceProvider;
use Philsquare\DevLogin\Tests\Fixtures\AdminPanelProvider;
use Philsquare\DevLogin\Tests\Fixtures\User;

class FilamentTest extends TestCase
{
    protected $enablesPackageDiscoveries = true;

    protected array $startsWith = [
        'test_the_panel_login_page_has_no_button_when_dev_login_is_off' => [
            'dev-login.emails' => '',
        ],
        'test_the_panel_button_can_be_turned_off' => [
            'dev-login.filament.enabled' => false,
        ],
    ];

    protected function getPackageProviders($app): array
    {
        return [DevLoginServiceProvider::class, AdminPanelProvider::class];
    }

    public function test_the_panel_login_page_has_the_button(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Log in as dev@example.com')
            ->assertSee('action="'.route('dev-login').'"', escape: false)
            ->assertSee('name="redirect" value="'.url('admin').'"', escape: false)
            ->assertSee('name="guard" value="web"', escape: false);
    }

    public function test_the_button_signs_in_and_lands_on_the_panel(): void
    {
        $user = User::factory()->create(['email' => 'dev@example.com']);

        $this->post('/dev-login', ['email' => 'dev@example.com', 'redirect' => url('admin'), 'guard' => 'web'])
            ->assertRedirect(url('admin'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_panel_login_page_has_no_button_when_dev_login_is_off(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertDontSee('Log in as')
            ->assertDontSee('dev-login');
    }

    public function test_the_panel_button_can_be_turned_off(): void
    {
        $this->get('/admin/login')->assertOk()->assertDontSee('Log in as');
    }
}
