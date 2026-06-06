<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;

class JwtHelper
{
    /**
     * Generate a JWT token for an authenticated user.
     *
     * @param array<string, mixed> $user
     * @return string
     */
    public static function generateToken(array $user): string
    {
        $jwtConfig = require __DIR__ . '/../config/jwt.php';
        $issuedAt = time();

        $payload = [
            'iss' => $jwtConfig['issuer'] ?? 'localhost',
            'aud' => $jwtConfig['audience'] ?? 'localhost',
            'iat' => $issuedAt,
            'exp' => $issuedAt + (int) ($jwtConfig['expires_in'] ?? 3600),
            'user_id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ];

        return JWT::encode(
            $payload,
            (string) $jwtConfig['secret_key'],
            (string) ($jwtConfig['algorithm'] ?? 'HS256')
        );
    }
}
