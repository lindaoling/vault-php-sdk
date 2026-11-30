<?php

namespace Vault\Auth;

use Vault\Client;

final class RadiusAuth extends AbstractAuth
{
    public function __construct(Client $client, $mount = 'auth/radius')
    {
        parent::__construct($client, $mount);
    }

    public function login($username, $password)
    {
        return $this->loginWithCredentials(array(
            'username' => $username,
            'password' => $password,
        ));
    }
}
