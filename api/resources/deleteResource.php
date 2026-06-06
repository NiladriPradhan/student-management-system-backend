<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../../helpers/ResponseHelper.php';
require_once __DIR__ . '/../../helpers/ResourceHelper.php';
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {
    $user = RoleMiddleware::authorize(['teacher']);

    $data = json_decode(file_get_contents('php://input'), true);
    $resourceId = isset($data['id']) ? intval($data['id']) : 0;

    if ($resourceId <= 0) {
        ResponseHelper::error('Resource ID is required', 400);
    }

    $database = new Database();
    $conn = $database->connect();
    ResourceHelper::ensureResourcesTable($conn);
    $teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);

    $select = $conn->prepare('
        SELECT id, file_path
        FROM resources
        WHERE id = ? AND teacher_id = ?
        LIMIT 1
    ');

    if (!$select) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $select->bind_param('ii', $resourceId, $teacherId);
    $select->execute();
    $result = $select->get_result();

    if ($result->num_rows === 0) {
        ResponseHelper::error('Resource not found or access denied', 404);
    }

    $resource = $result->fetch_assoc();

    $delete = $conn->prepare('DELETE FROM resources WHERE id = ? AND teacher_id = ?');

    if (!$delete) {
        ResponseHelper::error('Database error: ' . $conn->error, 500);
    }

    $delete->bind_param('ii', $resourceId, $teacherId);
    $delete->execute();

    if ($delete->affected_rows === 0) {
        ResponseHelper::error('Resource not found or access denied', 404);
    }

    $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $resource['file_path']);
    $absolutePath = realpath(__DIR__ . '/../..') . DIRECTORY_SEPARATOR . $relativePath;

    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }

    ResponseHelper::success('Resource deleted successfully');
} catch (Exception $e) {
    ResponseHelper::error($e->getMessage(), 500);
}
