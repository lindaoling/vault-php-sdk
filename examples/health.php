<?php

require __DIR__ . '/bootstrap.php';

$health = exampleClient()->sys()->health(array('standbyok' => 'true'));

echo 'Vault version: ' . ($health['version'] ?? 'unknown') . PHP_EOL;
