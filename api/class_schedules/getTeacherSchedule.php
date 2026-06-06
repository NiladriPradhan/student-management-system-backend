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
    $user = RoleMiddleware::authorize(['teacher']);

    $database = new Database();
    $conn = $database->connect();

    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);


    $query = "
    SELECT
        cs.id,
        cs.teacher_id,
        cs.class_id,
        c.class_name,
        c.section,
        cs.subject,
        cs.day_of_week,
        cs.start_time,
        cs.end_time,
        cs.room_number
    FROM class_schedules cs
    INNER JOIN classes c
        ON c.id = cs.class_id
    WHERE cs.teacher_id = ?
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

    $stmt->bind_param('i', $teacherId);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    ResponseHelper::success('Teacher schedule fetched', $items);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
