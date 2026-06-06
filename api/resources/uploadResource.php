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
require_once __DIR__ . '/../../helpers/ResourceHelper.php';
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['teacher']);

    $database = new Database();
    $conn = $database->connect();
    ResourceHelper::ensureResourcesTable($conn);
    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $classId = isset($_POST['class_id']) ? intval($_POST['class_id']) : 0;

    if (!$title || $classId <= 0 || !isset($_FILES['file'])) {
        ResponseHelper::error('Title, class, and PDF file are required', 400);
    }

    $classCheck = $conn->prepare('
        SELECT 1
        FROM teacher_classes
        WHERE teacher_id = ? AND class_id = ?
        LIMIT 1
    ');

    if (!$classCheck) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $classCheck->bind_param('ii', $teacherId, $classId);
    $classCheck->execute();

    if ($classCheck->get_result()->num_rows === 0) {
        ResponseHelper::error('You can upload resources only for your assigned classes', 403);
    }

    $file = $_FILES['file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        ResponseHelper::error('File upload failed', 400);
    }

    $maxSize = 10 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        ResponseHelper::error('PDF file must be 10MB or smaller', 400);
    }

    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if ($extension !== 'pdf' || $mimeType !== 'application/pdf') {
        ResponseHelper::error('Only PDF files are allowed', 400);
    }

    $uploadDir = realpath(__DIR__ . '/../..') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'resources';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        ResponseHelper::error('Failed to create upload directory', 500);
    }

    $safeBaseName = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
    $storedFileName = $teacherId . '_' . $classId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '_' . $safeBaseName . '.pdf';
    $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $storedFileName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        ResponseHelper::error('Failed to save uploaded file', 500);
    }

    $filePath = 'uploads/resources/' . $storedFileName;

    $stmt = $conn->prepare('
        INSERT INTO resources (
            teacher_id,
            class_id,
            title,
            description,
            file_path,
            file_name,
            file_type
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ');

    if (!$stmt) {
        @unlink($targetPath);
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param(
        'iisssss',
        $teacherId,
        $classId,
        $title,
        $description,
        $filePath,
        $originalName,
        $mimeType
    );

    if (!$stmt->execute()) {
        @unlink($targetPath);
        ResponseHelper::error('Failed to save resource metadata: ' . $stmt->error, 500);
    }

    ResponseHelper::success('Resource uploaded successfully', ['resource_id' => $conn->insert_id], 201);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
