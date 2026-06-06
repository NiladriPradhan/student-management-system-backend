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
require_once __DIR__ . '/../../helpers/AssignmentHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['student']);

    $database = new Database();
    $conn = $database->connect();
    AssignmentHelper::ensureAssignmentTables($conn);
    $studentId = StudentHelper::getStudentIdByUser($conn, $user);

    $stmt = $conn->prepare('
        SELECT
            sub.id,
            sub.assignment_id,
            sub.student_id,
            sub.file_path,
            sub.remarks,
            sub.submitted_at,
            sub.status,
            a.title AS assignment_title,
            a.due_date,
            c.class_name,
            c.section
        FROM assignment_submissions sub
        INNER JOIN assignments a ON a.id = sub.assignment_id
        INNER JOIN classes c ON c.id = a.class_id
        WHERE sub.student_id = ?
        ORDER BY sub.submitted_at DESC
    ');

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    ResponseHelper::success('My submissions fetched', $items);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
