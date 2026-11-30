<?php

use Vault\Auth\AppRoleAuth;

require dirname(__DIR__) . '/bootstrap.php';

$vault = exampleClient();
$auth = new AppRoleAuth($vault, exampleEnv('VAULT_AUTH_MOUNT', 'auth/approle'));
$auth->login(
    exampleRequiredEnv('VAULT_ROLE_ID'),
    exampleRequiredEnv('VAULT_SECRET_ID')
);

// Login updates this client, so the next request uses the new token.
exampleCheckToken($vault);
