<?php

require_once __DIR__ . '/ResponseHelper.php';

class AssignmentHelper
{
    public static function ensureAssignmentTables($conn)
    {
        $assignmentsQuery = '
            CREATE TABLE IF NOT EXISTS assignments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                teacher_id INT NOT NULL,
                class_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT NULL,
                due_date DATE NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_assignments_teacher_id (teacher_id),
                INDEX idx_assignments_class_id (class_id),
                INDEX idx_assignments_due_date (due_date)
            )
        ';

        if (!$conn->query($assignmentsQuery)) {
            ResponseHelper::error('Failed to prepare assignments table: ' . $conn->error, 500);
        }

        $submissionsQuery = '
            CREATE TABLE IF NOT EXISTS assignment_submissions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                assignment_id INT NOT NULL,
                student_id INT NOT NULL,
                file_path VARCHAR(500) NOT NULL,
                remarks TEXT NULL,
                submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                status VARCHAR(50) NOT NULL DEFAULT "submitted",
                UNIQUE KEY uq_assignment_student (assignment_id, student_id),
                INDEX idx_submissions_assignment_id (assignment_id),
                INDEX idx_submissions_student_id (student_id),
                INDEX idx_submissions_status (status)
            )
        ';

        if (!$conn->query($submissionsQuery)) {
            ResponseHelper::error('Failed to prepare assignment submissions table: ' . $conn->error, 500);
        }
    }

    public static function teacherCanAccessClass($conn, $teacherId, $classId)
    {
        $stmt = $conn->prepare('
            SELECT 1
            FROM teacher_classes
            WHERE teacher_id = ? AND class_id = ?
            LIMIT 1
        ');

        if (!$stmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $stmt->bind_param('ii', $teacherId, $classId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public static function studentCanAccessAssignment($conn, $studentId, $assignmentId)
    {
        $stmt = $conn->prepare('
            SELECT a.id
            FROM assignments a
            INNER JOIN student_classes sc ON sc.class_id = a.class_id
            WHERE a.id = ? AND sc.student_id = ?
            LIMIT 1
        ');

        if (!$stmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $stmt->bind_param('ii', $assignmentId, $studentId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public static function getTeacherAssignment($conn, $teacherId, $assignmentId)
    {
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
                (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id = a.id) AS submissions_count
            FROM assignments a
            INNER JOIN classes c ON c.id = a.class_id
            WHERE a.id = ? AND a.teacher_id = ?
            LIMIT 1
        ');

        if (!$stmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $stmt->bind_param('ii', $assignmentId, $teacherId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            ResponseHelper::error('Assignment not found', 404);
        }

        return $result->fetch_assoc();
    }
}
