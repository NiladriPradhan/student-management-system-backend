<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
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
    RoleMiddleware::authorize(['admin']);

    // Get JSON body
    $data = json_decode(
        file_get_contents("php://input"),
        true
    );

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

    // Check duplicate email
    $checkQuery = "
        SELECT id
        FROM students
        WHERE email = ?
    ";

    $checkStmt = $conn->prepare($checkQuery);

    $checkStmt->bind_param("s", $email);

    $checkStmt->execute();

    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {

        ResponseHelper::error(
            "Student email already exists",
            409
        );
    }

    // Insert query
    $query = "
        INSERT INTO students
        (
            name,
            email,
            phone,
            course,
            gender,
            date_of_birth,
            address,
            profile_image
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {

        ResponseHelper::error(
            "Query preparation failed",
            500
        );
    }

    $stmt->bind_param(
        "ssssssss",
        $name,
        $email,
        $phone,
        $course,
        $gender,
        $dateOfBirth,
        $address,
        $profileImage
    );

    $success = $stmt->execute();

    if (!$success) {

        ResponseHelper::error(
            "Failed to create student",
            500
        );
    }

    // Success response
    // ResponseHelper::success(
    //     "Student created successfully",
    //     [
    //         "student_id" => $conn->insert_id
    //     ],
    //     201
    // );

    ResponseHelper::success(
        "Student created successfully",
        [
            "id" => $conn->insert_id,
            "name" => $name,
            "email" => $email,
            "phone" => $phone,
            "course" => $course,
            "gender" => $gender,
            "date_of_birth" => $dateOfBirth,
            "address" => $address,
            "profile_image" => $profileImage
        ],
        201
    );
} catch (Exception $e) {

    ResponseHelper::error(
        "Server error: " . $e->getMessage(),
        500
    );
}
