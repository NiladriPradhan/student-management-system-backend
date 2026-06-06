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
require_once __DIR__ . '/../../helpers/MessageHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['teacher']);
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        ResponseHelper::error('Invalid request body', 400);
    }

    $classId = isset($data['class_id']) ? intval($data['class_id']) : 0;
    $receiverId = isset($data['receiver_id']) && $data['receiver_id'] !== ''
        ? intval($data['receiver_id'])
        : null;
    $subject = trim((string)($data['subject'] ?? ''));
    $message = trim((string)($data['message'] ?? ''));

    if ($classId <= 0 || $subject === '' || $message === '') {
        ResponseHelper::error('Class, subject, and message are required', 400);
    }

    if (strlen($subject) > 255) {
        ResponseHelper::error('Subject must be 255 characters or fewer', 400);
    }

    $database = new Database();
    $conn = $database->connect();
    MessageHelper::ensureMessagesTable($conn);

    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);

    if (!MessageHelper::teacherCanAccessClass($conn, $teacherId, $classId)) {
        ResponseHelper::error('Access denied for this class', 403);
    }

    if ($receiverId !== null && !MessageHelper::studentBelongsToClass($conn, $receiverId, $classId)) {
        ResponseHelper::error('Selected student is not assigned to this class', 400);
    }

    $stmt = $conn->prepare('
        INSERT INTO messages (
            sender_id,
            class_id,
            receiver_id,
            subject,
            message
        ) VALUES (?, ?, ?, ?, ?)
    ');

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('iiiss', $teacherId, $classId, $receiverId, $subject, $message);

    if (!$stmt->execute()) {
        ResponseHelper::error('Failed to send message: ' . $stmt->error, 500);
    }

    ResponseHelper::success('Message sent successfully', ['message_id' => $conn->insert_id], 201);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
