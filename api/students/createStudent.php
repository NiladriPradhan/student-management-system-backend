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

function ensureStudentUserRelationship($conn)
{
    $columnStmt = $conn->prepare('
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = "students"
            AND COLUMN_NAME = "user_id"
        LIMIT 1
    ');

    if (!$columnStmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $columnStmt->execute();

    if ($columnStmt->get_result()->num_rows === 0) {
        if (!$conn->query('ALTER TABLE students ADD COLUMN user_id INT NULL AFTER id')) {
            ResponseHelper::error('Failed to update students table: ' . $conn->error, 500);
        }
    }

    $indexStmt = $conn->prepare('
        SELECT 1
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = "students"
            AND INDEX_NAME = "idx_students_user_id"
        LIMIT 1
    ');

    if (!$indexStmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $indexStmt->execute();

    if ($indexStmt->get_result()->num_rows === 0) {
        if (!$conn->query('ALTER TABLE students ADD UNIQUE INDEX idx_students_user_id (user_id)')) {
            ResponseHelper::error('Failed to index students.user_id: ' . $conn->error, 500);
        }
    }

    $fkStmt = $conn->prepare('
        SELECT 1
        FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = "students"
            AND CONSTRAINT_NAME = "fk_students_user_id"
            AND CONSTRAINT_TYPE = "FOREIGN KEY"
        LIMIT 1
    ');

    if (!$fkStmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $fkStmt->execute();

    if ($fkStmt->get_result()->num_rows === 0) {
        if (!$conn->query('
            ALTER TABLE students
            ADD CONSTRAINT fk_students_user_id
            FOREIGN KEY (user_id) REFERENCES users(id)
            ON DELETE CASCADE
        ')) {
            ResponseHelper::error('Failed to add students.user_id foreign key: ' . $conn->error, 500);
        }
    }
}

function buildUniqueUsername($conn, string $name, string $email): string
{
    $base = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', trim($name)));

    if ($base === '') {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', strstr($email, '@', true) ?: 'student'));
    }

    $base = trim($base, '_');
    $base = substr($base ?: 'student', 0, 40);
    $username = $base;
    $counter = 1;

    while (true) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');

        if (!$stmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $stmt->bind_param('s', $username);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            return $username;
        }

        $suffix = '_' . $counter;
        $username = substr($base, 0, 50 - strlen($suffix)) . $suffix;
        $counter++;
    }
}

try {
    RoleMiddleware::authorize(['admin']);

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        ResponseHelper::error('Invalid request body', 400);
    }

    $name = trim((string)($data['name'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');
    $phone = trim((string)($data['phone'] ?? ''));
    $classId = isset($data['class_id']) ? intval($data['class_id']) : 0;

    if ($name === '' || $email === '' || $password === '' || $phone === '' || $classId <= 0) {
        ResponseHelper::error('Name, email, password, phone, and class are required', 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        ResponseHelper::error('Invalid email format', 400);
    }

    $database = new Database();
    $conn = $database->connect();
    ensureStudentUserRelationship($conn);

    $emailCheck = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');

    if (!$emailCheck) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $emailCheck->bind_param('s', $email);
    $emailCheck->execute();

    if ($emailCheck->get_result()->num_rows > 0) {
        ResponseHelper::error('Email already exists', 409);
    }

    $classCheck = $conn->prepare('SELECT id FROM classes WHERE id = ? LIMIT 1');

    if (!$classCheck) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $classCheck->bind_param('i', $classId);
    $classCheck->execute();

    if ($classCheck->get_result()->num_rows === 0) {
        ResponseHelper::error('Selected class was not found', 404);
    }

    $conn->begin_transaction();

    try {
        $username = buildUniqueUsername($conn, $name, $email);
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $role = 'student';

        $userStmt = $conn->prepare('
            INSERT INTO users (username, email, password, role)
            VALUES (?, ?, ?, ?)
        ');

        if (!$userStmt) {
            throw new Exception('Database error: ' . $conn->error);
        }

        $userStmt->bind_param('ssss', $username, $email, $hashedPassword, $role);

        if (!$userStmt->execute()) {
            throw new Exception($userStmt->errno === 1062 ? 'Email already exists' : 'Failed to create user account');
        }

        $userId = intval($conn->insert_id);
        $course = '';
        $gender = 'Other';
        $dateOfBirth = '2000-01-01';
        $address = '';
        $profileImage = null;

        $studentStmt = $conn->prepare('
            INSERT INTO students (
                user_id,
                name,
                email,
                phone,
                course,
                gender,
                date_of_birth,
                address,
                profile_image
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');

        if (!$studentStmt) {
            throw new Exception('Database error: ' . $conn->error);
        }

        $studentStmt->bind_param(
            'issssssss',
            $userId,
            $name,
            $email,
            $phone,
            $course,
            $gender,
            $dateOfBirth,
            $address,
            $profileImage
        );

        if (!$studentStmt->execute()) {
            throw new Exception($studentStmt->errno === 1062 ? 'Student email already exists' : 'Failed to create student profile');
        }

        $studentId = intval($conn->insert_id);
        $now = date('Y-m-d H:i:s');

        $assignStmt = $conn->prepare('
            INSERT INTO student_classes (student_id, class_id, created_at)
            VALUES (?, ?, ?)
        ');

        if (!$assignStmt) {
            throw new Exception('Database error: ' . $conn->error);
        }

        $assignStmt->bind_param('iis', $studentId, $classId, $now);

        if (!$assignStmt->execute()) {
            throw new Exception('Failed to assign student to class');
        }

        $conn->commit();

        ResponseHelper::success(
            'Student created successfully',
            [
                'id' => $studentId,
                'student_id' => $studentId,
                'user_id' => $userId,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'class_id' => $classId
            ],
            201
        );
    } catch (Exception $e) {
        $conn->rollback();

        $statusCode = in_array($e->getMessage(), ['Email already exists', 'Student email already exists'], true)
            ? 409
            : 500;

        ResponseHelper::error($e->getMessage(), $statusCode);
    }
} catch (Exception $e) {
    ResponseHelper::error('Server error: ' . $e->getMessage(), 500);
}
