<?php

declare(strict_types=1);

/**
 * Password Hash Generator Utility
 * Use this CLI script to generate password hashes for new users
 * 
 * Usage:
 * php generate_password_hash.php
 * php generate_password_hash.php "mypassword"
 */

require_once __DIR__ . '/helpers/PasswordHelper.php';

// Check if running from CLI
if (PHP_SAPI !== 'cli') {
    die('This script must be run from the command line.');
}

echo "\n╔════════════════════════════════════════════════════╗\n";
echo "║      Password Hash Generator for Student System   ║\n";
echo "║              Using Bcrypt (cost: 10)              ║\n";
echo "╚════════════════════════════════════════════════════╝\n\n";

// Check if password passed as argument
if ($argc > 1) {
    // Password provided as command line argument
    $password = $argv[1];
    
    if (strlen($password) < 6) {
        echo "❌ Error: Password must be at least 6 characters\n\n";
        exit(1);
    }
    
    $hash = PasswordHelper::hash($password);
    
    echo "Password: {$password}\n";
    echo "Hash:     {$hash}\n";
    echo "Cost:     10\n";
    echo "Algorithm: bcrypt\n\n";
    
    echo "✅ Copy this hash into your database!\n\n";
    exit(0);
}

// Interactive mode
echo "Enter password to hash (or 'quit' to exit): ";
$handle = fopen("php://stdin", "r");
$password = trim(fgets($handle));
fclose($handle);

if (strtolower($password) === 'quit') {
    echo "\nGoodbye!\n\n";
    exit(0);
}

if (empty($password)) {
    echo "❌ Error: Password cannot be empty\n\n";
    exit(1);
}

if (strlen($password) < 6) {
    echo "❌ Error: Password must be at least 6 characters\n\n";
    exit(1);
}

$hash = PasswordHelper::hash($password);

echo "\n╔════════════════════════════════════════════════════╗\n";
echo "║                Hash Generated                      ║\n";
echo "╠════════════════════════════════════════════════════╣\n";
echo "║ Password: {$password}\n";
echo "║ Hash:     {$hash}\n";
echo "║ Length:   " . strlen($hash) . " characters\n";
echo "║ Cost:     10\n";
echo "║ Type:     bcrypt ($2y$)\n";
echo "╠════════════════════════════════════════════════════╣\n";
echo "║ SQL INSERT Example:                                 ║\n";
echo "║ INSERT INTO users (email, username, password,      ║\n";
echo "║   role) VALUES ('user@example.com', 'username',    ║\n";
echo "║   '{$hash}', 'student');       ║\n";
echo "╚════════════════════════════════════════════════════╝\n\n";

echo "✅ Hash ready to use in your database!\n\n";

// Ask to generate more
echo "Generate another? (y/n): ";
$handle = fopen("php://stdin", "r");
$continue = strtolower(trim(fgets($handle)));
fclose($handle);

if ($continue === 'y' || $continue === 'yes') {
    // Re-run
    echo "\n";
    shell_exec(PHP_BINARY . ' ' . __FILE__);
} else {
    echo "\nThank you! Goodbye!\n\n";
}
