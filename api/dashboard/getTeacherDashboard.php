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
require_once __DIR__ . '/../../helpers/MessageHelper.php';
require_once __DIR__ . '/../../helpers/ResourceHelper.php';
require_once __DIR__ . '/../../config/database.php';

function bindStatementParams($stmt, $types, array $params)
{
    $refs = [];
    foreach ($params as $key => $value) {
        $refs[$key] = &$params[$key];
    }

    $stmt->bind_param($types, ...$refs);
}

function fetchSingleCount($conn, $query, $types = '', array $params = [])
{
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    if ($types !== '') {
        bindStatementParams($stmt, $types, $params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    return intval($row['total'] ?? 0);
}

function columnExists($conn, $tableName, $columnName)
{
    $stmt = $conn->prepare('
        SELECT COUNT(*) AS total
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = ?
            AND COLUMN_NAME = ?
    ');

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('ss', $tableName, $columnName);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    return intval($row['total'] ?? 0) > 0;
}

try {
    $user = RoleMiddleware::authorize(['teacher']);

    $database = new Database();
    $conn = $database->connect();
    MessageHelper::ensureMessagesTable($conn);
    ResourceHelper::ensureResourcesTable($conn);

    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);

    $totalClasses = fetchSingleCount(
        $conn,
        'SELECT COUNT(DISTINCT class_id) AS total FROM teacher_classes WHERE teacher_id = ?',
        'i',
        [$teacherId]
    );

    $totalStudents = fetchSingleCount(
        $conn,
        '
            SELECT COUNT(DISTINCT sc.student_id) AS total
            FROM student_classes sc
            INNER JOIN teacher_classes tc ON tc.class_id = sc.class_id
            WHERE tc.teacher_id = ?
        ',
        'i',
        [$teacherId]
    );

    $todayScheduleCondition = "
        cs.teacher_id = ?
        AND (
            LOWER(cs.day_of_week) = LOWER(DAYNAME(CURDATE()))
            OR (
                cs.day_of_week REGEXP '^[0-9]+$'
                AND CAST(cs.day_of_week AS UNSIGNED) IN (
                    DAYOFWEEK(CURDATE()) - 1,
                    WEEKDAY(CURDATE()) + 1
                )
            )
        )
    ";

    $todaysClasses = fetchSingleCount(
        $conn,
        "SELECT COUNT(*) AS total FROM class_schedules cs WHERE $todayScheduleCondition",
        'i',
        [$teacherId]
    );

    $attendanceDateColumn = columnExists($conn, 'attendance', 'created_at') ? 'DATE(created_at)' : 'attendance_date';
    $attendanceMarkedToday = fetchSingleCount(
        $conn,
        "SELECT COUNT(*) AS total FROM attendance WHERE marked_by = ? AND $attendanceDateColumn = CURDATE()",
        'i',
        [$user->user_id]
    );

    $scheduleStmt = $conn->prepare("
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
        INNER JOIN classes c ON c.id = cs.class_id
        WHERE $todayScheduleCondition
        ORDER BY cs.start_time ASC
    ");

    if (!$scheduleStmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $scheduleStmt->bind_param('i', $teacherId);
    $scheduleStmt->execute();
    $scheduleResult = $scheduleStmt->get_result();
    $todaySchedule = [];
    while ($row = $scheduleResult->fetch_assoc()) {
        $todaySchedule[] = $row;
    }

    $messagesStmt = $conn->prepare('
        SELECT
            m.id,
            m.sender_id,
            m.class_id,
            m.receiver_id,
            m.subject,
            m.message,
            m.created_at,
            t.name AS sender_name,
            c.class_name,
            c.section,
            s.name AS receiver_name,
            CASE WHEN m.receiver_id IS NULL THEN "class" ELSE "direct" END AS message_type
        FROM messages m
        INNER JOIN teachers t ON t.id = m.sender_id
        INNER JOIN classes c ON c.id = m.class_id
        LEFT JOIN students s ON s.id = m.receiver_id
        WHERE m.sender_id = ?
        ORDER BY m.created_at DESC
        LIMIT 5
    ');

    if (!$messagesStmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $messagesStmt->bind_param('i', $teacherId);
    $messagesStmt->execute();
    $messagesResult = $messagesStmt->get_result();
    $recentMessages = [];
    while ($row = $messagesResult->fetch_assoc()) {
        $recentMessages[] = $row;
    }

    $resourcesStmt = $conn->prepare('
        SELECT
            r.id,
            r.teacher_id,
            r.class_id,
            c.class_name,
            c.section,
            r.title,
            r.description,
            r.file_path,
            r.file_name,
            r.file_type,
            r.created_at
        FROM resources r
        LEFT JOIN classes c ON c.id = r.class_id
        WHERE r.teacher_id = ?
        ORDER BY r.created_at DESC
        LIMIT 5
    ');

    if (!$resourcesStmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $resourcesStmt->bind_param('i', $teacherId);
    $resourcesStmt->execute();
    $resourcesResult = $resourcesStmt->get_result();
    $recentResources = [];
    while ($row = $resourcesResult->fetch_assoc()) {
        $recentResources[] = $row;
    }

    ResponseHelper::success('Teacher dashboard fetched', [
        'stats' => [
            'total_classes' => $totalClasses,
            'total_students' => $totalStudents,
            'todays_classes' => $todaysClasses,
            'attendance_marked_today' => $attendanceMarkedToday,
        ],
        'today_schedule' => $todaySchedule,
        'recent_messages' => $recentMessages,
        'recent_resources' => $recentResources,
    ]);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
