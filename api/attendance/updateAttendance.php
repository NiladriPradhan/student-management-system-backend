<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, OPTIONS');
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
        'teacher'
    ]);

    $data = json_decode(
        file_get_contents("php://input"),
        true
    );

    // Validation
    if (
        !isset($data['attendance_id']) ||
        !isset($data['status'])
    ) {

        ResponseHelper::error(
            "Attendance ID and status are required",
            400
        );
    }

    $attendanceId = intval($data['attendance_id']);
    $status = $data['status'];
    $remarks = $data['remarks'] ?? null;

    $database = new Database();
    $conn = $database->connect();

    if ($user->role === 'teacher') {
        $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);
        $checkQuery = "
            SELECT a.id
            FROM attendance a
            JOIN teacher_classes tc ON tc.class_id = a.class_id
            WHERE a.id = ? AND tc.teacher_id = ?
            LIMIT 1
        ";
        $checkStmt = $conn->prepare($checkQuery);
        if (!$checkStmt) {
            ResponseHelper::error("Database error: " . $conn->error, 500);
        }
        $checkStmt->bind_param("ii", $attendanceId, $teacherId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        if ($result->num_rows === 0) {
            ResponseHelper::error("Access denied for this attendance record", 403);
        }
    }

    $query = "
        UPDATE attendance
        SET
            status = ?,
            remarks = ?
        WHERE id = ?
    ";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }

    $stmt->bind_param(
        "ssi",
        $status,
        $remarks,
        $attendanceId
    );

    $stmt->execute();

    // Check affected rows
    if ($stmt->affected_rows === 0) {

        ResponseHelper::error(
            "Attendance record not found",
            404
        );
    }

    ResponseHelper::success(
        "Attendance updated successfully"
    );
} catch (Exception $e) {

    ResponseHelper::error(
        $e->getMessage(),
        500
    );
}
