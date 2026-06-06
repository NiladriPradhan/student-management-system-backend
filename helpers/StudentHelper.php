<?php

require_once __DIR__ . '/ResponseHelper.php';

class StudentHelper
{
    public static function getStudentIdByUser($conn, $user)
    {
        if (isset($user->user_id)) {
            $userId = intval($user->user_id);
            $userStmt = $conn->prepare('
                SELECT id
                FROM students
                WHERE user_id = ?
                LIMIT 1
            ');

            if (!$userStmt) {
                ResponseHelper::error('Database error: ' . $conn->error, 500);
            }

            $userStmt->bind_param('i', $userId);
            $userStmt->execute();
            $userResult = $userStmt->get_result();

            if ($userResult->num_rows > 0) {
                $row = $userResult->fetch_assoc();
                return intval($row['id']);
            }
        }

        $email = isset($user->email) ? strtolower($user->email) : null;

        if (!$email) {
            ResponseHelper::error('Student record not found', 404);
        }

        $stmt = $conn->prepare('
            SELECT id
            FROM students
            WHERE LOWER(email) = ?
            LIMIT 1
        ');

        if (!$stmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            ResponseHelper::error('Student record not found', 404);
        }

        $row = $result->fetch_assoc();

        return intval($row['id']);
    }
}
