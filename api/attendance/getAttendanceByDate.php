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
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {

    $user = RoleMiddleware::authorize([
        'admin',
        'teacher'
    ]);

    $date = $_GET['date'] ?? '';

    if (!$date) {

        ResponseHelper::error(
            "Date is required",
            400
        );
    }

    $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

    $database = new Database();
    $conn = $database->connect();

    $query = "
        SELECT
            attendance.*,
            students.name AS student_name
        FROM attendance
        JOIN students
            ON attendance.student_id = students.id
        JOIN teacher_classes tc
            ON tc.class_id = attendance.class_id
        WHERE attendance.attendance_date = ?
    ";

    if ($class_id > 0) {
        $query .= " AND attendance.class_id = ?";
    }

    if ($user->role === 'teacher') {
        $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);
        if ($class_id > 0) {
            $checkTeacher = $conn->prepare("SELECT id FROM teacher_classes WHERE teacher_id = ? AND class_id = ?");
            if (!$checkTeacher) {
                ResponseHelper::error("Database error: " . $conn->error, 500);
            }
            $checkTeacher->bind_param("ii", $teacherId, $class_id);
            $checkTeacher->execute();
            $checkRes = $checkTeacher->get_result();
            if ($checkRes->num_rows === 0) {
                ResponseHelper::error("Access denied for this class", 403);
            }
        }

        $query .= " AND tc.teacher_id = ?";
    }

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }

    if ($user->role === 'teacher') {
        if ($class_id > 0) {
            $stmt->bind_param("sii", $date, $class_id, $teacherId);
        } else {
            $stmt->bind_param("si", $date, $teacherId);
        }
    } else {
        if ($class_id > 0) {
            $stmt->bind_param("si", $date, $class_id);
        } else {
            $stmt->bind_param("s", $date);
        }
    }

    $stmt->execute();

    $result = $stmt->get_result();

    $attendance = [];

    while ($row = $result->fetch_assoc()) {

        $attendance[] = $row;
    }

    ResponseHelper::success(
        "Attendance by date fetched",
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