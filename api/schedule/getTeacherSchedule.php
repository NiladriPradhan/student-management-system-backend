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
        'teacher',
        'admin'
    ]);

    $database = new Database();
    $conn = $database->connect();

    // Get teacher id for logged-in user
    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);

    $query = "
        SELECT
            id,
            day_of_week,
            subject,
            class_id,
            class_name,
            section,
            grade,
            start_time,
            end_time,
            room_number
        FROM class_schedules
        WHERE teacher_id = ?
        ORDER BY day_of_week ASC, start_time ASC
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        ResponseHelper::error("Database error: " . $conn->error, 500);
    }

    $stmt->bind_param("i", $teacherId);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    ResponseHelper::success("Schedule fetched", $items);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
