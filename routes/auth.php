<?php

declare(strict_types=1);

/**
 * Auth Routes - Demonstrates routing pattern for auth endpoints
 */

// This file shows the expected routing structure
// You can use a router library or implement routing manually

return [
    'POST /login' => 'AuthController@login',
    'GET /me' => 'AuthController@getCurrentUser', // Requires auth middleware
    'POST /refresh' => 'AuthController@refreshToken', // Requires auth middleware
    'POST /logout' => 'AuthController@logout', // Requires auth middleware
];
