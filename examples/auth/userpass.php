<?php

use Vault\Auth\UserPassAuth;

require dirname(__DIR__) . '/bootstrap.php';

$vault = exampleClient();
$auth = new UserPassAuth($vault, exampleEnv('VAULT_AUTH_MOUNT', 'auth/userpass'));
$auth->login(exampleRequiredEnv('VAULT_USERNAME'), exampleRequiredEnv('VAULT_PASSWORD'));

exampleCheckToken($vault);
