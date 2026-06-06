<?php

require_once __DIR__ . '/ResponseHelper.php';

class TeacherHelper
{
    public static function getTeacherIdByUser($conn, $user)
    {
        $query = "SELECT id FROM teachers WHERE user_id = ? LIMIT 1";
        $stmt = $conn->prepare($query);

        if (!$stmt) {
            ResponseHelper::error("Database error: " . $conn->error, 500);
        }

        $stmt->bind_param("i", $user->user_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            // Fallback to email match for legacy teacher records
            $email = isset($user->email) ? strtolower($user->email) : null;

            if (!$email) {
                ResponseHelper::error("Teacher record not found", 404);
            }

            $emailQuery = "SELECT id FROM teachers WHERE LOWER(email) = ? LIMIT 1";
            $emailStmt = $conn->prepare($emailQuery);

            if (!$emailStmt) {
                ResponseHelper::error("Database error: " . $conn->error, 500);
            }

            $emailStmt->bind_param("s", $email);
            $emailStmt->execute();
            $emailResult = $emailStmt->get_result();

            if ($emailResult->num_rows === 0) {
                ResponseHelper::error("Teacher record not found", 404);
            }

            $row = $emailResult->fetch_assoc();
            return intval($row['id']);
        }

        $row = $result->fetch_assoc();

        return intval($row['id']);
    }
}
