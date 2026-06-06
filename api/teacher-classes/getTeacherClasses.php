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

    $user = RoleMiddleware::authorize([
        'admin',
        'teacher'
    ]);

    $database = new Database();
    $conn = $database->connect();

    // Debug: Log user object
    error_log("DEBUG: Logged user: " . json_encode($user));

    if ($user->role === 'teacher') {
        // Try to find teacher record by user_id first (new way)
        $teacherQuery = "SELECT id FROM teachers WHERE user_id = ? LIMIT 1";
        $teacherStmt = $conn->prepare($teacherQuery);
        $teacherStmt->bind_param("i", $user->user_id);
        $teacherStmt->execute();
        $teacherResult = $teacherStmt->get_result();

        $teacherId = null;

        if ($teacherResult->num_rows > 0) {
            $teacherRow = $teacherResult->fetch_assoc();
            $teacherId = $teacherRow['id'];
            error_log("DEBUG: Found teacher by user_id. users.user_id=" . $user->user_id . " → teachers.id=" . $teacherId);
        } else {
            // Fallback: match by email (for legacy teachers without user_id)
            error_log("DEBUG: No teacher found by user_id. Trying email fallback: " . $user->email);
            $emailQuery = "SELECT id FROM teachers WHERE email = ? LIMIT 1";
            $emailStmt = $conn->prepare($emailQuery);
            $emailStmt->bind_param("s", $user->email);
            $emailStmt->execute();
            $emailResult = $emailStmt->get_result();

            if ($emailResult->num_rows > 0) {
                $emailRow = $emailResult->fetch_assoc();
                $teacherId = $emailRow['id'];
                error_log("DEBUG: Found teacher by email. teachers.id=" . $teacherId);
            }
        }

        if ($teacherId === null) {
            error_log("DEBUG: No teacher record found for user_id: " . $user->user_id . " or email: " . $user->email);
            ResponseHelper::error("Teacher record not found. Please contact administration.", 404);
        }

        $query = "
            SELECT 
                tc.*,
                c.class_name,
                c.section,
                (SELECT COUNT(DISTINCT student_id) FROM student_classes WHERE class_id = tc.class_id) as total_students
            FROM teacher_classes tc
            INNER JOIN classes c ON c.id = tc.class_id
            WHERE tc.teacher_id = ?
        ";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $teacherId);
    } else {
        // Admin: optional teacher_id filter
        $teacherId = isset($_GET['teacher_id']) ? intval($_GET['teacher_id']) : null;
        if ($teacherId) {
            $query = "
                SELECT 
                    tc.*,
                    c.class_name,
                    c.section,
                    (SELECT COUNT(DISTINCT student_id) FROM student_classes WHERE class_id = tc.class_id) as total_students
                FROM teacher_classes tc
                INNER JOIN classes c ON c.id = tc.class_id
                WHERE tc.teacher_id = ?
            ";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $teacherId);
        } else {
            $query = "
                SELECT 
                    tc.*,
                    c.class_name,
                    c.section,
                    (SELECT COUNT(DISTINCT student_id) FROM student_classes WHERE class_id = tc.class_id) as total_students
                FROM teacher_classes tc
                INNER JOIN classes c ON c.id = tc.class_id
            ";
            $stmt = $conn->prepare($query);
        }
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    error_log("DEBUG: Query executed. Result count: " . $result->num_rows . " rows");
    error_log("DEBUG: Final data being returned: " . json_encode($items));

    ResponseHelper::success("Teacher classes fetched", $items);
} catch (Exception $e) {
    error_log("DEBUG: Exception caught: " . $e->getMessage());
    ResponseHelper::error($e->getMessage(), 500);
}
