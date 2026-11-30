<?php

namespace Vault\Auth;

use Vault\Client;

final class AppRoleAuth extends AbstractAuth
{
    public function __construct(Client $client, $mount = 'auth/approle')
    {
        parent::__construct($client, $mount);
    }

    public function login($roleId, $secretId, array $options = array())
    {
        $payload = array(
            'role_id' => $roleId,
            'secret_id' => $secretId,
        );

        return $this->loginWithCredentials(array_merge($payload, $options));
    }
}
