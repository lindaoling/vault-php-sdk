<?php

namespace Vault\Auth;

use Vault\Client;

final class KubernetesAuth extends AbstractAuth
{
    public function __construct(Client $client, $mount = 'auth/kubernetes')
    {
        parent::__construct($client, $mount);
    }

    public function login($role, $jwt)
    {
        return $this->loginWithCredentials(array(
            'role' => $role,
            'jwt' => $jwt,
        ));
    }
}
