<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../helpers/ResponseHelper.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware
{
    public static function authenticate()
    {
        $headers = getallheaders();

        // Check Authorization header
        if (!isset($headers['Authorization'])) {

            ResponseHelper::error(
                "Authorization token missing",
                401
            );
        }

        // Extract token
        $authHeader = $headers['Authorization'];

        $token = str_replace(
            'Bearer ',
            '',
            $authHeader
        );

        try {

            // JWT config
            $jwtConfig = require __DIR__ . '/../config/jwt.php';

            // Decode token
            $decoded = JWT::decode(
                $token,
                new Key(
                    $jwtConfig['secret_key'],
                    'HS256'
                )
            );

            return $decoded;
        } catch (Exception $e) {

            ResponseHelper::error(
                "Invalid or expired token",
                401
            );
        }
    }
}
