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
require_once __DIR__ . '/../../helpers/StudentHelper.php';
require_once __DIR__ . '/../../helpers/AssignmentHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['student']);
    $assignmentId = isset($_POST['assignment_id']) ? intval($_POST['assignment_id']) : 0;
    $remarks = trim($_POST['remarks'] ?? '');

    if ($assignmentId <= 0 || !isset($_FILES['file'])) {
        ResponseHelper::error('Assignment and file are required', 400);
    }

    $database = new Database();
    $conn = $database->connect();
    AssignmentHelper::ensureAssignmentTables($conn);
    $studentId = StudentHelper::getStudentIdByUser($conn, $user);

    if (!AssignmentHelper::studentCanAccessAssignment($conn, $studentId, $assignmentId)) {
        ResponseHelper::error('You can submit only assignments from your classes', 403);
    }

    $duplicateStmt = $conn->prepare('
        SELECT id
        FROM assignment_submissions
        WHERE assignment_id = ? AND student_id = ?
        LIMIT 1
    ');

    if (!$duplicateStmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $duplicateStmt->bind_param('ii', $assignmentId, $studentId);
    $duplicateStmt->execute();

    if ($duplicateStmt->get_result()->num_rows > 0) {
        ResponseHelper::error('Assignment already submitted. Resubmission is not enabled.', 409);
    }

    $file = $_FILES['file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        ResponseHelper::error('File upload failed', 400);
    }

    $maxSize = 10 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        ResponseHelper::error('Submission file must be 10MB or smaller', 400);
    }

    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf', 'doc', 'docx'];

    if (!in_array($extension, $allowedExtensions)) {
        ResponseHelper::error('Only PDF, DOC, and DOCX files are allowed', 400);
    }

    $uploadDir = realpath(__DIR__ . '/../..') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'assignments';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        ResponseHelper::error('Failed to create upload directory', 500);
    }

    $safeBaseName = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
    $storedFileName = $assignmentId . '_' . $studentId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '_' . $safeBaseName . '.' . $extension;
    $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $storedFileName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        ResponseHelper::error('Failed to save uploaded file', 500);
    }

    $filePath = 'uploads/assignments/' . $storedFileName;
    $stmt = $conn->prepare('
        INSERT INTO assignment_submissions (assignment_id, student_id, file_path, remarks, status)
        VALUES (?, ?, ?, ?, "submitted")
    ');

    if (!$stmt) {
        @unlink($targetPath);
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('iiss', $assignmentId, $studentId, $filePath, $remarks);

    if (!$stmt->execute()) {
        @unlink($targetPath);
        ResponseHelper::error('Failed to save submission: ' . $stmt->error, 500);
    }

    ResponseHelper::success('Assignment submitted successfully', ['submission_id' => $conn->insert_id], 201);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
