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
        'admin',
        'teacher'
    ]);

    $data = json_decode(file_get_contents("php://input"), true);

    $query = "
        DELETE FROM attendance
        WHERE id = ?
    ";

    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->prepare($query);

    $stmt->bind_param(
        "i",
        $data['id']
    );

    $stmt->execute();

    ResponseHelper::success(
        "Attendance deleted successfully"
    );

} catch (Exception $e) {

    ResponseHelper::error(
        $e->getMessage(),
        500
    );
}