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
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {

	$user = RoleMiddleware::authorize([
		'admin',
		'teacher'
	]);

	$data = json_decode(file_get_contents("php://input"), true);

	$id = isset($data['id']) ? intval($data['id']) : 0;
	$student_id = isset($data['student_id']) ? intval($data['student_id']) : 0;
	$class_id = isset($data['class_id']) ? intval($data['class_id']) : 0;

	if ($id <= 0 && ($student_id <= 0 || $class_id <= 0)) {
		ResponseHelper::error("Provide id or student_id and class_id", 400);
	}

	$database = new Database();
	$conn = $database->connect();

	// If teacher, ensure access to the class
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

	if ($id > 0) {
		$query = "DELETE FROM student_classes WHERE id = ?";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("i", $id);
	} else {
		$query = "DELETE FROM student_classes WHERE student_id = ? AND class_id = ?";
		$stmt = $conn->prepare($query);
		$stmt->bind_param("ii", $student_id, $class_id);
	}

	$stmt->execute();

	ResponseHelper::success("Student removed from class");

} catch (Exception $e) {
	ResponseHelper::error($e->getMessage(), 500);
}

