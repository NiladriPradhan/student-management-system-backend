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
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize([
        'teacher'
    ]);

    $database = new Database();
    $conn = $database->connect();

    $teacherQuery = "SELECT id FROM teachers WHERE user_id = ? LIMIT 1";
    $teacherStmt = $conn->prepare($teacherQuery);

    if (!$teacherStmt) {
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }

    $teacherStmt->bind_param("i", $user->user_id);
    $teacherStmt->execute();
    $teacherResult = $teacherStmt->get_result();

    if ($teacherResult->num_rows === 0) {
        ResponseHelper::error("Teacher record not found", 404);
    }

    $teacherRow = $teacherResult->fetch_assoc();
    $teacherId = intval($teacherRow['id']);

    $classId = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

    $query = "
        SELECT DISTINCT
            s.id,
            s.name,
            s.email,
            s.phone,
            c.class_name,
            c.section,
            tc.subject
        FROM students s
        INNER JOIN student_classes sc ON sc.student_id = s.id
        INNER JOIN classes c ON c.id = sc.class_id
        INNER JOIN teacher_classes tc ON tc.class_id = c.id
        INNER JOIN teachers t ON t.id = tc.teacher_id
        WHERE t.id = ?
    ";

    if ($classId > 0) {
        $query .= " AND sc.class_id = ?";
    }

    $query .= " ORDER BY s.name ASC";

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }

    if ($classId > 0) {
        $stmt->bind_param("ii", $teacherId, $classId);
    } else {
        $stmt->bind_param("i", $teacherId);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }

    ResponseHelper::success("Teacher students fetched", $students);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
