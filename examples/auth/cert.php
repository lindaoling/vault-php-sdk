<?php

use Vault\Auth\CertAuth;

require dirname(__DIR__) . '/bootstrap.php';

$vault = exampleClient(array(
    'tls' => array(
        'client_cert' => exampleRequiredEnv('VAULT_CLIENT_CERT'),
        'client_key' => exampleRequiredEnv('VAULT_CLIENT_KEY'),
        'client_key_password' => exampleEnv('VAULT_CLIENT_KEY_PASSWORD'),
    ),
));
$auth = new CertAuth($vault, exampleEnv('VAULT_AUTH_MOUNT', 'auth/cert'));
$auth->login(exampleEnv('VAULT_CERT_ROLE'));

exampleCheckToken($vault);
