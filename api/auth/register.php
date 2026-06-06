<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Max-Age: 86400');

// OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {

  http_response_code(200);

  exit;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

  http_response_code(405);

  echo json_encode([
    'success' => false,
    'message' => 'Method not allowed'
  ]);

  exit;
}

require_once __DIR__ . '/../../helpers/ValidationHelper.php';
require_once __DIR__ . '/../../helpers/ResponseHelper.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

try {

  $data = ValidationHelper::getJsonBody();

  $username = $data['username'] ?? '';
  $email = $data['email'] ?? '';
  $password = $data['password'] ?? '';
  $role = $data['role'] ?? '';

  $authController = new AuthController();

  $authController->register(
    $username,
    $email,
    $password,
    $role
  );
} catch (Exception $e) {

  ResponseHelper::error(
    'Server error: ' . $e->getMessage(),
    500
  );
}
