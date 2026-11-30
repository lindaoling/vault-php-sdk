<?php

namespace Vault\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Vault\Auth\CertAuth;
use Vault\Client;
use Vault\Http\Response;

final class CertAuthTest extends TestCase
{
    public function testCertLoginAndSubsequentRequestsUseTheConfiguredTlsIdentity()
    {
        $transport = new QueueTransport(array(
            new Response(200, array(), '{"auth":{"client_token":"cert-token"}}'),
            new Response(200, array(), '{"data":{"renewable":true}}'),
        ));
        $tls = array(
            'ca_file' => 'server-ca.pem',
            'client_cert' => 'client.pem',
            'client_key' => 'client-key.pem',
            'client_key_password' => 'example-password',
        );
        $client = new Client(array('address' => 'https://vault.example.test', 'tls' => $tls), $transport);

        $auth = (new CertAuth($client, '/auth/custom-cert/'))->login('web');
        self::assertSame(array('client_token' => 'cert-token'), $auth);
        self::assertSame(array('renewable' => true), $client->auth()->lookupSelf());

        list($login, $lookup) = $transport->requests;
        self::assertSame('POST', $login['method']);
        self::assertSame('https://vault.example.test/v1/auth/custom-cert/login', $login['url']);
        self::assertSame('{"name":"web"}', $login['body']);
        self::assertContains('X-Vault-Token: cert-token', $lookup['headers']);
        self::assertSame($tls, array_intersect_key($login['options'], $tls));
        self::assertSame($login['options'], $lookup['options']);
        self::assertTrue($login['options']['verify_peer']);
        self::assertTrue($login['options']['verify_host']);
    }

    public function testCertLoginMayOmitTheRoleName()
    {
        $transport = new FakeTransport(new Response(200, array(), '{"auth":{"client_token":"cert-token"}}'));
        $client = new Client(array('address' => 'https://vault.example.test'), $transport);

        (new CertAuth($client))->login();

        self::assertSame('https://vault.example.test/v1/auth/cert/login', $transport->lastRequest['url']);
        self::assertSame('{}', $transport->lastRequest['body']);
    }

    public function testCertConfigurationRejectsMissingPrivateKey()
    {
        $this->expectException(InvalidArgumentException::class);
        new Client(array(
            'address' => 'https://vault.example.test',
            'tls' => array('client_cert' => 'client.pem'),
        ));
    }

    public function testCertConfigurationRequiresHttps()
    {
        $this->expectException(InvalidArgumentException::class);
        new Client(array(
            'address' => 'http://vault.example.test',
            'tls' => array('client_cert' => 'client.pem', 'client_key' => 'client-key.pem'),
        ));
    }
}
