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

    // Only admin allowed
    RoleMiddleware::authorize([
        'admin'
    ]);

    // Get JSON body
    $data = json_decode(
        file_get_contents("php://input"),
        true
    );

    // Get student ID
    $studentId = $data['id'] ?? '';

    // Validate ID
    if (empty($studentId)) {

        ResponseHelper::error(
            "Student ID is required",
            400
        );
    }

    // Database connection
    $database = new Database();

    $conn = $database->connect();

    // Check student exists
    $checkQuery = "
        SELECT *
        FROM students
        WHERE id = ?
    ";

    $checkStmt = $conn->prepare($checkQuery);

    if (!$checkStmt) {

        ResponseHelper::error(
            "Query preparation failed",
            500
        );
    }

    $checkStmt->bind_param(
        "i",
        $studentId
    );

    $checkStmt->execute();

    $checkResult = $checkStmt->get_result();

    // Student not found
    if ($checkResult->num_rows === 0) {

        ResponseHelper::error(
            "Student not found",
            404
        );
    }

    // Store student before delete
    $student = $checkResult->fetch_assoc();

    // Delete query
    $deleteQuery = "
        DELETE FROM students
        WHERE id = ?
    ";

    $deleteStmt = $conn->prepare($deleteQuery);

    if (!$deleteStmt) {

        ResponseHelper::error(
            "Delete query preparation failed",
            500
        );
    }

    $deleteStmt->bind_param(
        "i",
        $studentId
    );

    $success = $deleteStmt->execute();

    if (!$success) {

        ResponseHelper::error(
            "Failed to delete student",
            500
        );
    }

    // Success response
    ResponseHelper::success(
        "Student deleted successfully",
        [
            "deleted_student" => $student
        ]
    );

} catch (Exception $e) {

    ResponseHelper::error(
        "Server error: " . $e->getMessage(),
        500
    );
}