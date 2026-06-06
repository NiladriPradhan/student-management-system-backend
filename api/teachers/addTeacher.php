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
require_once __DIR__ . '/../../helpers/PasswordHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {

    RoleMiddleware::authorize(['admin']);

    $data = json_decode(file_get_contents("php://input"), true);

    $name = $data['name'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    $phone = $data['phone'] ?? '';
    $subject = $data['subject'] ?? '';
    $employment_type = $data['employment_type'] ?? 'full_time';
    $gender = $data['gender'] ?? '';
    $date_of_birth = $data['date_of_birth'] ?? null;
    $address = $data['address'] ?? '';
    $profile_image = $data['profile_image'] ?? '';

    // Validate required fields
    if (empty($name) || empty($email) || empty($password)) {
        ResponseHelper::error(
            "Name, email, and password are required",
            400
        );
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        ResponseHelper::error(
            "Invalid email format",
            400
        );
    }

    $database = new Database();
    $conn = $database->connect();

    // Check for duplicate email in users table
    $checkQuery = "SELECT id FROM users WHERE email = ?";
    $checkStmt = $conn->prepare($checkQuery);
    if (!$checkStmt) {
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        ResponseHelper::error(
            "Email already exists",
            409
        );
    }

    // Start transaction
    $conn->begin_transaction();

    // Step 1: Create user account
    $hashedPassword = PasswordHelper::hash($password);
    $role = 'teacher';

    $userQuery = "
        INSERT INTO users (
            username,
            email,
            password,
            role
        )
        VALUES (?, ?, ?, ?)
    ";

    $userStmt = $conn->prepare($userQuery);
    if (!$userStmt) {
        $conn->rollback();
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }

    $userStmt->bind_param(
        "ssss",
        $name,
        $email,
        $hashedPassword,
        $role
    );

    if (!$userStmt->execute()) {
        $conn->rollback();
        ResponseHelper::error("Failed to create user account", 500);
    }

    $userId = $conn->insert_id;

    // Step 2: Create teacher profile
    $teacherQuery = "
        INSERT INTO teachers (
            name,
            email,
            phone,
            subject,
            employment_type,
            gender,
            date_of_birth,
            address,
            profile_image,
            user_id
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $teacherStmt = $conn->prepare($teacherQuery);
    if (!$teacherStmt) {
        $conn->rollback();
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }

    $teacherStmt->bind_param(
        "sssssssssi",
        $name,
        $email,
        $phone,
        $subject,
        $employment_type,
        $gender,
        $date_of_birth,
        $address,
        $profile_image,
        $userId
    );

    if (!$teacherStmt->execute()) {
        $conn->rollback();
        ResponseHelper::error("Failed to create teacher profile", 500);
    }

    $teacherId = $conn->insert_id;

    // Commit transaction
    $conn->commit();

    ResponseHelper::success(
        "Teacher created successfully",
        [
            "user_id" => $userId,
            "teacher_id" => $teacherId,
            "email" => $email,
            "name" => $name
        ],
        201
    );

} catch (Exception $e) {
    ResponseHelper::error(
        "Server Error: " . $e->getMessage(),
        500
    );
}