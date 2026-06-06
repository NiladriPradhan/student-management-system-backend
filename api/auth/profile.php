<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../helpers/ResponseHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {

  // Authenticate user
  $decoded = AuthMiddleware::authenticate();

  // Get user id from token
  $userId = $decoded->user_id;

  // Database connection
  $database = new Database();

  $conn = $database->connect();

  // Query user and role-specific display name
  $query = "
        SELECT
            u.id,
            u.username,
            COALESCE(t.name, s.name, u.username) AS name,
            u.email,
            u.role,
            u.created_at
        FROM users u
        LEFT JOIN teachers t
            ON t.user_id = u.id
        LEFT JOIN students s
            ON s.user_id = u.id
        WHERE u.id = ?
        LIMIT 1
    ";

  $stmt = $conn->prepare($query);

  if (!$stmt) {

    ResponseHelper::error(
      "Query preparation failed",
      500
    );
  }

  $stmt->bind_param("i", $userId);

  $stmt->execute();

  $result = $stmt->get_result();

  // User not found
  if ($result->num_rows === 0) {

    ResponseHelper::error(
      "User not found",
      404
    );
  }

  // Fetch user
  $user = $result->fetch_assoc();

  // Success response
  ResponseHelper::success(
    "Profile fetched successfully",
    $user
  );
} catch (Exception $e) {

  ResponseHelper::error(
    "Server error: " . $e->getMessage(),
    500
  );
}
