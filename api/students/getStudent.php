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

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($id <= 0) {
        ResponseHelper::error(
            'Student ID is required',
            400
        );
    }

    // Database connection
    $database = new Database();

    $conn = $database->connect();

    // Query student by ID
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
        WHERE id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        ResponseHelper::error(
            "Failed to prepare query",
            500
        );
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result || $result->num_rows === 0) {
        ResponseHelper::error(
            "Student not found",
            404
        );
    }

    $student = $result->fetch_assoc();

    // Success response
    ResponseHelper::success(
        "Student fetched successfully",
        $student
    );
} catch (Exception $e) {

    ResponseHelper::error(
        "Server error: " . $e->getMessage(),
        500
    );
}
