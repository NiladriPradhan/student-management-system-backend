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

    // Allow admin and teacher
    RoleMiddleware::authorize([
        'admin',
        'teacher'
    ]);

    // Database connection
    $database = new Database();
    $conn = $database->connect();

    // Query students
    $query = "
        SELECT
            id,
            name,
            email,
            phone,
            course,
            gender,
            date_of_birth,
            address,
            profile_image,
            created_at
        FROM students
        ORDER BY id DESC
    ";

    $result = $conn->query($query);

    if (!$result) {
        ResponseHelper::error(
            "Failed to fetch students",
            500
        );
    }

    $students = [];

    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }

    ResponseHelper::success(
        "Students fetched successfully",
        [
            "total" => count($students),
            "students" => $students
        ]
    );
} catch (Exception $e) {
    ResponseHelper::error(
        "Server error: " . $e->getMessage(),
        500
    );
}
