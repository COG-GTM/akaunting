<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * AuthenticateOnceWithDynamicApi — Dispatcher
 *
 * API requests authenticate with a Bearer token only:
 *
 *   Bearer <jwt> from the OIDC provider  →  AuthenticateOnceWithOidc::handle()
 *   Bearer <token> (OAuth module on)      →  AuthenticateOnceWithOAuth::handle()
 *   anything else                         →  401
 */
class AuthenticateOnceWithDynamicApi
{
    public function __construct(
        private readonly AuthenticateOnceWithOAuth $oauthMiddleware,
        private readonly AuthenticateOnceWithOidc $oidcMiddleware,
    ) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $shouldLog = (bool) config('oauth.verbose_log', false) || ! app()->environment('production');

        $authorization = (string) $request->header('Authorization', '');

        if ($shouldLog) {
            Log::debug('API Auth Dispatcher: Authorization header detected', [
                'path' => $request->path(),
                'method' => $request->method(),
                'authorization_type' => preg_match('/^\s*(\w+)\s+/i', $authorization, $m) === 1 ? strtolower($m[1]) : 'none',
                'has_header' => $authorization !== '' ? 'yes' : 'no',
            ]);
        }

        if (preg_match('/^\s*Bearer\s+/i', $authorization) === 1) {
            // Tokens from the OIDC provider go to OIDC; other bearer tokens go to the OAuth module when it is enabled.
            if (config('oauth.enabled', false) && ! $this->oidcMiddleware->isIssuedByProvider((string) $request->bearerToken())) {
                return $this->oauthMiddleware->handle($request, function (Request $req) use ($next) {
                    $req->attributes->set('auth_method', 'oauth');

                    return $next($req);
                });
            }

            return $this->oidcMiddleware->handle($request, function (Request $req) use ($next) {
                $req->attributes->set('auth_method', 'oidc');

                return $next($req);
            });
        }

        $realm = config('app.name', 'Akaunting');

        return response()->json([
            'message'           => 'Unauthenticated.',
            'error'             => 'invalid_request',
            'error_description' => 'Authentication required. Use an OpenID Connect Bearer access token.',
        ], 401, [
            'WWW-Authenticate' => sprintf('Bearer realm="%s"', $realm),
        ]);
    }
}
