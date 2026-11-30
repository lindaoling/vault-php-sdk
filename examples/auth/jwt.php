<?php

use Vault\Auth\JwtAuth;

require dirname(__DIR__) . '/bootstrap.php';

$vault = exampleClient();
$auth = new JwtAuth($vault, exampleEnv('VAULT_AUTH_MOUNT', 'auth/jwt'));
$auth->login(exampleRequiredEnv('VAULT_JWT'), exampleEnv('VAULT_JWT_ROLE'));

exampleCheckToken($vault);
