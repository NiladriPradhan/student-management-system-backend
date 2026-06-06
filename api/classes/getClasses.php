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

    $database = new Database();
    $conn = $database->connect();

    // If teacher, return only assigned classes
    if ($user->role === 'teacher') {
        $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);

        $query = "
            SELECT c.*
            FROM classes c
            INNER JOIN teacher_classes tc ON tc.class_id = c.id
            WHERE tc.teacher_id = ?
        ";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        $result = $stmt->get_result();
        $classes = [];
        while ($row = $result->fetch_assoc()) {
            $classes[] = $row;
        }

        ResponseHelper::success("Classes fetched", $classes);
    }

    // Admin: optional teacher_id filter
    $teacherId = isset($_GET['teacher_id']) ? intval($_GET['teacher_id']) : null;

    if ($teacherId) {
        $query = "
            SELECT c.*
            FROM classes c
            INNER JOIN teacher_classes tc ON tc.class_id = c.id
            WHERE tc.teacher_id = ?
        ";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $teacherId);
    } else {
        $query = "SELECT * FROM classes";
        $stmt = $conn->prepare($query);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $classes = [];
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row;
    }

    ResponseHelper::success("Classes fetched", $classes);

} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
