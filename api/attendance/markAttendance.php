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
require_once __DIR__ . '/../../config/database.php';

try {

    $user = RoleMiddleware::authorize([
        'admin',
        'teacher'
    ]);

    $data = json_decode(file_get_contents("php://input"), true);

    $class_id = isset($data['class_id']) ? intval($data['class_id']) : 0;
    $student_id = isset($data['student_id']) ? intval($data['student_id']) : 0;
    $attendance_date = $data['attendance_date'] ?? '';
    $status = $data['status'] ?? '';
    $remarks = $data['remarks'] ?? '';

    if ($class_id <= 0 || !$student_id || !$attendance_date || !$status) {
        ResponseHelper::error("All required fields are mandatory", 400);
    }

    $database = new Database();
    $conn = $database->connect();

    // If teacher, ensure teacher is assigned to the class
    if ($user->role === 'teacher') {
        $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);
        $checkTeacher = $conn->prepare("SELECT id FROM teacher_classes WHERE teacher_id = ? AND class_id = ?");
        if (!$checkTeacher) {
            ResponseHelper::error("Database error: " . $conn->error, 500);
        }
        $checkTeacher->bind_param("ii", $teacherId, $class_id);
        $checkTeacher->execute();
        $teacherRes = $checkTeacher->get_result();
        if ($teacherRes->num_rows === 0) {
            ResponseHelper::error("Access denied for this class", 403);
        }
    }

    // Ensure student belongs to the class
    $checkStudent = $conn->prepare("SELECT id FROM student_classes WHERE student_id = ? AND class_id = ?");
    if (!$checkStudent) {
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }
    $checkStudent->bind_param("ii", $student_id, $class_id);
    $checkStudent->execute();
    $stuRes = $checkStudent->get_result();
    if ($stuRes->num_rows === 0) {
        ResponseHelper::error("Student is not assigned to this class", 400);
    }

    // Prevent duplicate attendance for same student/class/date
    $checkQuery = "SELECT id FROM attendance WHERE student_id = ? AND class_id = ? AND attendance_date = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("iis", $student_id, $class_id, $attendance_date);
    $checkStmt->execute();
    $existing = $checkStmt->get_result();

    if ($existing->num_rows > 0) {
        ResponseHelper::error("Attendance already marked", 409);
    }

    $query = "INSERT INTO attendance (class_id, student_id, attendance_date, status, marked_by, remarks) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iissis", $class_id, $student_id, $attendance_date, $status, $user->user_id, $remarks);
    $stmt->execute();

    ResponseHelper::success("Attendance marked successfully", ["attendance_id" => $conn->insert_id]);

} catch (Exception $e) {

    ResponseHelper::error(
        $e->getMessage(),
        500
    );
}