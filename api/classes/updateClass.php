<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, OPTIONS');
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

    $id = intval($data['id'] ?? 0);
    $class_name = trim($data['class_name'] ?? '');
    $section = trim($data['section'] ?? '');

    if ($id <= 0) {
        ResponseHelper::error("Class ID is required", 400);
    }

    if (empty($class_name)) {
        ResponseHelper::error("Class name is required", 400);
    }

    $database = new Database();
    $conn = $database->connect();

    $query = "
        UPDATE classes
        SET class_name = ?, section = ?
        WHERE id = ?
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        ResponseHelper::error("Query preparation failed", 500);
    }

    $stmt->bind_param("ssi", $class_name, $section, $id);

    $stmt->execute();

    ResponseHelper::success("Class updated successfully");

} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
