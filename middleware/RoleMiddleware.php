<?php

require_once __DIR__ . '/AuthMiddleware.php';
require_once __DIR__ . '/../helpers/ResponseHelper.php';

class RoleMiddleware
{
  public static function authorize(array $allowedRoles)
  {
    // Authenticate user
    $user = AuthMiddleware::authenticate();

    // Extract role
    $userRole = $user->role;

    // Check role
    if (!in_array($userRole, $allowedRoles)) {

      ResponseHelper::error(
        "Access denied",
        403
      );
    }

    return $user;
  }
}
