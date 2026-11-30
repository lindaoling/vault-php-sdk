<?php

use Vault\Exception\ApiException;
use Vault\Exception\VaultException;

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/helpers.php';

if (PHP_SAPI === 'cli') {
    set_exception_handler(function (Throwable $e) {
        if ($e instanceof ApiException) {
            $message = 'Vault request failed (HTTP ' . $e->getStatusCode() . ').';
        } elseif ($e instanceof VaultException) {
            $message = 'Vault request failed (' . get_class($e) . ').';
        } elseif ($e instanceof InvalidArgumentException) {
            $message = $e->getMessage();
        } else {
            $message = 'Example failed (' . get_class($e) . ').';
        }

        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    });
}
