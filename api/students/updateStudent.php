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

    // Extract fields
    $name = $data['name'] ?? '';

    $email = $data['email'] ?? '';

    $phone = $data['phone'] ?? '';

    $course = $data['course'] ?? '';

    $gender = $data['gender'] ?? '';

    $dateOfBirth = $data['date_of_birth'] ?? '';

    $address = $data['address'] ?? '';

    $profileImage = $data['profile_image'] ?? '';

    // Validate required fields
    if (
        empty($name) ||
        empty($email)
    ) {

        ResponseHelper::error(
            "Name and email are required",
            400
        );
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        ResponseHelper::error(
            "Invalid email format",
            400
        );
    }

    // Database connection
    $database = new Database();

    $conn = $database->connect();

    // Check student exists
    $checkQuery = "
        SELECT id
        FROM students
        WHERE id = ?
    ";

    $checkStmt = $conn->prepare($checkQuery);

    $checkStmt->bind_param(
        "i",
        $studentId
    );

    $checkStmt->execute();

    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows === 0) {

        ResponseHelper::error(
            "Student not found",
            404
        );
    }

    // Check duplicate email
    $emailQuery = "
        SELECT id
        FROM students
        WHERE email = ?
        AND id != ?
    ";

    $emailStmt = $conn->prepare($emailQuery);

    $emailStmt->bind_param(
        "si",
        $email,
        $studentId
    );

    $emailStmt->execute();

    $emailResult = $emailStmt->get_result();

    if ($emailResult->num_rows > 0) {

        ResponseHelper::error(
            "Email already exists",
            409
        );
    }

    // Update query
    $query = "
        UPDATE students
        SET
            name = ?,
            email = ?,
            phone = ?,
            course = ?,
            gender = ?,
            date_of_birth = ?,
            address = ?,
            profile_image = ?
        WHERE id = ?
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {

        ResponseHelper::error(
            "Query preparation failed",
            500
        );
    }

    $stmt->bind_param(
        "ssssssssi",
        $name,
        $email,
        $phone,
        $course,
        $gender,
        $dateOfBirth,
        $address,
        $profileImage,
        $studentId
    );

    $success = $stmt->execute();

    if (!$success) {

        ResponseHelper::error(
            "Failed to update student",
            500
        );
    }

    // Fetch updated student
    $studentQuery = "
        SELECT *
        FROM students
        WHERE id = ?
    ";

    $studentStmt = $conn->prepare($studentQuery);

    $studentStmt->bind_param(
        "i",
        $studentId
    );

    $studentStmt->execute();

    $studentResult = $studentStmt->get_result();

    $student = $studentResult->fetch_assoc();

    // Success response
    ResponseHelper::success(
        "Student updated successfully",
        $student
    );
} catch (Exception $e) {

    ResponseHelper::error(
        "Server error: " . $e->getMessage(),
        500
    );
}
