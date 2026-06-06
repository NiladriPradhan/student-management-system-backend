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

    $keyword = $_GET['keyword'] ?? '';

    $database = new Database();
    $conn = $database->connect();

    $query = "
        SELECT *
        FROM teachers
        WHERE
            name LIKE ?
            OR email LIKE ?
            OR subject LIKE ?
    ";

    $stmt = $conn->prepare($query);

    $search = "%$keyword%";

    $stmt->bind_param(
        "sss",
        $search,
        $search,
        $search
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $teachers = [];

    while ($row = $result->fetch_assoc()) {

        $teachers[] = $row;
    }

    ResponseHelper::success(
        "Search completed",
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