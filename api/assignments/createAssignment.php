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
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../helpers/AssignmentHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['teacher']);
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    $classId = isset($data['class_id']) ? intval($data['class_id']) : 0;
    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $dueDate = trim($data['due_date'] ?? '');

    if ($classId <= 0 || !$title || !$dueDate) {
        ResponseHelper::error('Class, title, and due date are required', 400);
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
        ResponseHelper::error('Due date must use YYYY-MM-DD format', 400);
    }

    $database = new Database();
    $conn = $database->connect();
    AssignmentHelper::ensureAssignmentTables($conn);
    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);

    if (!AssignmentHelper::teacherCanAccessClass($conn, $teacherId, $classId)) {
        ResponseHelper::error('You can create assignments only for your assigned classes', 403);
    }

    $stmt = $conn->prepare('
        INSERT INTO assignments (teacher_id, class_id, title, description, due_date)
        VALUES (?, ?, ?, ?, ?)
    ');

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('iisss', $teacherId, $classId, $title, $description, $dueDate);

    if (!$stmt->execute()) {
        ResponseHelper::error('Failed to create assignment: ' . $stmt->error, 500);
    }

    ResponseHelper::success('Assignment created successfully', ['assignment_id' => $conn->insert_id], 201);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
