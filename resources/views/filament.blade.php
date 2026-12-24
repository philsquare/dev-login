{{-- The buttons on a Filament panel's login page, added by the service provider. --}}
@php
    $devLogin = app(\Philsquare\DevLogin\DevLogin::class);
    $devLoginPanel = filament()->getCurrentPanel();
    $devLoginEmails = $devLogin->emails($devLoginPanel?->getId());
@endphp

@if ($devLogin->enabled() && $devLoginEmails !== [] && \Illuminate\Support\Facades\Route::has('dev-login'))
    <div style="display: grid; gap: 0.5rem;">
        @foreach ($devLoginEmails as $devLoginEmail)
            <form method="POST" action="{{ route('dev-login') }}" style="display: grid;">
                @csrf
                <input type="hidden" name="email" value="{{ $devLoginEmail }}">
                <input type="hidden" name="redirect" value="{{ $devLoginPanel ? url($devLoginPanel->getPath()) : '' }}">
                <input type="hidden" name="panel" value="{{ $devLoginPanel?->getId() }}">
                <input type="hidden" name="guard" value="{{ $devLoginPanel?->getAuthGuard() }}">

                <x-filament::button type="submit" color="gray" outlined>
                    Log in as {{ $devLoginEmail }}
                </x-filament::button>
            </form>
        @endforeach
    </div>
@endif
