<?php

require __DIR__ . '/bootstrap.php';

$kv = exampleTokenClient()->kv1(exampleEnv('VAULT_KV_MOUNT', 'legacy'));
$path = 'examples/sdk-' . bin2hex(random_bytes(8));

$kv->write($path, array('feature_enabled' => true));
$data = $kv->read($path);

echo 'Read ' . $path . ': feature_enabled = ' . json_encode($data['feature_enabled']) . PHP_EOL;
