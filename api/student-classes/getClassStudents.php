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
require_once __DIR__ . '/../../helpers/TeacherHelper.php';
require_once __DIR__ . '/../../config/database.php';

try {

	$user = RoleMiddleware::authorize([
		'admin',
		'teacher'
	]);

	$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

	if ($class_id <= 0) {
		ResponseHelper::error("class_id is required", 400);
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

	$query = "
		SELECT DISTINCT
			s.id,
			s.name,
			s.email,
			s.phone,
			c.class_name,
			c.section
		FROM students s
		INNER JOIN student_classes sc ON sc.student_id = s.id
		INNER JOIN classes c ON c.id = sc.class_id
		WHERE sc.class_id = ?
		ORDER BY s.name ASC
	";

	$stmt = $conn->prepare($query);

	if (!$stmt) {
		ResponseHelper::error("Database error: " . $conn->error, 500);
	}

	$stmt->bind_param("i", $class_id);

	if (!$stmt->execute()) {
		ResponseHelper::error("Query execution failed", 500);
	}

	$result = $stmt->get_result();

	$students = [];
	while ($row = $result->fetch_assoc()) {
		$students[] = $row;
	}

	ResponseHelper::success("Class students fetched", $students);

} catch (Exception $e) {
	ResponseHelper::error($e->getMessage(), 500);
}

