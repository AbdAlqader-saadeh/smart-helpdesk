<?php

namespace App\Services;

use App\Models\SsoConnection;
use App\Support\SafeUrl;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * OpenID Connect, authorization code flow with PKCE.
 *
 * The ID token is read from the provider's token endpoint over TLS, never from the
 * browser, so TLS authenticates it (OpenID Connect Core 3.1.3.7) and no key set is needed.
 */
class OpenIdConnect
{
    /** @throws RuntimeException */
    public function authorizationUrl(SsoConnection $connection, string $redirectUri, string $state, string $nonce, string $verifier): string
    {
        $endpoint = $this->discover($connection)['authorization_endpoint'];
        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $connection->client_id,
            'redirect_uri' => $redirectUri,
            'scope' => 'openid email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').$query;
    }

    /**
     * Trade the code for an ID token and return the verified email in it.
     *
     * @throws RuntimeException
     */
    public function verifiedEmail(SsoConnection $connection, string $code, string $redirectUri, string $nonce, string $verifier): string
    {
        $endpoint = $this->discover($connection)['token_endpoint'];

        try {
            $response = $this->http($endpoint)->asForm()->post($endpoint, [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'client_id' => $connection->client_id,
                'client_secret' => $connection->client_secret,
                'code_verifier' => $verifier,
            ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The identity provider could not be reached.', previous: $exception);
        }

        $payload = explode('.', (string) $response->json('id_token'))[1] ?? '';
        $claims = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);

        $valid = $response->successful()
            && is_array($claims)
            && ($claims['iss'] ?? null) === $connection->issuer
            && in_array($connection->client_id, (array) ($claims['aud'] ?? []), true)
            && ($claims['exp'] ?? 0) > time()
            && hash_equals($nonce, (string) ($claims['nonce'] ?? ''))
            // An unverified address could be anyone's.
            && filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
            && is_string($claims['email'] ?? null);

        if (! $valid) {
            throw new RuntimeException('The identity provider did not confirm this sign-in.');
        }

        return $claims['email'];
    }

    /** @return array{authorization_endpoint: string, token_endpoint: string} */
    public function discover(SsoConnection $connection): array
    {
        $url = rtrim($connection->issuer, '/').'/.well-known/openid-configuration';

        try {
            $response = $this->http($url)->get($url);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The identity provider could not be reached.', previous: $exception);
        }

        $document = $response->json();
        $authorization = $document['authorization_endpoint'] ?? '';
        $token = $document['token_endpoint'] ?? '';

        if (! $response->successful() || ($document['issuer'] ?? null) !== $connection->issuer
            || ! is_string($authorization) || ! str_starts_with($authorization, 'https://')
            || ! is_string($token) || $token === '') {
            throw new RuntimeException('This is not a usable OpenID Connect issuer.');
        }

        return ['authorization_endpoint' => $authorization, 'token_endpoint' => $token];
    }

    /** The issuer is typed by a customer's admin, so every address is checked. */
    private function http(string $url): PendingRequest
    {
        $options = SafeUrl::options($url);
        if ($options === null) {
            throw new RuntimeException('The identity provider address is not allowed.');
        }

        return Http::withOptions(['allow_redirects' => false] + ($options === [] ? [] : ['curl' => $options]))
            ->acceptJson()->timeout(10);
    }
}
