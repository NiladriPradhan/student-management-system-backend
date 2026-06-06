<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, OPTIONS');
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

    RoleMiddleware::authorize(['admin']);

    $data = json_decode(file_get_contents("php://input"), true);

    $id = $data['id'];

    $database = new Database();
    $conn = $database->connect();

    $query = "
        UPDATE teachers
        SET
            name = ?,
            email = ?,
            phone = ?,
            subject = ?,
            employment_type = ?,
            gender = ?,
            date_of_birth = ?,
            address = ?,
            profile_image = ?
        WHERE id = ?
    ";

    $stmt = $conn->prepare($query);

    $stmt->bind_param(
        "sssssssssi",
        $data['name'],
        $data['email'],
        $data['phone'],
        $data['subject'],
        $data['employment_type'],
        $data['gender'],
        $data['date_of_birth'],
        $data['address'],
        $data['profile_image'],
        $id
    );

    $stmt->execute();

    ResponseHelper::success(
        "Teacher updated successfully"
    );

} catch (Exception $e) {

    ResponseHelper::error(
        $e->getMessage(),
        500
    );
}