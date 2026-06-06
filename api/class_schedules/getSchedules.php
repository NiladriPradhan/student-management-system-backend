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
    RoleMiddleware::authorize(['admin']);

    $database = new Database();
    $conn = $database->connect();

    $teacher_id = isset($_GET['teacher_id']) ? intval($_GET['teacher_id']) : 0;
    $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

    $query = "
        SELECT
            cs.id,
            cs.teacher_id,
            cs.class_id,
            t.name AS teacher_name,
            c.class_name,
            c.section,
            cs.subject,
            cs.day_of_week,
            cs.start_time,
            cs.end_time,
            cs.room_number,
            cs.created_at
        FROM class_schedules cs
        LEFT JOIN teachers t ON t.id = cs.teacher_id
        LEFT JOIN classes c ON c.id = cs.class_id
    ";

    $conditions = [];

    if ($teacher_id > 0) {
        $conditions[] = 'cs.teacher_id = ?';
    }

    if ($class_id > 0) {
        $conditions[] = 'cs.class_id = ?';
    }

    if (!empty($conditions)) {
        $query .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $query .= "
        ORDER BY
            FIELD(
                cs.day_of_week,
                'Monday',
                'Tuesday',
                'Wednesday',
                'Thursday',
                'Friday',
                'Saturday',
                'Sunday'
            ),
            cs.start_time ASC
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    if ($teacher_id > 0 && $class_id > 0) {
        $stmt->bind_param('ii', $teacher_id, $class_id);
    } elseif ($teacher_id > 0) {
        $stmt->bind_param('i', $teacher_id);
    } elseif ($class_id > 0) {
        $stmt->bind_param('i', $class_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    ResponseHelper::success('Schedules fetched', $items);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
