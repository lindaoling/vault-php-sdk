# Vault PHP SDK

[English](README.md) | [简体中文](README.zh-CN.md)

`latch/vault-php-sdk` is a small, framework-independent PHP client for
Vault-compatible HTTP APIs (`/v1/`). The SDK uses PHP cURL by default, but
accepts an injected transport for framework integrations and deterministic
tests.

The public PHP namespace is `Vault\`, and the Composer package name is
`latch/vault-php-sdk`.

## Highlights

- PHP 7.2+ on the default branch; no framework, Guzzle, or PSR container
  dependency
- Token, AppRole, JWT, OIDC, TLS certificate, username/password, Kubernetes, LDAP, and RADIUS authentication
- KV v1 and KV v2 secret operations
- Token lifecycle, health, and mount APIs
- Custom HTTP transport support
- TLS certificate and hostname verification enabled by default
- Dedicated SDK exceptions with HTTP status and decoded response access

## Requirements

- PHP 7.2+
- `ext-curl`
- `ext-json`
- A reachable Vault-compatible server

## Installation

```bash
composer require latch/vault-php-sdk
```

For local development:

```bash
composer install
composer test
composer lint
```

See [examples](examples/README.md) for runnable KV v1, KV v2, health check,
and authentication scripts with setup instructions.

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Vault\Client;

$vault = new Client(array(
    'address' => 'https://vault.example.com:8200',
    'token' => getenv('VAULT_TOKEN'),
    'timeout' => 10,
    'connect_timeout' => 3,
    'tls' => array(
        'verify_peer' => true,
        'verify_host' => true,
        // 'ca_file' => '/etc/ssl/certs/vault-ca.pem',
    ),
));

$result = $vault->kv2('secret')->read('application/database');
$database = $result['data'];
```

`address` is the server base URL. The SDK appends `/v1/` and URL-encodes query
parameters. Paths are relative API paths; empty paths and paths containing
`..` are rejected.

## KV v2

The mount is the secrets-engine mount point, not part of the secret path.

```php
$kv = $vault->kv2('secret');

$kv->write('application/database', array(
    'host' => '127.0.0.1',
    'username' => 'app',
    'password' => 'change-me',
));

$current = $kv->read('application/database');
$config = $current['data'];
$version = $current['metadata']['version'];

$old = $kv->read('application/database', 2);
$kv->patch('application/database', array('password' => 'rotated'));
$kv->delete('application/database');

$kv->deleteVersions('application/database', array(2, 3));
$kv->undelete('application/database', array(2));
$kv->destroy('application/database', array(1));

$metadata = $kv->readMetadata('application/database');
$kv->writeMetadata('application/database', array('max_versions' => 10));
$kv->deleteMetadata('application/database');

$keys = $kv->list('application');
```

## KV v1

```php
$kv = $vault->kv1('legacy');

$kv->write('application/config', array('feature_enabled' => true));
$data = $kv->read('application/config');
$kv->delete('application/config');
$keys = $kv->list('application');
```

## Authentication

### Token authentication

Pass a token in the client configuration or update it later:

```php
$vault->setToken($token);
$currentToken = $vault->getToken();
```

### AppRole login

```php
use Vault\Auth\AppRoleAuth;

$auth = new AppRoleAuth($vault);
$authData = $auth->login($roleId, $secretId);

// Subsequent requests use auth.client_token.
$secret = $vault->kv2('secret')->read('application/database');
```

### Login methods

Enable and configure the authentication method in OpenBao or Vault first. The
classes below extend `AbstractAuth` in the `Vault\Auth` namespace. Each class
accepts an API mount path relative to `/v1/` as its second constructor
argument, such as `auth/cluster-prod`.

| Method | Class | Login call |
| --- | --- | --- |
| AppRole | `AppRoleAuth` | `login($roleId, $secretId)` |
| JWT | `JwtAuth` | `login($jwt, $role)`, with an optional role |
| OIDC | `OidcAuth` | `beginLogin($redirectUri, $role)` and `completeLogin($code, $state, $pending)` |
| TLS certificate | `CertAuth` | `login($name)`, with an optional certificate role name |
| Username/password | `UserPassAuth` | `login($username, $password)` |
| Kubernetes | `KubernetesAuth` | `login($role, $serviceAccountJwt)` |
| LDAP | `LdapAuth` | `login($username, $password)` |
| RADIUS | `RadiusAuth` | `login($username, $password)` |

