<?php

namespace Vault\Auth;

use Vault\Exception\AuthenticationException;
use Vault\Http\HttpClient;

final class AuthApi
{
    private $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    public function login($path, array $credentials)
    {
        return $this->acceptLoginResponse($this->http->post($path, $credentials));
    }

    public function acceptLoginResponse(array $result)
    {
        $auth = $result['auth'] ?? null;
        $token = is_array($auth) ? ($auth['client_token'] ?? null) : null;
        if (!is_string($token) || $token === '') {
            throw new AuthenticationException('Vault login response did not contain a client token.');
        }

        $this->http->setToken($token);
        return $auth;
    }

    public function lookupSelf()
    {
        $result = $this->http->get('auth/token/lookup-self');
        return isset($result['data']) ? $result['data'] : array();
    }

    public function renewSelf($increment = null)
    {
        $payload = $increment === null ? array() : array('increment' => (int) $increment);
        return $this->http->post('auth/token/renew-self', $payload);
    }

    public function revokeSelf()
    {
        $result = $this->http->post('auth/token/revoke-self', array());
        $this->http->setToken(null);
        return $result;
    }
}
