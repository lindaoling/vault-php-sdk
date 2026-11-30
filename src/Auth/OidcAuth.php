<?php

namespace Vault\Auth;

use Vault\Client;
use Vault\Exception\AuthenticationException;

final class OidcAuth extends AbstractAuth
{
    public function __construct(Client $client, $mount = 'auth/oidc')
    {
        parent::__construct($client, $mount);
    }

    /**
     * Keep the returned login data in the user's server-side session until the callback.
     */
    public function beginLogin($redirectUri, $role = null)
    {
        $nonce = bin2hex(random_bytes(32));
        $payload = array('redirect_uri' => $redirectUri, 'client_nonce' => $nonce);
        if ($role !== null) {
            $payload['role'] = $role;
        }

        $result = $this->client->request('POST', $this->path('oidc/auth_url'), $payload);
        $url = $result['data']['auth_url'] ?? null;
        $parts = is_string($url) ? parse_url($url) : false;
        if (
            !is_array($parts)
            || empty($parts['host'])
            || !in_array(strtolower($parts['scheme'] ?? ''), array('https', 'http'), true)
        ) {
            throw new AuthenticationException('Vault OIDC authorization response did not contain a valid URL.');
        }

        parse_str($parts['query'] ?? '', $query);
        $state = $query['state'] ?? null;
        if (!is_string($state) || $state === '') {
            throw new AuthenticationException('Vault OIDC authorization URL did not contain a valid state.');
        }

        return array('auth_url' => $url, 'state' => $state, 'client_nonce' => $nonce);
    }

    /**
     * Use pending login data from the current user's session and consume it after the callback.
     */
    public function completeLogin($code, $state, array $pending)
    {
        $expectedState = $pending['state'] ?? null;
        $nonce = $pending['client_nonce'] ?? null;
        if (!is_string($expectedState) || $expectedState === '' || !is_string($nonce) || $nonce === '') {
            throw new AuthenticationException('No pending Vault OIDC login.');
        }
        if (!is_string($state) || !hash_equals($expectedState, $state)) {
            throw new AuthenticationException('Vault OIDC callback state did not match the pending login.');
        }
        if (!is_string($code) || $code === '') {
            throw new AuthenticationException('Vault OIDC callback did not contain an authorization code.');
        }

        $result = $this->client->request('GET', $this->path('oidc/callback'), array(), array(
            'state' => $state,
            'code' => $code,
            'client_nonce' => $nonce,
        ));

        return $this->client->auth()->acceptLoginResponse($result);
    }
}
