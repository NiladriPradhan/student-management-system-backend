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

    RoleMiddleware::authorize([
        'admin',
        'teacher'
    ]);

    $database = new Database();
    $conn = $database->connect();

    $database = new Database();
    $conn = $database->connect();

    if ($user->role === 'teacher') {
        $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);
        $query = "
            SELECT
                attendance.*,
                students.name AS student_name
            FROM attendance
            JOIN students
                ON attendance.student_id = students.id
            JOIN teacher_classes tc
                ON tc.class_id = attendance.class_id
            WHERE tc.teacher_id = ?
            ORDER BY attendance_date DESC
        ";
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            ResponseHelper::error("Database error: " . $conn->error, 500);
        }
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $query = "
            SELECT
                attendance.*,
                students.name AS student_name
            FROM attendance
            JOIN students
                ON attendance.student_id = students.id
            ORDER BY attendance_date DESC
        ";
        $result = $conn->query($query);
    }

    $attendance = [];

    while ($row = $result->fetch_assoc()) {

        $attendance[] = $row;
    }

    ResponseHelper::success(
        "Attendance fetched successfully",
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