<?php

header('Content-Type: application/json');

require_once __DIR__ . '/config/database.php';

try {
    $database = new Database();
    $conn = $database->connect();

    echo json_encode([
        "teachers" => $conn->query("SELECT * FROM teachers LIMIT 5")->fetch_all(MYSQLI_ASSOC),
        "classes" => $conn->query("SELECT * FROM classes LIMIT 5")->fetch_all(MYSQLI_ASSOC),
        "teacher_classes" => $conn->query("SELECT * FROM teacher_classes LIMIT 5")->fetch_all(MYSQLI_ASSOC),
        "students" => $conn->query("SELECT * FROM students LIMIT 5")->fetch_all(MYSQLI_ASSOC),
        "student_classes" => $conn->query("SELECT * FROM student_classes LIMIT 5")->fetch_all(MYSQLI_ASSOC),
    ], JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
