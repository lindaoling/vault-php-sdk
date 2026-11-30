<?php

use Vault\Auth\KubernetesAuth;

require dirname(__DIR__) . '/bootstrap.php';

$jwtFile = exampleEnv('VAULT_K8S_JWT_FILE', '/var/run/secrets/kubernetes.io/serviceaccount/token');
$jwt = @file_get_contents($jwtFile);
if ($jwt === false || trim($jwt) === '') {
    throw new InvalidArgumentException('VAULT_K8S_JWT_FILE must point to a readable, non-empty JWT file.');
}

$vault = exampleClient();
$auth = new KubernetesAuth($vault, exampleEnv('VAULT_AUTH_MOUNT', 'auth/kubernetes'));
$auth->login(exampleRequiredEnv('VAULT_K8S_ROLE'), trim($jwt));

exampleCheckToken($vault);
