<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
	http_response_code(200);
	exit;
}

require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../../helpers/ResponseHelper.php';
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {

	$user = RoleMiddleware::authorize([
		'admin',
		'teacher'
	]);

	$data = json_decode(file_get_contents("php://input"), true);

	$student_id = intval($data['student_id'] ?? 0);
	$class_id = intval($data['class_id'] ?? 0);

	if ($student_id <= 0 || $class_id <= 0) {
		ResponseHelper::error("student_id and class_id are required", 400);
	}

	$database = new Database();
	$conn = $database->connect();

	// If teacher, ensure teacher is assigned to class
	if ($user->role === 'teacher') {
		$teacherId = TeacherHelper::getTeacherIdByUser($conn, $user);
		$checkTeacher = $conn->prepare("SELECT id FROM teacher_classes WHERE teacher_id = ? AND class_id = ?");
		$checkTeacher->bind_param("ii", $teacherId, $class_id);
		$checkTeacher->execute();
		$res = $checkTeacher->get_result();
		if ($res->num_rows === 0) {
			ResponseHelper::error("Access denied for this class", 403);
		}
	}

	// Prevent duplicate student assignment
	$checkQuery = "SELECT id FROM student_classes WHERE student_id = ? AND class_id = ?";
	$checkStmt = $conn->prepare($checkQuery);
	$checkStmt->bind_param("ii", $student_id, $class_id);
	$checkStmt->execute();
	$existing = $checkStmt->get_result();

	if ($existing->num_rows > 0) {
		ResponseHelper::error("Student already assigned to this class", 409);
	}

	$query = "INSERT INTO student_classes (student_id, class_id, created_at) VALUES (?, ?, ?)";
	$stmt = $conn->prepare($query);
	$now = date('Y-m-d H:i:s');
	$stmt->bind_param("iis", $student_id, $class_id, $now);
	$stmt->execute();

	ResponseHelper::success("Student assigned to class", ['id' => $conn->insert_id], 201);

} catch (Exception $e) {
	ResponseHelper::error($e->getMessage(), 500);
}

