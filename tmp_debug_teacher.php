<?php
$conn = new mysqli('localhost', 'root', '', 'student_management_system');
if ($conn->connect_error) {
    echo 'DB connect fail: ' . $conn->connect_error . "\n";
    exit(1);
}
$result = $conn->query('SELECT id, user_id, email FROM teachers LIMIT 20');
while ($row = $result->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
$result = $conn->query('SELECT * FROM teacher_classes LIMIT 20');
while ($row = $result->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
$conn->close();
