<?php

require __DIR__.'/../vendor/autoload.php';

// A fresh, test-only key works even with an empty .env.testing or inherited APP_KEY.
$key = 'base64:'.base64_encode(random_bytes(32));
foreach (['APP_KEY' => $key, 'APP_PREVIOUS_KEYS' => ''] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}
