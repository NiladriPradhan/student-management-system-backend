<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../../helpers/ResponseHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {

    RoleMiddleware::authorize([
        'admin'
    ]);

    $data = json_decode(file_get_contents("php://input"), true);

    $class_name = trim($data['class_name'] ?? '');
    $section = trim($data['section'] ?? '');

    if (empty($class_name)) {
        ResponseHelper::error("Class name is required", 400);
    }

    $database = new Database();
    $conn = $database->connect();

    $query = "
        INSERT INTO classes (
            class_name,
            section,
            created_at
        ) VALUES (?, ?, ?)
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        ResponseHelper::error("Query preparation failed", 500);
    }

    $now = date('Y-m-d H:i:s');

    $stmt->bind_param(
        "sss",
        $class_name,
        $section,
        $now
    );

    $stmt->execute();

    ResponseHelper::success(
        "Class created successfully",
        [
            'id' => $conn->insert_id,
            'class_name' => $class_name,
            'section' => $section,
            'created_at' => $now
        ],
        201
    );

} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}

