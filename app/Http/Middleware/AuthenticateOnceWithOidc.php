<?php

namespace App\Http\Middleware;

use App\Utilities\OidcClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuthenticateOnceWithOidc
{
    /**
     * Authenticate the request for this call only with an OIDC access token
     * (Authorization: Bearer <jwt>) issued by the configured provider.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $this->resolveUser((string) $request->bearerToken());

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
                'error' => 'invalid_token',
                'error_description' => 'The access token provided is expired, revoked, malformed, or invalid.',
            ], 401, [
                'WWW-Authenticate' => sprintf('Bearer realm="%s", error="invalid_token"', config('app.name', 'Akaunting')),
            ]);
        }

        Auth::setUser($user);

        return $next($request);
    }

    /**
     * Whether the (not yet verified) token claims to come from the configured issuer.
     */
    public function isIssuedByProvider(string $token): bool
    {
        $issuer = config('oidc.issuer');
        $claims = json_decode(base64_decode(strtr(explode('.', $token)[1] ?? '', '-_', '+/')), false);

        return ! empty($issuer) && is_object($claims) && is_string($claims->iss ?? null) && rtrim($claims->iss, '/') === rtrim($issuer, '/');
    }

    protected function resolveUser(string $token)
    {
        $issuer = config('oidc.issuer');

        if ($token === '' || empty($issuer) || empty(config('oidc.client_id'))) {
            return null;
        }

        $client = app(OidcClient::class, [
            'provider_url' => $issuer,
            'client_id' => config('oidc.client_id'),
            'client_secret' => config('oidc.client_secret'),
            'issuer' => $issuer,
        ]);

        $client->setTimeout((int) config('oidc.timeout', 5));

        try {
            $claims = $client->validateAccessToken($token);
        } catch (\Throwable $e) {
            Log::warning('OIDC: Access token validation failed', ['error' => $e->getMessage()]);

            return null;
        }

        $email_claim = config('oidc.email_claim', 'email');
        $email = $claims?->{$email_claim} ?? null;

        $email_verified = $claims->email_verified ?? ($email_claim !== 'email');

        if (! is_string($email) || $email === '' || $email_verified !== true) {
            return null;
        }

        return user_model_class()::where('email', $email)->first();
    }
}
