<?php

use Vault\Auth\OidcAuth;

require dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$sessionOptions = array(
    'use_strict_mode' => true,
    'cookie_httponly' => true,
);
if (PHP_VERSION_ID >= 70300) {
    $sessionOptions['cookie_samesite'] = 'Lax';
}

try {
    if (!session_start($sessionOptions)) {
        throw new RuntimeException('Could not start a session.');
    }

    $vault = exampleClient();
    $oidc = new OidcAuth($vault, exampleEnv('VAULT_AUTH_MOUNT', 'auth/oidc'));

    if (!isset($_GET['code']) && !isset($_GET['state']) && !isset($_GET['error'])) {
        $pending = $oidc->beginLogin(
            exampleRequiredEnv('VAULT_OIDC_REDIRECT_URI'),
            exampleEnv('VAULT_OIDC_ROLE')
        );
        $_SESSION['vault_oidc_pending'] = $pending;
        session_write_close();
        header('Location: ' . $pending['auth_url']);
        exit;
    }

    // Consume the pending login before exchanging the authorization code.
    $pending = $_SESSION['vault_oidc_pending'] ?? array();
    unset($_SESSION['vault_oidc_pending']);
    session_write_close();

    if (isset($_GET['error'])) {
        http_response_code(400);
        echo "The identity provider did not complete login. Return to / to retry.\n";
        exit;
    }

    $oidc->completeLogin($_GET['code'] ?? '', $_GET['state'] ?? '', $pending);
    exampleCheckToken($vault);
} catch (Throwable $e) {
    http_response_code(400);
    echo "Vault OIDC login failed. Return to / to retry.\n";
}
