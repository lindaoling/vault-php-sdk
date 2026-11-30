<?php

require __DIR__ . '/bootstrap.php';

$kv = exampleTokenClient()->kv2(exampleEnv('VAULT_KV_MOUNT', 'secret'));
$path = 'examples/sdk-' . bin2hex(random_bytes(8));

$kv->write($path, array('feature_enabled' => true), array('cas' => 0));
$result = $kv->read($path);
$data = $result['data'];
$version = $result['metadata']['version'];

echo 'Read ' . $path . ' (version ' . $version . '): feature_enabled = '
    . json_encode($data['feature_enabled']) . PHP_EOL;
