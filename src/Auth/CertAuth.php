<?php

namespace Vault\Auth;

use Vault\Client;

final class CertAuth extends AbstractAuth
{
    public function __construct(Client $client, $mount = 'auth/cert')
    {
        parent::__construct($client, $mount);
    }

    public function login($name = null)
    {
        $payload = $name === null ? array() : array('name' => $name);
        return $this->loginWithCredentials($payload);
    }
}
