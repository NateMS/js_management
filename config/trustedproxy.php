<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | The proxies whose X-Forwarded-* headers the application believes: the
    | scheme, host and client address a request really arrived with. Laravel's
    | TrustProxies middleware reads this when no proxies are set in
    | bootstrap/app.php.
    |
    | Unset, as in production, none is trusted. .env.example sets `*` for the
    | development stack (compose.yaml), which sits behind devdoor: the door
    | terminates TLS and forwards plain HTTP, and without its headers every
    | link, form and redirect would point at http://.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
