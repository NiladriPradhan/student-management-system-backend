<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE, OPTIONS');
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
    RoleMiddleware::authorize(['admin']);

    $data = json_decode(file_get_contents('php://input'), true);
    $id = isset($data['id']) ? intval($data['id']) : 0;

    if ($id <= 0) {
        ResponseHelper::error('Schedule ID is required', 400);
    }

    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->prepare('DELETE FROM class_schedules WHERE id = ?');
    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        ResponseHelper::error('Schedule not found', 404);
    }

    ResponseHelper::success('Schedule deleted successfully');
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
