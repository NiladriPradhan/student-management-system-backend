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

    // Get teacher ID from user_id
    $teacherQuery = "SELECT id FROM teachers WHERE user_id = ? LIMIT 1";
    $teacherStmt = $conn->prepare($teacherQuery);
    $teacherStmt->bind_param("i", $user->user_id);
    $teacherStmt->execute();
    $teacherResult = $teacherStmt->get_result();

    if ($teacherResult->num_rows === 0) {
        error_log("DEBUG: No teacher record found for user_id: " . $user->user_id);
        ResponseHelper::error("Teacher record not found", 404);
    }

    $teacherRow = $teacherResult->fetch_assoc();
    $teacherId = $teacherRow['id'];

    error_log("DEBUG: Fetching students for teacher_id: " . $teacherId);

    // Get all students from all classes taught by this teacher
    $query = "
        SELECT DISTINCT
            s.id,
            s.name,
            s.email,
            s.phone,
            s.date_of_birth,
            s.gender,
            s.address,
            s.profile_image,
            s.enrollment_number,
            c.class_name,
            c.section,
            (SELECT COUNT(*) FROM student_classes WHERE student_id = s.id) as total_classes
        FROM students s
        INNER JOIN student_classes sc ON sc.student_id = s.id
        INNER JOIN classes c ON c.id = sc.class_id
        INNER JOIN teacher_classes tc ON tc.class_id = c.id
        WHERE tc.teacher_id = ?
        ORDER BY s.name ASC
    ";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }

    $stmt->bind_param("i", $teacherId);
    if (!$stmt->execute()) {
        ResponseHelper::error("Query execution failed", 500);
    }

    $result = $stmt->get_result();
    $students = [];

    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }

    error_log("DEBUG: Found " . count($students) . " students");

    ResponseHelper::success("Teacher students fetched", $students);

} catch (Exception $e) {
    error_log("DEBUG: Exception - " . $e->getMessage());
    ResponseHelper::error($e->getMessage(), 500);
}
