<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../../helpers/ResponseHelper.php';
require_once __DIR__ . '/../../helpers/StudentHelper.php';
require_once __DIR__ . '/../../helpers/MessageHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['student']);

    $database = new Database();
    $conn = $database->connect();
    MessageHelper::ensureMessagesTable($conn);

    $studentId = StudentHelper::getStudentIdByUser($conn, $user);

    $stmt = $conn->prepare('
        SELECT
            m.id,
            m.sender_id,
            m.class_id,
            m.receiver_id,
            m.subject,
            m.message,
            m.created_at,
            t.name AS sender_name,
            c.class_name,
            c.section,
            s.name AS receiver_name,
            CASE WHEN m.receiver_id IS NULL THEN "class" ELSE "direct" END AS message_type
        FROM messages m
        INNER JOIN teachers t ON t.id = m.sender_id
        INNER JOIN classes c ON c.id = m.class_id
        LEFT JOIN students s ON s.id = m.receiver_id
        WHERE
            m.receiver_id = ?
            OR (
                m.receiver_id IS NULL
                AND EXISTS (
                    SELECT 1
                    FROM student_classes sc
                    WHERE sc.student_id = ? AND sc.class_id = m.class_id
                )
            )
        ORDER BY m.created_at DESC
    ');

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('ii', $studentId, $studentId);
    $stmt->execute();
    $result = $stmt->get_result();

    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }

    ResponseHelper::success('Student messages fetched', $messages);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
