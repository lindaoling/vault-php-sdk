<?php

namespace Vault\Tests;

use PHPUnit\Framework\TestCase;
use Vault\Auth\OidcAuth;
use Vault\Client;
use Vault\Exception\AuthenticationException;
use Vault\Http\Response;

final class OidcAuthTest extends TestCase
{
    public function testBrowserCallbackUsesPendingLoginAndStoresToken()
    {
        $authorizationUrl = 'https://issuer.example.test/authorize?nonce=provider-nonce&state=round%2Btrip';
        $redirectUri = 'https://app.example.test/oidc/callback';
        $transport = new QueueTransport(array(
            new Response(200, array(), json_encode(array('data' => array('auth_url' => $authorizationUrl)))),
            new Response(200, array(), '{"auth":{"client_token":"oidc-token","lease_duration":3600}}'),
            new Response(200, array(), '{}'),
        ));
        $client = new Client(array('address' => 'https://vault.example.test'), $transport);
        $auth = new OidcAuth($client, '/auth/team/oidc/');

        $pending = $auth->beginLogin($redirectUri, 'web');

        self::assertSame($authorizationUrl, $pending['auth_url']);
        self::assertSame('round+trip', $pending['state']);
        self::assertSame(1, preg_match('/^[a-f0-9]{64}$/D', $pending['client_nonce']));
        self::assertSame('POST', $transport->requests[0]['method']);
        self::assertSame('https://vault.example.test/v1/auth/team/oidc/oidc/auth_url', $transport->requests[0]['url']);
        self::assertSame(array(
            'redirect_uri' => $redirectUri,
            'client_nonce' => $pending['client_nonce'],
            'role' => 'web',
        ), json_decode($transport->requests[0]['body'], true));
        self::assertNull($client->getToken());

        $result = (new OidcAuth($client, 'auth/team/oidc'))->completeLogin('code&value', 'round+trip', $pending);

        self::assertSame(array('client_token' => 'oidc-token', 'lease_duration' => 3600), $result);
        self::assertSame('GET', $transport->requests[1]['method']);
        self::assertSame(
            'https://vault.example.test/v1/auth/team/oidc/oidc/callback?state=round%2Btrip&code=code%26value'
                . '&client_nonce=' . $pending['client_nonce'],
            $transport->requests[1]['url']
        );
        self::assertNull($transport->requests[1]['body']);
        $client->auth()->lookupSelf();
        self::assertContains('X-Vault-Token: oidc-token', $transport->requests[2]['headers']);
    }

    public function testMismatchedCallbackDoesNotReachOpenBaoOrReplaceToken()
    {
        $transport = new QueueTransport(array());
        $client = new Client(array('address' => 'https://vault.example.test', 'token' => 'initial'), $transport);
        $auth = new OidcAuth($client);

        $this->expectException(AuthenticationException::class);
        try {
            $auth->completeLogin('code', 'other-session-state', array(
                'state' => 'current-session-state',
                'client_nonce' => 'server-session-nonce',
            ));
        } finally {
            self::assertSame(array(), $transport->requests);
            self::assertSame('initial', $client->getToken());
        }
    }

    public function testAuthorizationUrlWithoutStateCannotStartLogin()
    {
        $transport = new QueueTransport(array(
            new Response(200, array(), '{"data":{"auth_url":"https://issuer.example.test/authorize"}}'),
        ));
        $client = new Client(array('address' => 'https://vault.example.test'), $transport);

        $this->expectException(AuthenticationException::class);
        try {
            (new OidcAuth($client))->beginLogin('https://app.example.test/oidc/callback');
        } finally {
            self::assertSame('https://vault.example.test/v1/auth/oidc/oidc/auth_url', $transport->requests[0]['url']);
            self::assertArrayNotHasKey('role', json_decode($transport->requests[0]['body'], true));
        }
    }
}
