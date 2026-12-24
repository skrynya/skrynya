<?php

return [
    // The mobile API deliberately does not accept browser session cookies.
    'stateful' => [],
    'guard' => [],
    'routes' => false,
    'expiration' => 43200,
    'token_prefix' => 'skrynya_',
];
