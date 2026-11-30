<?php

use Vault\Client;

function exampleEnv($name, $default = null)
{
    $value = getenv($name);

    return $value === false || $value === '' ? $default : $value;
}

function exampleRequiredEnv($name)
{
    $value = exampleEnv($name);
    if ($value === null) {
        throw new InvalidArgumentException('Set the ' . $name . ' environment variable.');
    }

    return $value;
}

function exampleClient(array $options = array())
{
    return new Client(array_replace_recursive(array(
        'address' => exampleRequiredEnv('VAULT_ADDR'),
        'namespace' => exampleEnv('VAULT_NAMESPACE'),
        'tls' => array('ca_file' => exampleEnv('VAULT_CACERT')),
    ), $options));
}

function exampleTokenClient()
{
    return exampleClient(array('token' => exampleRequiredEnv('VAULT_TOKEN')));
}

function exampleCheckToken(Client $vault)
{
    $vault->auth()->lookupSelf();
    echo "Vault token verified.\n";
}
