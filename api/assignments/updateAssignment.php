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
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../helpers/AssignmentHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['teacher']);
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    $id = isset($data['id']) ? intval($data['id']) : 0;
    $classId = isset($data['class_id']) ? intval($data['class_id']) : 0;
    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $dueDate = trim($data['due_date'] ?? '');

    if ($id <= 0 || $classId <= 0 || !$title || !$dueDate) {
        ResponseHelper::error('Assignment, class, title, and due date are required', 400);
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
        ResponseHelper::error('Due date must use YYYY-MM-DD format', 400);
    }

    $database = new Database();
    $conn = $database->connect();
    AssignmentHelper::ensureAssignmentTables($conn);
    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);
    AssignmentHelper::getTeacherAssignment($conn, $teacherId, $id);

    if (!AssignmentHelper::teacherCanAccessClass($conn, $teacherId, $classId)) {
        ResponseHelper::error('You can assign work only to your assigned classes', 403);
    }

    $stmt = $conn->prepare('
        UPDATE assignments
        SET class_id = ?, title = ?, description = ?, due_date = ?
        WHERE id = ? AND teacher_id = ?
    ');

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('isssii', $classId, $title, $description, $dueDate, $id, $teacherId);

    if (!$stmt->execute()) {
        ResponseHelper::error('Failed to update assignment: ' . $stmt->error, 500);
    }

    ResponseHelper::success('Assignment updated successfully', null);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
