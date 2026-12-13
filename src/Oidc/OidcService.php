<?php

use Jumbojett\OpenIDConnectClient;

final class OidcService
{
    private OpenIDConnectClient $client;

    public function __construct()
    {
        $issuer = (string) getenv('OIDC_ISSUER_URL');
        $clientId = (string) getenv('OIDC_CLIENT_ID');
        $clientSecret = (string) getenv('OIDC_CLIENT_SECRET');
        $redirectUri = (string) getenv('OIDC_REDIRECT_URI');

        if ($issuer === '' || str_contains($issuer, 'example.invalid')
            || $clientId === '' || str_contains($clientId, 'replace-with')
            || $clientSecret === '' || str_contains($clientSecret, 'replace-with')
            || $redirectUri === '' || str_contains($redirectUri, 'example.invalid')) {
            throw new RuntimeException('OIDC is not configured. Copy .env.example to .env and set the Authentik values.');
        }

        $this->client = new OpenIDConnectClient($issuer, $clientId, $clientSecret, $issuer);
        $this->client->setRedirectURL($redirectUri);
        $this->client->setAllowImplicitFlow(false);
        $this->client->setCodeChallengeMethod('S256');

        $scopes = preg_split('/\s+/', (string) getenv('OIDC_SCOPES'), -1, PREG_SPLIT_NO_EMPTY);
        if (!$scopes) {
            $scopes = ['openid', 'profile', 'email'];
        }
        $this->client->addScope(array_values(array_diff($scopes, ['openid'])));
    }

    public function startLogin(): void
    {
        $this->client->authenticate();
    }

    public function handleCallback(): array
    {
        // The library removes openid_connect_nonce after successful JWT validation.
        // Preserve it before authenticate() so the application-level nonce check
        // can still validate the returned claims afterwards.
        $expectedNonce = $_SESSION['openid_connect_nonce'] ?? null;

        if (!$this->client->authenticate()) {
            throw new RuntimeException('OIDC authentication was not completed.');
        }

        $claims = $this->client->getVerifiedClaims();
        if (!is_object($claims)) {
            throw new RuntimeException('OIDC claims were not available.');
        }

        $claimIssuer = isset($claims->iss) ? rtrim((string) $claims->iss, '/') : '';
        $configuredIssuer = rtrim((string) getenv('OIDC_ISSUER_URL'), '/');
        if ($claimIssuer === '' || $claimIssuer !== $configuredIssuer) {
            throw new RuntimeException('OIDC issuer validation failed.');
        }

        $clientId = (string) getenv('OIDC_CLIENT_ID');
        $audience = is_array($claims->aud ?? null) ? $claims->aud : [$claims->aud ?? null];
        if (!in_array($clientId, $audience, true)) {
            throw new RuntimeException('OIDC audience validation failed.');
        }

        if (!isset($claims->exp) || !is_int($claims->exp) || $claims->exp < time()) {
            throw new RuntimeException('OIDC token expiration validation failed.');
        }

        if (!isset($claims->nonce) || !is_string($claims->nonce)
            || $expectedNonce === null || !hash_equals((string) $expectedNonce, $claims->nonce)) {
            throw new RuntimeException('OIDC nonce validation failed.');
        }

        $preferredUsername = $claims->preferred_username
            ?? $claims->username
            ?? $claims->sub
            ?? '';
        $displayName = $claims->name
            ?? trim(($claims->given_name ?? '') . ' ' . ($claims->family_name ?? ''))
            ?: (string) $preferredUsername;

        $groupsClaim = (string) (getenv('OIDC_GROUPS_CLAIM') ?: 'groups');
        $groups = $claims->{$groupsClaim} ?? [];
        if (is_string($groups)) {
            $groups = preg_split('/[\s,]+/', $groups, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        } elseif (!is_array($groups)) {
            $groups = [];
        }
        $groups = array_values(array_unique(array_filter(array_map('strval', $groups), 'strlen')));

        return [
            'subject' => (string) ($claims->sub ?? ''),
            'username' => (string) $preferredUsername,
            'display_name' => (string) $displayName,
            'email' => (string) ($claims->email ?? ''),
            'groups' => $groups,
            'id_token' => $this->client->getIdToken(),
        ];
    }

    public function logoutRedirect(?string $idToken): void
    {
        $redirectUri = (string) getenv('OIDC_REDIRECT_URI');
        $parts = parse_url($redirectUri);
        $postLogoutUri = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '')
            . (isset($parts['port']) ? ':' . $parts['port'] : '') . '/';

        try {
            $this->client->signOut((string) ($idToken ?? ''), $postLogoutUri);
        } catch (Throwable) {
            header('Location: /', true, 302);
            exit;
        }
    }
}
