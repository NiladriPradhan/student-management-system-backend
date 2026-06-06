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
        'admin',
        'teacher',
        'student'
    ]);

    $student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : null;

    if (!$student_id) {

        ResponseHelper::error(
            "Student ID is required",
            400
        );
    }

    $database = new Database();
    $conn = $database->connect();

    if ($user->role === 'teacher') {
        $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);
        $accessCheck = $conn->prepare(
            "SELECT 1 FROM student_classes sc
             JOIN teacher_classes tc ON tc.class_id = sc.class_id
             WHERE sc.student_id = ? AND tc.teacher_id = ?");
        if (!$accessCheck) {
            ResponseHelper::error("Database error: " . $conn->error, 500);
        }
        $accessCheck->bind_param("ii", $student_id, $teacherId);
        $accessCheck->execute();
        $accessResult = $accessCheck->get_result();
        if ($accessResult->num_rows === 0) {
            ResponseHelper::error("Access denied for this student", 403);
        }

        $query = "
            SELECT DISTINCT a.*
            FROM attendance a
            JOIN student_classes sc ON sc.student_id = a.student_id
            JOIN teacher_classes tc ON tc.class_id = sc.class_id
            WHERE a.student_id = ? AND tc.teacher_id = ?
            ORDER BY a.attendance_date DESC
        ";

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            ResponseHelper::error("Database error: " . $conn->error, 500);
        }
        $stmt->bind_param(
            "ii",
            $student_id,
            $teacherId
        );
    } else {
        $query = "
            SELECT *
            FROM attendance
            WHERE student_id = ?
            ORDER BY attendance_date DESC
        ";

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            ResponseHelper::error("Database error: " . $conn->error, 500);
        }
        $stmt->bind_param(
            "i",
            $student_id
        );
    }

    $stmt->execute();

    $result = $stmt->get_result();

    $attendance = [];

    while ($row = $result->fetch_assoc()) {

        $attendance[] = $row;
    }

    ResponseHelper::success(
        "Student attendance fetched",
        [
            "total" => count($attendance),
            "attendance" => $attendance
        ]
    );

} catch (Exception $e) {

    ResponseHelper::error(
        $e->getMessage(),
        500
    );
}