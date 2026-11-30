<?php

namespace Vault\Tests;

use PHPUnit\Framework\TestCase;
use Vault\Auth\JwtAuth;
use Vault\Auth\LdapAuth;
use Vault\Auth\RadiusAuth;
use Vault\Client;
use Vault\Http\Response;

final class CredentialAuthTest extends TestCase
{
    /**
     * @dataProvider loginRequests
     */
    public function testLoginUsesTheMethodSpecificRequestAndInstallsTheToken($buildAuth, $args, $path, $body)
    {
        $transport = new QueueTransport(array(
            new Response(200, array(), '{"auth":{"client_token":"issued-token"}}'),
            new Response(200, array(), '{}'),
        ));
        $client = new Client(array('address' => 'https://vault.example.test'), $transport);

        self::assertSame(array('client_token' => 'issued-token'), $buildAuth($client)->login(...$args));
        self::assertSame('POST', $transport->requests[0]['method']);
        self::assertSame('https://vault.example.test/v1/' . $path, $transport->requests[0]['url']);
        self::assertSame($body, json_decode($transport->requests[0]['body'], true));

        $client->auth()->lookupSelf();
        self::assertContains('X-Vault-Token: issued-token', $transport->requests[1]['headers']);
    }

    public static function loginRequests()
    {
        return array(
            'JWT with default server role' => array(
                function (Client $client) {
                    return new JwtAuth($client);
                },
                array('example-jwt'),
                'auth/jwt/login',
                array('jwt' => 'example-jwt'),
            ),
            'JWT with explicit role and custom mount' => array(
                function (Client $client) {
                    return new JwtAuth($client, '/auth/ci/');
                },
                array('example-jwt', 'build'),
                'auth/ci/login',
                array('jwt' => 'example-jwt', 'role' => 'build'),
            ),
            'LDAP escapes the username path segment' => array(
                function (Client $client) {
                    return new LdapAuth($client);
                },
                array('user@example.test', 'example-password'),
                'auth/ldap/login/user%40example.test',
                array('password' => 'example-password'),
            ),
            'RADIUS sends the username in the request body' => array(
                function (Client $client) {
                    return new RadiusAuth($client);
                },
                array('user@example.test', 'example-password'),
                'auth/radius/login',
                array('username' => 'user@example.test', 'password' => 'example-password'),
            ),
        );
    }
}
