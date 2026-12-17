<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenID Connect
    |--------------------------------------------------------------------------
    |
    | API requests authenticate with an access token (JWT) issued by the
    | central identity provider. Tokens are validated against the provider's
    | JWKS and the user is resolved from the configured e-mail claim.
    |
    */

    'issuer' => env('OIDC_ISSUER'),

    'client_id' => env('OIDC_CLIENT_ID'),

    'client_secret' => env('OIDC_CLIENT_SECRET'),

    'email_claim' => env('OIDC_EMAIL_CLAIM', 'email'),

    // Allowed clock skew in seconds when checking exp / nbf.
    'leeway' => (int) env('OIDC_LEEWAY', 60),

    // Seconds to cache the discovery document and JWKS.
    'cache_ttl' => (int) env('OIDC_CACHE_TTL', 3600),
    'timeout' => (int) env('OIDC_TIMEOUT', 5),

];