LDAP and RADIUS require their respective server-side auth plugins and backends.
See the [OpenBao plugin installation guide](https://openbao.org/docs/plugins/plugin-installation/).

### OIDC browser login

Configure the OpenBao role for client callback mode and register the same
redirect URI in OpenBao and the identity provider. The SDK defaults to
`auth/oidc`. If the backend is mounted as JWT, pass `auth/jwt` to the constructor.

```php
// In the login handler, after starting the user's session.
$oidc = new Vault\Auth\OidcAuth($vault);
$pending = $oidc->beginLogin('https://app.example.com/oidc/callback', $role);
$_SESSION['vault_oidc'] = $pending;
header('Location: ' . $pending['auth_url']);
exit;
```

```php
// In the registered callback handler, using the same server-side session.
$oidc = new Vault\Auth\OidcAuth($vault);
$pending = $_SESSION['vault_oidc'] ?? array();
$authData = $oidc->completeLogin($_GET['code'] ?? '', $_GET['state'] ?? '', $pending);
unset($_SESSION['vault_oidc']);
```

### TLS certificate login

```php
$vault = new Vault\Client(array(
    'address' => 'https://vault.example.com:8200',
    'tls' => array(
        'ca_file' => '/path/to/server-ca.pem',
        'client_cert' => '/path/to/client.pem',
        'client_key' => '/path/to/client-key.pem',
    ),
));
$authData = (new Vault\Auth\CertAuth($vault))->login('web');
```

The default cURL transport sends the client certificate on HTTPS requests.
With a custom transport, configure it to send the client certificate and key.

### Other login endpoints

Use `$vault->auth()->login($path, $credentials)` for other Vault login
endpoints that accept a POST request and return `auth.client_token`.

Successful logins return the Vault `auth` data and use its `client_token`
for subsequent requests. The token lives in the client instance's memory.
The SDK does not cache secret responses.

## Configuration

| Option | Default | Description |
| --- | --- | --- |
| `address` | required | HTTP(S) base URL, for example `https://host:8200` |
| `token` | `null` | Initial client token |
| `namespace` | `null` | Value for `X-Vault-Namespace` |
| `timeout` | `10` | Total request timeout in milliseconds |
| `connect_timeout` | `3` | Connection timeout in milliseconds |
| `tls.verify_peer` | `true` | Verify the TLS certificate |
| `tls.verify_host` | `true` | Verify the TLS hostname |
| `tls.ca_file` | `null` | Optional CA bundle path |
| `tls.client_cert` | `null` | PEM client certificate path (HTTPS only) |
| `tls.client_key` | `null` | PEM private key path, required with `tls.client_cert` |
| `tls.client_key_password` | `null` | Passphrase for an encrypted private key |
| `headers` | `[]` | Additional static HTTP headers |

TLS verification is enabled by default. Disabling it should be limited to
controlled development environments.

## Exceptions

All SDK exceptions extend `Vault\Exception\VaultException`.

- `ApiException`: non-2xx response; exposes `getStatusCode()`,
  `getResponse()`, and `getRawBody()`.
- `TransportException`: cURL, DNS, timeout, TLS, or invalid JSON failure.
- `AuthenticationException`: Missing login token or invalid OIDC response or callback.

## Custom transport

Implement `Vault\Http\TransportInterface` and pass it as the second
constructor argument. This supports framework clients, proxies,
instrumentation, and unit tests. The transport receives the HTTP method, full
URL, headers, optional JSON body, timeout values in milliseconds, and TLS
options, and must return a `Vault\Http\Response`.

## Security guidance

- Use least-privilege policies and never commit root tokens or Secret IDs.
- Prefer AppRole or another workload identity with short-lived tokens.
- Keep TLS verification enabled and configure a trusted CA when required.
- Never log tokens, Secret IDs, secret values, or raw API response bodies.
- The SDK does not retry requests automatically. Retrying writes can create
  duplicate secret versions or other unintended effects.
- `destroy()` permanently removes KV v2 versions; use it deliberately.

## Compatibility and support

The default branch, `main`, supports PHP 7.2+ and has no Composer package
dependencies at runtime. The API follows Vault's `/v1/` HTTP conventions
and is compatible with Vault servers exposing those endpoints.
Server-side policy and engine configuration remain the responsibility of the
application.

## License

MIT. See [LICENSE](LICENSE).
