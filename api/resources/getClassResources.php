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
require_once __DIR__ . '/../../helpers/ResourceHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    RoleMiddleware::authorize(['student', 'teacher', 'admin']);

    $classId = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

    if ($classId <= 0) {
        ResponseHelper::error('Class ID is required', 400);
    }

    $database = new Database();
    $conn = $database->connect();
    ResourceHelper::ensureResourcesTable($conn);

    $stmt = $conn->prepare('
        SELECT
            r.id,
            r.teacher_id,
            r.class_id,
            t.name AS teacher_name,
            c.class_name,
            c.section,
            r.title,
            r.description,
            r.file_path,
            r.file_name,
            r.file_type,
            r.created_at
        FROM resources r
        LEFT JOIN teachers t ON t.id = r.teacher_id
        LEFT JOIN classes c ON c.id = r.class_id
        WHERE r.class_id = ?
        ORDER BY r.created_at DESC
    ');

    if (!$stmt) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $stmt->bind_param('i', $classId);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    ResponseHelper::success('Class resources fetched', $items);
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
