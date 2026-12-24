<?php

return [

    /*
     * The users the button may sign in as: one email, or several separated
     * by commas. Each gets its own button. Leave DEV_LOGIN_EMAIL unset and
     * the package does nothing: no route and no button.
     */
    'emails' => env('DEV_LOGIN_EMAIL', ''),

    /*
     * The environments (APP_ENV) the button may run in. It never runs in
     * production, even when production is listed here.
     */
    'environments' => ['local'],

    /*
     * The auth guard to sign in with. Null uses the app's default guard.
     * On a Filament login page the panel's own guard is used.
     */
    'guard' => null,

    /*
     * Where to go after signing in when the visitor wasn't heading for a
     * particular page. Null is "/". A Filament login page goes to its panel.
     */
    'redirect_to' => null,

    /*
     * Create the user from its model factory when no user has the email.
     * Turn this off when users need a role or other set-up a factory
     * doesn't give them.
     */
    'create_missing_users' => true,

    /*
     * Add the button to every Filament panel's login page. The hook is the
     * name of a Filament render hook.
     */
    'filament' => [
        'enabled' => true,
        'hook' => 'panels::auth.login.form.before',
    ],

    'path' => 'dev-login',

    'middleware' => ['web'],

];
