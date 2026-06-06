<?php

declare(strict_types=1);

/**
 * Password Helper - Utility for password hashing and verification
 * Use this to hash passwords when creating new users
 */

class PasswordHelper
{
    /**
     * Hash a plain text password
     *
     * @param string $password
     * @return string
     */
    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, [
            'cost' => 10,
        ]);
    }

    /**
     * Verify a plain text password against a hash
     *
     * @param string $password
     * @param string $hash
     * @return bool
     */
    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Check if a password needs rehashing (for password stretching over time)
     *
     * @param string $hash
     * @return bool
     */
    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, [
            'cost' => 10,
        ]);
    }

    /**
     * Generate hashes for test users
     * Run this once to generate hashes for your test users
     *
     * @return array
     */
    public static function generateTestHashes(): array
    {
        return [
            'admin@example.com (admin123)' => self::hash('admin123'),
            'john@example.com (teacher123)' => self::hash('teacher123'),
            'jane@example.com (student123)' => self::hash('student123'),
            'bob@example.com (student123)' => self::hash('student123'),
        ];
    }
}
