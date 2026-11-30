<?php

use Vault\Auth\LdapAuth;

require dirname(__DIR__) . '/bootstrap.php';

$vault = exampleClient();
$auth = new LdapAuth($vault, exampleEnv('VAULT_AUTH_MOUNT', 'auth/ldap'));
$auth->login(exampleRequiredEnv('VAULT_USERNAME'), exampleRequiredEnv('VAULT_PASSWORD'));

exampleCheckToken($vault);
