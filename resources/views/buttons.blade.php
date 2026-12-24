{{--
    One sign-in button for each email in DEV_LOGIN_EMAIL that isn't listed for
    a panel. Draws nothing when dev login is off.

    @includeIf('dev-login::buttons')
    @includeIf('dev-login::buttons', ['redirect' => '/dashboard', 'class' => 'underline'])

    Optional: $redirect, $guard, $label (one label for every button), $class,
    $panel (also draw the emails listed for that panel).
--}}
@php
    $devLogin = app(\Philsquare\DevLogin\DevLogin::class);
@endphp

@if ($devLogin->enabled() && \Illuminate\Support\Facades\Route::has('dev-login'))
    @foreach ($devLogin->emails($panel ?? null) as $devLoginEmail)
        <form method="POST" action="{{ route('dev-login') }}">
            @csrf
            <input type="hidden" name="email" value="{{ $devLoginEmail }}">
            @if (filled($redirect ?? null))
                <input type="hidden" name="redirect" value="{{ $redirect }}">
            @endif
            @if (filled($panel ?? null))
                <input type="hidden" name="panel" value="{{ $panel }}">
            @endif
            @if (filled($guard ?? null))
                <input type="hidden" name="guard" value="{{ $guard }}">
            @endif

            <button type="submit" class="{{ $class ?? '' }}">{{ filled($label ?? null) ? $label : 'Log in as '.$devLoginEmail }}</button>
        </form>
    @endforeach
@endif
