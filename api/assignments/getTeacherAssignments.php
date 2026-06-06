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
require_once __DIR__ . '/../../helpers/AssignmentHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['teacher']);
    $assignmentId = isset($_GET['assignment_id']) ? intval($_GET['assignment_id']) : 0;

    $database = new Database();
    $conn = $database->connect();
    AssignmentHelper::ensureAssignmentTables($conn);
    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);

    if ($assignmentId > 0) {
        $assignment = AssignmentHelper::getTeacherAssignment($conn, $teacherId, $assignmentId);

        $submissionsStmt = $conn->prepare('
            SELECT
                s.id,
                s.assignment_id,
                s.student_id,
                st.name AS student_name,
                st.email AS student_email,
                s.file_path,
                s.remarks,
                s.submitted_at,
                s.status
            FROM student_classes sc
            INNER JOIN students st ON st.id = sc.student_id
            INNER JOIN assignments a ON a.class_id = sc.class_id
            LEFT JOIN assignment_submissions s
                ON s.assignment_id = a.id AND s.student_id = st.id
            WHERE a.id = ? AND a.teacher_id = ?
            ORDER BY st.name ASC
        ');

        if (!$submissionsStmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $submissionsStmt->bind_param('ii', $assignmentId, $teacherId);
        $submissionsStmt->execute();
        $result = $submissionsStmt->get_result();
        $submissions = [];

        while ($row = $result->fetch_assoc()) {
            $submissions[] = [
                'id' => $row['id'] === null ? null : intval($row['id']),
                'assignment_id' => intval($assignmentId),
                'student_id' => intval($row['student_id']),
                'student_name' => $row['student_name'],
                'student_email' => $row['student_email'],
                'file_path' => $row['file_path'],
                'remarks' => $row['remarks'],
                'submitted_at' => $row['submitted_at'],
                'status' => $row['status'] ?? 'pending',
            ];
        }

        ResponseHelper::success('Assignment submissions fetched', [
            'assignment' => $assignment,
            'submissions' => $submissions,
        ]);
    }

    $stmt = $conn->prepare('
        SELECT
            a.id,
            a.teacher_id,
            a.class_id,
            a.title,
            a.description,
            a.due_date,
            a.created_at,
            c.class_name,
            c.section,
            (SELECT COUNT(*) FROM student_classes sc WHERE sc.class_id = a.class_id) AS total_students,
            (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS submissions_count
        FROM assignments a
        INNER JOIN classes c ON c.id = a.class_id
        WHERE a.teacher_id = ?
        ORDER BY a.due_date ASC, a.created_at DESC
    ');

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

    ResponseHelper::success('Teacher assignments fetched', $items);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
