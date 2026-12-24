<?php

namespace Philsquare\DevLogin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class DevLogin
{
    public function __construct(protected Application $app) {}

    /**
     * On only when all three hold: the app is not in production, APP_ENV is
     * one of the configured environments, and at least one email is set.
     *
     * There is no host check. A host allowlist reads the request's Host
     * header, which the visitor writes, and it breaks the button on any
     * hostname that isn't listed (a VPN hostname, a LAN address).
     */
    public function enabled(): bool
    {
        if ($this->app->environment('production')) {
            return false;
        }

        $environments = array_filter((array) config('dev-login.environments'));

        if ($environments === [] || ! $this->app->environment($environments)) {
            return false;
        }

        return $this->entries() !== [];
    }

    /**
     * The emails to offer on a Filament panel's login page: those listed for
     * that panel ("admin:boss@example.com") and those listed for no panel in
     * particular. Without a panel, only the latter.
     *
     * @return list<string>
     */
    public function emails(?string $panel = null): array
    {
        $emails = [];

        foreach ($this->entries() as [$listedPanel, $email]) {
            if ($listedPanel === null || $listedPanel === $panel) {
                $emails[] = $email;
            }
        }

        return array_values(array_unique($emails));
    }

    /**
     * The email as it is written in the config, or null when it isn't listed
     * for this panel.
     */
    public function listed(string $email, ?string $panel = null): ?string
    {
        foreach ($this->emails($panel) as $listed) {
            if (strcasecmp($listed, trim($email)) === 0) {
                return $listed;
            }
        }

        return null;
    }

    /**
     * Every configured email with the panel ID written before it, if any.
     *
     * @return list<array{?string, string}>
     */
    protected function entries(): array
    {
        $configured = config('dev-login.emails', []);

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        $entries = [];

        foreach ((array) $configured as $entry) {
            $entry = trim((string) $entry);

            [$panel, $email] = str_contains($entry, ':')
                ? array_map(trim(...), explode(':', $entry, 2))
                : [null, $entry];

            if ($email !== '') {
                $entries[] = [$panel, $email];
            }
        }

        return $entries;
    }

    /**
     * A guard asked for by the form is used only when the app defines it.
     */
    public function guard(?string $requested = null): ?string
    {
        if (filled($requested) && array_key_exists($requested, (array) config('auth.guards'))) {
            return $requested;
        }

        return config('dev-login.guard');
    }

    /**
     * Only finds users. A missing one is an error, never created: the emails
     * are meant to be users the app has seeded, with their roles and data.
     */
    public function user(string $email, ?string $guard = null): Authenticatable
    {
        $guard ??= Auth::getDefaultDriver();

        return Auth::guard($guard)->getProvider()->retrieveByCredentials(['email' => $email])
            ?? throw new RuntimeException(
                "Dev login: no user on the [{$guard}] guard has the email [{$email}]. Seed that user, or change DEV_LOGIN_EMAIL."
            );
    }
}
