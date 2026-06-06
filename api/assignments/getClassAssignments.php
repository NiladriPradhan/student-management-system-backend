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
    $classId = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

    $database = new Database();
    $conn = $database->connect();
    AssignmentHelper::ensureAssignmentTables($conn);
    $studentId = StudentHelper::getStudentIdByUser($conn, $user);

    $query = '
        SELECT
            a.id,
            a.teacher_id,
            a.class_id,
            a.title,
            a.description,
            a.due_date,
            a.created_at,
            c.class_name,
            c.section,
            t.name AS teacher_name,
            sub.id AS submission_id,
            sub.file_path,
            sub.remarks,
            sub.submitted_at,
            COALESCE(sub.status, "pending") AS submission_status
        FROM assignments a
        INNER JOIN student_classes sc ON sc.class_id = a.class_id
        INNER JOIN classes c ON c.id = a.class_id
        INNER JOIN teachers t ON t.id = a.teacher_id
        LEFT JOIN assignment_submissions sub
            ON sub.assignment_id = a.id AND sub.student_id = sc.student_id
        WHERE sc.student_id = ?
    ';

    if ($classId > 0) {
        $query .= ' AND a.class_id = ?';
    }

    $query .= ' ORDER BY a.due_date ASC, a.created_at DESC';
    $stmt = $conn->prepare($query);

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    if ($classId > 0) {
        $stmt->bind_param('ii', $studentId, $classId);
    } else {
        $stmt->bind_param('i', $studentId);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    ResponseHelper::success('Class assignments fetched', $items);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
