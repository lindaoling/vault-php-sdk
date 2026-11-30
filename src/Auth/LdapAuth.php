<?php

namespace Vault\Auth;

use Vault\Client;

final class LdapAuth extends AbstractAuth
{
    public function __construct(Client $client, $mount = 'auth/ldap')
    {
        parent::__construct($client, $mount);
    }

    public function login($username, $password)
    {
        return $this->loginWithPassword($username, $password);
    }
}
