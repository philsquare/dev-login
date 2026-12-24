<?php

namespace Philsquare\DevLogin\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Philsquare\DevLogin\DevLogin;

class LoginController
{
    public function __invoke(Request $request, DevLogin $devLogin): RedirectResponse
    {
        abort_unless($devLogin->enabled(), 404);

        $email = $devLogin->listed((string) $request->input('email'));

        abort_if($email === null, 403, 'That email is not listed in DEV_LOGIN_EMAIL.');

        $guard = $devLogin->guard($request->input('guard'));

        Auth::guard($guard)->login($devLogin->user($email, $guard));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return redirect()->to($this->redirectUrl($request));
    }

    /**
     * The page the visitor was heading for when they were sent to log in,
     * else the page the form asked for, else the configured one, else "/".
     */
    protected function redirectUrl(Request $request): string
    {
        $requested = (string) $request->input('redirect');

        $fallback = $requested !== '' && $this->staysOnThisSite($request, $requested)
            ? $requested
            : (config('dev-login.redirect_to') ?: '/');

        return redirect()->intended($fallback)->getTargetUrl();
    }

    /**
     * A path on this site, or a full URL on the host the request came to.
     */
    protected function staysOnThisSite(Request $request, string $url): bool
    {
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//') && ! str_starts_with($url, '/\\');
        }

        return parse_url($url, PHP_URL_HOST) === $request->getHost();
    }
}
