<?php

namespace Philsquare\DevLogin;

use Illuminate\Auth\EloquentUserProvider;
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
     * hostname that isn't listed (a Tailscale name, a LAN address).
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

        return $this->emails() !== [];
    }

    /**
     * @return list<string>
     */
    public function emails(): array
    {
        $emails = config('dev-login.emails', []);

        if (is_string($emails)) {
            $emails = explode(',', $emails);
        }

        $emails = array_map(fn (mixed $email): string => trim((string) $email), (array) $emails);

        return array_values(array_unique(array_filter($emails)));
    }

    /**
     * The email as it is written in the config, or null when it isn't listed.
     */
    public function listed(string $email): ?string
    {
        foreach ($this->emails() as $listed) {
            if (strcasecmp($listed, trim($email)) === 0) {
                return $listed;
            }
        }

        return null;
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

    public function user(string $email, ?string $guard = null): Authenticatable
    {
        $provider = Auth::guard($guard)->getProvider();

        if ($user = $provider->retrieveByCredentials(['email' => $email])) {
            return $user;
        }

        if (config('dev-login.create_missing_users') && $provider instanceof EloquentUserProvider) {
            $model = $provider->getModel();

            if (method_exists($model, 'factory')) {
                return $model::factory()->create(['email' => $email]);
            }
        }

        throw new RuntimeException(
            "Dev login: no user has the email [{$email}]. Create or seed that user, or change DEV_LOGIN_EMAIL."
        );
    }
}
