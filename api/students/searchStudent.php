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

    // Get search keyword
    $keyword = $_GET['keyword'] ?? '';

    // Validate keyword
    if (empty($keyword)) {

        ResponseHelper::error(
            "Search keyword is required",
            400
        );
    }

    // Database connection
    $database = new Database();

    $conn = $database->connect();

    // Prepare search keyword
    $search = "%" . $keyword . "%";

    // Search query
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
        WHERE
            name LIKE ?
            OR email LIKE ?
            OR course LIKE ?
        ORDER BY id DESC
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {

        ResponseHelper::error(
            "Query preparation failed",
            500
        );
    }

    // Bind values
    $stmt->bind_param(
        "sss",
        $search,
        $search,
        $search
    );

    $stmt->execute();

    $result = $stmt->get_result();

    // Store results
    $students = [];

    while ($row = $result->fetch_assoc()) {

        $students[] = $row;
    }

    // Success response
    ResponseHelper::success(
        "Students fetched successfully",
        [
            "keyword" => $keyword,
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