<?php

namespace Philsquare\DevLogin\Http;

use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Philsquare\DevLogin\DevLogin;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class LoginController
{
    public function __invoke(Request $request, DevLogin $devLogin): RedirectResponse
    {
        abort_unless($devLogin->enabled(), 404);

        $panel = $request->input('panel');
        $panel = is_string($panel) && $panel !== '' ? $panel : null;

        $email = $devLogin->listed((string) $request->input('email'), $panel);

        abort_if($email === null, 403, 'That email is not listed in DEV_LOGIN_EMAIL for this login page.');

        $guard = $devLogin->guard($request->input('guard'));

        Auth::guard($guard)->login($devLogin->user($email, $guard));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return redirect()->to($this->redirectUrl($request, $panel));
    }

    /**
     * The page the visitor was heading for when they were sent to log in,
     * else the page the form asked for, else the configured one, else "/".
     *
     * On a Filament panel's login page, a page outside that panel is skipped:
     * it was remembered from a visit to another panel, which this user may
     * not be allowed in.
     */
    protected function redirectUrl(Request $request, ?string $panel): string
    {
        $requested = (string) $request->input('redirect');

        $fallback = $requested !== '' && $this->staysOnThisSite($request, $requested)
            ? $requested
            : (config('dev-login.redirect_to') ?: '/');

        $intended = $request->hasSession() ? $request->session()->pull('url.intended') : null;

        if (blank($intended) || ($this->isFilamentPanel($panel) && ! $this->isInPanel($intended, $panel))) {
            return $fallback;
        }

        return $intended;
    }

    protected function isFilamentPanel(?string $panel): bool
    {
        return $panel !== null
            && class_exists(Filament::class)
            && array_key_exists($panel, Filament::getPanels());
    }

    /**
     * Filament names every route of a panel "filament.{panel}.…". Going by
     * the name rather than the path also works for a panel at "/" and for
     * panels told apart by domain.
     */
    protected function isInPanel(string $url, string $panel): bool
    {
        try {
            $route = Route::getRoutes()->match(Request::create($url));
        } catch (HttpExceptionInterface) {
            return false;
        }

        return str_starts_with((string) $route->getName(), "filament.{$panel}.");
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
