<?php

namespace Tests\Feature\Auth;

use Tests\Feature\FeatureTestCase;
use Tests\Traits\OidcTokens;

class OidcApiTest extends FeatureTestCase
{
    use OidcTokens;

    public function testItShouldAuthenticateApiWithOidcAccessToken()
    {
        $this->withToken($this->oidcToken())
            ->getJson(route('api.ping'))
            ->assertOk()
            ->assertJson(['status' => 'ok']);
    }

    public function testItShouldRejectAuthorizedPartyWithoutAudience()
    {
        $this->withToken($this->oidcToken(['aud' => 'account', 'azp' => 'akaunting-api']))
            ->getJson(route('api.ping'))
            ->assertUnauthorized();
    }

    public function testItShouldRejectEmailWithoutVerification()
    {
        $this->withToken($this->oidcToken(['email_verified' => null]))
            ->getJson(route('api.ping'))
            ->assertUnauthorized();
    }

    public function testItShouldRejectUnverifiedEmail()
    {
        $this->withToken($this->oidcToken(['email_verified' => false]))
            ->getJson(route('api.ping'))
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer realm="' . config('app.name') . '", error="invalid_token"');
    }

    public function testItShouldRejectBasicAuth()
    {
        $this->withHeaders(['Authorization' => 'Basic ' . base64_encode('test@company.com:123456')])
            ->getJson(route('api.ping'))
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer realm="' . config('app.name') . '"');
    }

    public function testItShouldRejectMissingToken()
    {
        $this->getJson(route('api.ping'))
            ->assertUnauthorized();
    }

    public function testItShouldRejectExpiredToken()
    {
        $this->withToken($this->oidcToken(['exp' => time() - 3600]))
            ->getJson(route('api.ping'))
            ->assertUnauthorized()
            ->assertJson(['error' => 'invalid_token']);
    }

    public function testItShouldRejectTokenForAnotherAudience()
    {
        $this->withToken($this->oidcToken(['aud' => 'another-client']))
            ->getJson(route('api.ping'))
            ->assertUnauthorized();
    }

    public function testItShouldRejectTokenFromAnotherIssuer()
    {
        $this->withToken($this->oidcToken(['iss' => 'https://evil.example.test']))
            ->getJson(route('api.ping'))
            ->assertUnauthorized();
    }

    public function testItShouldRejectTamperedToken()
    {
        [$header, , $signature] = explode('.', $this->oidcToken());

        $payload = $this->base64UrlEncode(json_encode([
            'iss' => $this->oidcIssuer,
            'aud' => 'akaunting-api',
            'email' => 'test@company.com',
            'email_verified' => true,
            'exp' => time() + 300,
        ]));

        $this->withToken($header . '.' . $payload . '.' . $signature)
            ->getJson(route('api.ping'))
            ->assertUnauthorized();
    }

    public function testItShouldRejectSymmetricallySignedToken()
    {
        $token = $this->oidcToken();
        [, $payload] = explode('.', $token);
        $header = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $header . '.' . $payload, 'test-only-secret', true));

        $this->withToken($header . '.' . $payload . '.' . $signature)
            ->getJson(route('api.ping'))
            ->assertUnauthorized();
    }

    public function testItShouldRejectTokenForUnknownUser()
    {
        $this->withToken($this->oidcToken(['email' => 'nobody@example.test']))
            ->getJson(route('api.ping'))
            ->assertUnauthorized();
    }
}
