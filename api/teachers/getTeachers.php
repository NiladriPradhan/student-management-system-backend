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

require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../../helpers/ResponseHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {

    RoleMiddleware::authorize(['admin']);

    $database = new Database();
    $conn = $database->connect();

    $query = "
        SELECT *
        FROM teachers
        ORDER BY id DESC
    ";

    $result = $conn->query($query);

    $teachers = [];

    while ($row = $result->fetch_assoc()) {

        $teachers[] = $row;
    }

    ResponseHelper::success(
        "Teachers fetched successfully",
        [
            "total" => count($teachers),
            "teachers" => $teachers
        ]
    );

} catch (Exception $e) {

    ResponseHelper::error(
        $e->getMessage(),
        500
    );
}