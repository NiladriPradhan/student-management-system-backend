<?php

require_once __DIR__ . '/ResponseHelper.php';

class ResourceHelper
{
    public static function ensureResourcesTable($conn)
    {
        $query = "
            CREATE TABLE IF NOT EXISTS resources (
                id INT AUTO_INCREMENT PRIMARY KEY,
                teacher_id INT NOT NULL,
                class_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT NULL,
                file_path VARCHAR(500) NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                file_type VARCHAR(100) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_resources_teacher_id (teacher_id),
                INDEX idx_resources_class_id (class_id),
                INDEX idx_resources_created_at (created_at)
            )
        ";

        if (!$conn->query($query)) {
            ResponseHelper::error('Failed to prepare resources table: ' . $conn->error, 500);
        }
    }
}
