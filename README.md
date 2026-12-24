# Dev Login

A one-click login button for Laravel apps running locally. Set one line in `.env` and a "Log in as …" button appears on the login page of every Filament panel.

It has no list of allowed hostnames, so it works the same on `localhost`, a `.test` domain, a Tailscale name or a LAN address.

## Install

The package isn't on Packagist, so tell Composer where it lives, then require it:

```bash
composer config repositories.dev-login vcs https://github.com/philsquare/dev-login
composer require --dev philsquare/dev-login
```

The repo is public, so this needs no SSH key or token, on your machine or anywhere else that runs `composer install`.

Add the user to sign in as to `.env`:

```dotenv
DEV_LOGIN_EMAIL=dev@example.com
```

That's it for a Filament app. For several users, separate them with commas; each gets a button:

```dotenv
DEV_LOGIN_EMAIL=admin@example.com,editor@example.com
```

Install it with `--dev`, so a deploy that runs `composer install --no-dev` never downloads it.

## When it is on

All three must hold, or there is no route and no button:

1. `APP_ENV` is not `production`. This can't be configured away.
2. `APP_ENV` is one of `dev-login.environments` (`local` unless you change it).
3. `DEV_LOGIN_EMAIL` is set.

The route signs in only as an email listed in `DEV_LOGIN_EMAIL`. Posting any other email gets a 403.

If no user has the email, one is created from the user model's factory. Turn that off with `create_missing_users` when users need a role or other set-up.

## A login page that isn't Filament

Include the buttons where you want them:

```blade
@includeIf('dev-login::buttons')
```

`@includeIf` draws nothing when the package isn't installed, so the view is safe in production. It takes a few options:

```blade
@includeIf('dev-login::buttons', [
    'redirect' => '/dashboard',   // where to go after signing in
    'class' => 'underline',       // classes for the <button>
    'label' => 'Developer login', // instead of "Log in as dev@example.com"
    'guard' => 'web',
])
```

After signing in you land on the page you were trying to open, if there was one. Otherwise you go to `redirect`, then `dev-login.redirect_to`, then `/`. A redirect that leaves the site is ignored.

## Config

Nothing needs publishing. To change a default:

```bash
php artisan vendor:publish --tag=dev-login-config
```

| Key | Default | What it does |
|---|---|---|
| `emails` | `env('DEV_LOGIN_EMAIL')` | Who the buttons sign in as |
| `environments` | `['local']` | Where it may run; never production |
| `guard` | `null` | Auth guard; a Filament page uses its panel's guard |
| `redirect_to` | `null` | Where to go when there is no intended page |
| `create_missing_users` | `true` | Create a missing user from its factory |
| `filament.enabled` | `true` | Add the buttons to Filament login pages |
| `filament.hook` | `panels::auth.login.form.before` | Which Filament render hook draws them |
| `path` | `dev-login` | The URL the buttons post to |
| `middleware` | `['web']` | Middleware on that route |

## Replacing spatie/laravel-login-link

1. `composer remove spatie/laravel-login-link`
2. Delete `config/login-link.php` and `LOGIN_LINK_HOSTS` from `.env` and `.env.example`.
3. Delete the view that holds `<x-login-link />` and the render hook that draws it (usually in `AppServiceProvider` or the panel provider).
4. Install this package and set `DEV_LOGIN_EMAIL` to the email that link used.

## Working on the package

```bash
composer install
composer test    # the test suite
composer serve   # a Filament panel with dev login on, at http://<host>:8090/admin
```

`composer.json` ignores one security advisory (`PKSA-fzw3-cjhk-3239`, in a spreadsheet library Filament depends on). Filament is installed here only to test the login page hook, and that library never runs. An app that installs this package does not get Filament or that library from it.
