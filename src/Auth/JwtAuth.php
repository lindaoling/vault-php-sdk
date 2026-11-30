<?php

namespace Vault\Auth;

use Vault\Client;

final class JwtAuth extends AbstractAuth
{
    public function __construct(Client $client, $mount = 'auth/jwt')
    {
        parent::__construct($client, $mount);
    }

    public function login($jwt, $role = null)
    {
        $credentials = array('jwt' => $jwt);
        if ($role !== null) {
            $credentials['role'] = $role;
        }

        return $this->loginWithCredentials($credentials);
    }
}
