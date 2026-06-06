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

    RoleMiddleware::authorize([
        'admin'
    ]);

    $data = json_decode(file_get_contents("php://input"), true);

    $id = intval($data['id'] ?? 0);

    if ($id <= 0) {
        ResponseHelper::error("Class ID is required", 400);
    }

    $database = new Database();
    $conn = $database->connect();

    $query = "DELETE FROM classes WHERE id = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    ResponseHelper::success("Class deleted successfully");

} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
