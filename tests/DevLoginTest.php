<?php

namespace Philsquare\DevLogin\Tests;

use Philsquare\DevLogin\Tests\Fixtures\User;
use RuntimeException;

class DevLoginTest extends TestCase
{
    protected array $startsWith = [
        'test_it_draws_a_button_for_each_email' => [
            'dev-login.emails' => 'admin@example.com, editor@example.com,admin@example.com',
        ],
        'test_it_says_which_user_is_missing_when_it_may_not_create_one' => [
            'dev-login.create_missing_users' => false,
        ],
        'test_it_falls_back_to_the_configured_page' => [
            'dev-login.redirect_to' => '/home',
        ],
    ];

    public function test_it_draws_a_button_for_the_configured_email(): void
    {
        $html = $this->buttons();

        $this->assertStringContainsString('action="'.route('dev-login').'"', $html);
        $this->assertStringContainsString('name="email" value="dev@example.com"', $html);
        $this->assertStringContainsString('Log in as dev@example.com', $html);
    }

    public function test_it_draws_a_button_for_each_email(): void
    {
        $html = $this->buttons();

        $this->assertSame(2, substr_count($html, '<form'));
        $this->assertStringContainsString('value="admin@example.com"', $html);
        $this->assertStringContainsString('value="editor@example.com"', $html);
    }

    public function test_the_button_takes_a_label_a_class_and_a_redirect(): void
    {
        $html = $this->buttons(['label' => 'Developer login', 'class' => 'underline', 'redirect' => '/dashboard']);

        $this->assertStringContainsString('class="underline">Developer login</button>', $html);
        $this->assertStringContainsString('name="redirect" value="/dashboard"', $html);
    }

    public function test_it_signs_in_as_the_configured_user(): void
    {
        $user = User::factory()->create(['email' => 'dev@example.com']);

        $this->post('/dev-login', ['email' => 'dev@example.com'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_it_works_on_a_hostname_nobody_listed(): void
    {
        $user = User::factory()->create(['email' => 'dev@example.com']);

        $this->post('http://devbox.example-tailnet.ts.net:8003/dev-login', ['email' => 'dev@example.com'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_it_refuses_an_email_that_is_not_configured(): void
    {
        User::factory()->create(['email' => 'owner@example.com']);

        $this->post('/dev-login', ['email' => 'owner@example.com'])->assertForbidden();
        $this->post('/dev-login')->assertForbidden();

        $this->assertGuest();
    }

    public function test_it_matches_the_email_whatever_its_case(): void
    {
        $user = User::factory()->create(['email' => 'dev@example.com']);

        $this->post('/dev-login', ['email' => 'Dev@Example.com'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_it_creates_a_missing_user_from_the_factory(): void
    {
        $this->assertSame(0, User::count());

        $this->post('/dev-login', ['email' => 'dev@example.com'])->assertRedirect();

        $this->assertSame(['dev@example.com'], User::pluck('email')->all());
        $this->assertAuthenticatedAs(User::first());
    }

    public function test_it_says_which_user_is_missing_when_it_may_not_create_one(): void
    {
        $this->withoutExceptionHandling();

        try {
            $this->post('/dev-login', ['email' => 'dev@example.com']);
            $this->fail('Expected the missing user to be reported.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('dev@example.com', $exception->getMessage());
        }

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_it_goes_to_the_page_the_form_asks_for(): void
    {
        $this->post('/dev-login', ['email' => 'dev@example.com', 'redirect' => '/admin'])
            ->assertRedirect('/admin');
    }

    public function test_it_goes_to_a_full_url_on_the_same_host(): void
    {
        $this->post('http://devbox.example-tailnet.ts.net:8003/dev-login', [
            'email' => 'dev@example.com',
            'redirect' => 'http://devbox.example-tailnet.ts.net:8003/admin',
        ])->assertRedirect('http://devbox.example-tailnet.ts.net:8003/admin');
    }

    public function test_it_does_not_leave_the_site(): void
    {
        foreach (['https://elsewhere.example/', '//elsewhere.example/', '/\\elsewhere.example'] as $redirect) {
            $this->post('/dev-login', ['email' => 'dev@example.com', 'redirect' => $redirect])
                ->assertRedirect('/');
        }
    }

    public function test_the_page_the_visitor_was_heading_for_comes_first(): void
    {
        $this->withSession(['url.intended' => 'http://localhost/reports/7'])
            ->post('/dev-login', ['email' => 'dev@example.com', 'redirect' => '/admin'])
            ->assertRedirect('http://localhost/reports/7');
    }

    public function test_it_falls_back_to_the_configured_page(): void
    {
        $this->post('/dev-login', ['email' => 'dev@example.com'])->assertRedirect('/home');
    }

    public function test_it_ignores_a_guard_the_app_does_not_define(): void
    {
        $this->post('/dev-login', ['email' => 'dev@example.com', 'guard' => 'nope'])->assertRedirect();

        $this->assertAuthenticated('web');
    }
}
