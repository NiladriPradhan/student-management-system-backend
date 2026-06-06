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
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../helpers/AssignmentHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['teacher']);
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = isset($data['id']) ? intval($data['id']) : 0;

    if ($id <= 0) {
        ResponseHelper::error('Assignment ID is required', 400);
    }

    $database = new Database();
    $conn = $database->connect();
    AssignmentHelper::ensureAssignmentTables($conn);
    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);
    AssignmentHelper::getTeacherAssignment($conn, $teacherId, $id);

    $filesStmt = $conn->prepare('SELECT file_path FROM assignment_submissions WHERE assignment_id = ?');
    if (!$filesStmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $filesStmt->bind_param('i', $id);
    $filesStmt->execute();
    $filesResult = $filesStmt->get_result();
    $files = [];
    while ($row = $filesResult->fetch_assoc()) {
        $files[] = $row;
    }

    $deleteSubmissions = $conn->prepare('DELETE FROM assignment_submissions WHERE assignment_id = ?');
    $deleteAssignment = $conn->prepare('DELETE FROM assignments WHERE id = ? AND teacher_id = ?');

    if (!$deleteSubmissions || !$deleteAssignment) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $deleteSubmissions->bind_param('i', $id);
    $deleteSubmissions->execute();

    $deleteAssignment->bind_param('ii', $id, $teacherId);
    $deleteAssignment->execute();

    $backendRoot = realpath(__DIR__ . '/../..');
    foreach ($files as $file) {
        $relativePath = $file['file_path'] ?? '';
        $fullPath = realpath($backendRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath));

        if ($fullPath && strpos($fullPath, $backendRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'assignments') === 0) {
            @unlink($fullPath);
        }
    }

    ResponseHelper::success('Assignment deleted successfully', null);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
