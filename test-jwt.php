<?php

require_once __DIR__ . '/vendor/autoload.php';

use Firebase\JWT\JWT;

echo JWT::encode(
    ['user' => 'admin'],
    'secret',
    'HS256'
);
