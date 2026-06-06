<?php

require_once __DIR__ . '/ResponseHelper.php';

class MessageHelper
{
    public static function ensureMessagesTable($conn)
    {
        $query = "
            CREATE TABLE IF NOT EXISTS messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                sender_id INT NOT NULL,
                class_id INT NOT NULL,
                receiver_id INT NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_messages_sender_id (sender_id),
                INDEX idx_messages_class_id (class_id),
                INDEX idx_messages_receiver_id (receiver_id),
                INDEX idx_messages_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";

        if (!$conn->query($query)) {
            ResponseHelper::error('Failed to prepare messages table: ' . $conn->error, 500);
        }

        self::ensureColumn($conn, 'sender_id', 'INT NOT NULL');
        self::ensureColumn($conn, 'class_id', 'INT NOT NULL');
        self::ensureColumn($conn, 'receiver_id', 'INT NULL');
        self::ensureColumn($conn, 'subject', 'VARCHAR(255) NOT NULL DEFAULT ""');
        self::ensureColumn($conn, 'message', 'TEXT NOT NULL');
        self::ensureColumn($conn, 'created_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
        self::ensureIndex($conn, 'idx_messages_sender_id', 'sender_id');
        self::ensureIndex($conn, 'idx_messages_class_id', 'class_id');
        self::ensureIndex($conn, 'idx_messages_receiver_id', 'receiver_id');
        self::ensureIndex($conn, 'idx_messages_created_at', 'created_at');
    }

    private static function ensureColumn($conn, string $columnName, string $definition)
    {
        $stmt = $conn->prepare('
            SELECT 1
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = "messages"
                AND COLUMN_NAME = ?
            LIMIT 1
        ');

        if (!$stmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $stmt->bind_param('s', $columnName);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            return;
        }

        $allowedColumns = [
            'sender_id',
            'class_id',
            'receiver_id',
            'subject',
            'message',
            'created_at',
        ];

        if (!in_array($columnName, $allowedColumns, true)) {
            ResponseHelper::error('Invalid messages table column', 500);
        }

        $query = 'ALTER TABLE messages ADD COLUMN ' . $columnName . ' ' . $definition;

        if (!$conn->query($query)) {
            ResponseHelper::error('Failed to update messages table: ' . $conn->error, 500);
        }
    }

    private static function ensureIndex($conn, string $indexName, string $columnName)
    {
        $stmt = $conn->prepare('
            SELECT 1
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = "messages"
                AND INDEX_NAME = ?
            LIMIT 1
        ');

        if (!$stmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $stmt->bind_param('s', $indexName);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            return;
        }

        $allowedIndexes = [
            'idx_messages_sender_id' => 'sender_id',
            'idx_messages_class_id' => 'class_id',
            'idx_messages_receiver_id' => 'receiver_id',
            'idx_messages_created_at' => 'created_at',
        ];

        if (!isset($allowedIndexes[$indexName]) || $allowedIndexes[$indexName] !== $columnName) {
            ResponseHelper::error('Invalid messages table index', 500);
        }

        $query = 'ALTER TABLE messages ADD INDEX ' . $indexName . ' (' . $columnName . ')';

        if (!$conn->query($query)) {
            ResponseHelper::error('Failed to index messages table: ' . $conn->error, 500);
        }
    }

    public static function teacherCanAccessClass($conn, int $teacherId, int $classId): bool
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

    public static function studentBelongsToClass($conn, int $studentId, int $classId): bool
    {
        $stmt = $conn->prepare('
            SELECT 1
            FROM student_classes
            WHERE student_id = ? AND class_id = ?
            LIMIT 1
        ');

        if (!$stmt) {
            ResponseHelper::error('Database error: ' . $conn->error, 500);
        }

        $stmt->bind_param('ii', $studentId, $classId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }
}
