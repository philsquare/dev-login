# Dev Login

A one-click login button for Laravel apps running locally. Set one line in `.env` and a "Log in as …" button appears on the login page of every Filament panel.

It has no list of allowed hostnames, so it works the same on `localhost`, a `.test` domain, a VPN hostname or a LAN address.

## Install

```bash
composer require --dev philsquare/dev-login
```

Add the user to sign in as to `.env`. It must be a user that already exists, such as one your seeders create:

```dotenv
DEV_LOGIN_EMAIL=dev@example.com
```

That's it for a Filament app. For several users, separate them with commas; each gets a button:

```dotenv
DEV_LOGIN_EMAIL=admin@example.com,editor@example.com
```

Install it with `--dev`, so a deploy that runs `composer install --no-dev` never downloads it.

## Several panels

By default every panel's login page offers every email. To offer a user on one panel only, put the panel's ID and a colon before the email:

```dotenv
DEV_LOGIN_EMAIL=admin:boss@example.com,app:member@example.com,dev@example.com
```

Here the `admin` panel offers `boss@` and `dev@`, and the `app` panel offers `member@` and `dev@`. To offer a user on two of three panels, list them once for each.

Each panel signs in with its own guard, so panels with different user models work too.

## When it is on

All three must hold, or there is no route and no button:

1. `APP_ENV` is not `production`. This can't be configured away.
2. `APP_ENV` is one of `dev-login.environments` (`local` unless you change it).
3. `DEV_LOGIN_EMAIL` is set.

The route signs in only as an email listed in `DEV_LOGIN_EMAIL`, and an email listed for one panel only from that panel's login page. Posting any other email gets a 403.

It never creates users. If no user has the email, you get an error that says which email and guard it looked for.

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
    'panel' => 'app',             // also offer the emails listed as "app:…"
])
```

Without `panel`, only emails listed without a panel get a button.

After signing in you land on the page you were trying to open, if there was one. Otherwise you go to `redirect`, then `dev-login.redirect_to`, then `/`. A redirect that leaves the site is ignored. On a Filament panel, the page you were trying to open counts only if it belongs to that panel.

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
| `filament.enabled` | `true` | Add the buttons to Filament login pages |
| `filament.hook` | `panels::auth.login.form.before` | Which Filament render hook draws them |
| `path` | `dev-login` | The URL the buttons post to |
| `middleware` | `['web']` | Middleware on that route |

## Working on the package

```bash
composer install
composer test    # the test suite
composer serve   # two Filament panels with dev login on, at http://<host>:8090/admin and /app
```

`composer.json` ignores one security advisory (`PKSA-fzw3-cjhk-3239`, in a spreadsheet library Filament depends on). Filament is installed here only to test the login page hook, and that library never runs. An app that installs this package does not get Filament or that library from it.
