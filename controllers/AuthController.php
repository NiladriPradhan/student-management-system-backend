<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/ResponseHelper.php';
require_once __DIR__ . '/../helpers/JwtHelper.php';

class AuthController
{
    public function login(
        string $email,
        string $password
    ): void {

        // Validate fields
        if (empty($email) || empty($password)) {

            ResponseHelper::error(
                "Email and password are required",
                400
            );
        }

        $user = $this->authenticateUser($email, $password);
        $token = JwtHelper::generateToken($user);

        ResponseHelper::success(
            "Login successful",
            [
                'token' => $token,
                'user' => $this->formatUser($user)
            ]
        );
    }

    public function register(
        string $username,
        string $email,
        string $password,
        string $role
    ): void {

        // Validate fields
        if (
            empty($username) ||
            empty($email) ||
            empty($password) ||
            empty($role)
        ) {

            ResponseHelper::error(
                "All fields are required",
                400
            );
        }

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            ResponseHelper::error(
                "Invalid email format",
                400
            );
        }

        // Database
        $database = new Database();

        $conn = $database->connect();

        // Check duplicate email
        $checkQuery = "SELECT id FROM users WHERE email = ?";

        $checkStmt = $conn->prepare($checkQuery);

        $checkStmt->bind_param("s", $email);

        $checkStmt->execute();

        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {

            ResponseHelper::error(
                "Email already exists",
                409
            );
        }

        // Hash password
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Insert user
        $query = "
        INSERT INTO users
        (
            username,
            email,
            password,
            role
        )
        VALUES (?, ?, ?, ?)
    ";

        $stmt = $conn->prepare($query);

        if (!$stmt) {

            ResponseHelper::error(
                "Query failed",
                500
            );
        }

        $stmt->bind_param(
            "ssss",
            $username,
            $email,
            $hashedPassword,
            $role
        );

        $success = $stmt->execute();

        if (!$success) {

            ResponseHelper::error(
                "Registration failed",
                500
            );
        }

        $userId = $conn->insert_id;

        // If teacher role, create teacher record with user_id
        if ($role === 'teacher') {
            $teacherQuery = "
                INSERT INTO teachers (user_id, name, email)
                VALUES (?, ?, ?)
            ";
            
            $teacherStmt = $conn->prepare($teacherQuery);
            
            if (!$teacherStmt) {
                ResponseHelper::error(
                    "Failed to create teacher record",
                    500
                );
            }
            
            $teacherStmt->bind_param(
                "iss",
                $userId,
                $username,
                $email
            );
            
            $teacherSuccess = $teacherStmt->execute();
            
            if (!$teacherSuccess) {
                ResponseHelper::error(
                    "Teacher record creation failed",
                    500
                );
            }
        }

        // Success response
        ResponseHelper::success(
            "User registered successfully",
            [
                "username" => $username,
                "email" => $email,
                "role" => $role
            ],
            201
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function authenticateUser(
        string $email,
        string $password
    ): array {
        $database = new Database();
        $conn = $database->connect();

        $query = "SELECT * FROM users WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($query);

        if (!$stmt) {
            ResponseHelper::error(
                "Query failed",
                500
            );
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            ResponseHelper::error(
                "User not found",
                404
            );
        }

        $user = $result->fetch_assoc();

        if (!password_verify($password, $user['password'])) {
            ResponseHelper::error(
                "Invalid credentials",
                401
            );
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function formatUser(array $user): array
    {
        return [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
    }
}
