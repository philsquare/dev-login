<?php

namespace Philsquare\DevLogin\Tests;

use Philsquare\DevLogin\DevLoginServiceProvider;
use Philsquare\DevLogin\Tests\Fixtures\AdminPanelProvider;
use Philsquare\DevLogin\Tests\Fixtures\AppPanelProvider;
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
        'test_each_panel_offers_its_own_users' => [
            'dev-login.emails' => 'admin:boss@example.com,app:member@example.com,dev@example.com',
        ],
        'test_a_panel_with_no_users_listed_has_no_button' => [
            'dev-login.emails' => 'admin:boss@example.com',
        ],
    ];

    protected function getPackageProviders($app): array
    {
        return [DevLoginServiceProvider::class, AdminPanelProvider::class, AppPanelProvider::class];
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

    public function test_each_panel_offers_its_own_users(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Log in as boss@example.com')
            ->assertSee('Log in as dev@example.com')
            ->assertDontSee('member@example.com')
            ->assertSee('name="panel" value="admin"', escape: false);

        $this->get('/app/login')
            ->assertOk()
            ->assertSee('Log in as member@example.com')
            ->assertSee('Log in as dev@example.com')
            ->assertDontSee('boss@example.com')
            ->assertSee('name="panel" value="app"', escape: false)
            ->assertSee('name="guard" value="member"', escape: false);
    }

    public function test_a_panel_with_no_users_listed_has_no_button(): void
    {
        $this->get('/app/login')->assertOk()->assertDontSee('Log in as');
    }

    public function test_it_does_not_go_to_a_page_of_another_panel(): void
    {
        $user = User::factory()->create(['email' => 'dev@example.com']);

        // Turned away from one panel, then signs in on the other.
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertSame(url('admin'), session('url.intended'));

        $this->post('/dev-login', $this->appPanelForm())->assertRedirect(url('app'));

        $this->assertAuthenticatedAs($user, 'member');
        $this->assertGuest('web');
        $this->assertNull(session('url.intended'));
    }

    public function test_it_goes_to_the_page_of_this_panel_the_visitor_was_heading_for(): void
    {
        User::factory()->create(['email' => 'dev@example.com']);

        $this->withSession(['url.intended' => url('app?tab=open')])
            ->post('/dev-login', $this->appPanelForm())
            ->assertRedirect(url('app?tab=open'));
    }

    public function test_it_skips_a_page_that_does_not_exist(): void
    {
        User::factory()->create(['email' => 'dev@example.com']);

        $this->withSession(['url.intended' => url('app/gone')])
            ->post('/dev-login', $this->appPanelForm())
            ->assertRedirect(url('app'));
    }

    /**
     * What the button on the app panel's login page posts.
     */
    protected function appPanelForm(): array
    {
        return ['email' => 'dev@example.com', 'redirect' => url('app'), 'panel' => 'app', 'guard' => 'member'];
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
