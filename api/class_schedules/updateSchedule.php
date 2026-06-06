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
    RoleMiddleware::authorize(['admin']);

    $data = json_decode(file_get_contents('php://input'), true);

    $allowed_days = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
        'Sunday'
    ];

    $id = isset($data['id']) ? intval($data['id']) : 0;
    $teacher_id = isset($data['teacher_id']) ? intval($data['teacher_id']) : 0;
    $class_id = isset($data['class_id']) ? intval($data['class_id']) : 0;
    $subject = trim($data['subject'] ?? '');
    $day_of_week = trim($data['day_of_week'] ?? '');
    $start_time = trim($data['start_time'] ?? '');
    $end_time = trim($data['end_time'] ?? '');
    $room_number = trim($data['room_number'] ?? '');

    if ($id <= 0 || $teacher_id <= 0 || $class_id <= 0 || !$subject || !in_array($day_of_week, $allowed_days, true) || !$start_time || !$end_time || !$room_number) {
        ResponseHelper::error('Missing or invalid required fields', 400);
    }

    if (strtotime($end_time) <= strtotime($start_time)) {
        ResponseHelper::error('End time must be after start time', 400);
    }

    $database = new Database();
    $conn = $database->connect();

    $query = "
        UPDATE class_schedules
        SET
            teacher_id = ?,
            class_id = ?,
            subject = ?,
            day_of_week = ?,
            start_time = ?,
            end_time = ?,
            room_number = ?
        WHERE id = ?
    ";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param(
        'iisssssi',
        $teacher_id,
        $class_id,
        $subject,
        $day_of_week,
        $start_time,
        $end_time,
        $room_number,
        $id
    );

    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        ResponseHelper::error('Schedule not found or no changes made', 404);
    }

    ResponseHelper::success('Schedule updated successfully');
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
