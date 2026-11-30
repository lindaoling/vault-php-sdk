<?php

namespace Vault\Auth;

use InvalidArgumentException;
use Vault\Client;

abstract class AbstractAuth
{
    protected $client;
    private $mount;

    public function __construct(Client $client, $mount)
    {
        $this->client = $client;
        $this->mount = trim((string) $mount, '/');
    }

    protected function path($endpoint)
    {
        return $this->mount . '/' . $endpoint;
    }

    protected function loginWithCredentials(array $credentials)
    {
        return $this->client->auth()->login($this->path('login'), $credentials);
    }

    protected function loginWithPassword($username, $password)
    {
        $username = (string) $username;
        if ($username === '' || $username === '.') {
            throw new InvalidArgumentException('Invalid Vault authentication username.');
        }

        return $this->client->auth()->login(
            $this->path('login/' . rawurlencode($username)),
            array('password' => $password)
        );
    }
}
