<?php

use Vault\Auth\RadiusAuth;

require dirname(__DIR__) . '/bootstrap.php';

$vault = exampleClient();
$auth = new RadiusAuth($vault, exampleEnv('VAULT_AUTH_MOUNT', 'auth/radius'));
$auth->login(exampleRequiredEnv('VAULT_USERNAME'), exampleRequiredEnv('VAULT_PASSWORD'));

exampleCheckToken($vault);
