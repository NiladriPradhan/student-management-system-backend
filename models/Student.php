<?php

declare(strict_types=1);

/**
 * Student Model
 * Handles all database operations for students table
 */

require_once __DIR__ . '/../config/database.php';

class Student
{
  private \PDO $conn;
  private string $table = 'students';

  public function __construct()
  {
    $this->conn = getDBConnection();
  }

  /**
   * Get all students with filters and pagination
   * 
   * @param array<string, mixed> $filters
   * @param int $limit
   * @param int $offset
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getAll(array $filters = [], int $limit = 10, int $offset = 0): array
  {
    try {
      $sql = "SELECT s.*, c.class_name, c.section 
                    FROM " . $this->table . " s
                    JOIN classes c ON s.class_id = c.id
                    WHERE 1=1";
      $params = [];

      if (isset($filters['class_id'])) {
        $sql .= " AND s.class_id = :class_id";
        $params[':class_id'] = $filters['class_id'];
      }

      if (isset($filters['status'])) {
        $sql .= " AND s.status = :status";
        $params[':status'] = $filters['status'];
      }

      if (isset($filters['search'])) {
        $sql .= " AND (s.name LIKE :search OR s.roll_no LIKE :search OR s.email LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
      }

      $sql .= " ORDER BY s.roll_no ASC LIMIT :limit OFFSET :offset";

      $stmt = $this->conn->prepare($sql);

      // Bind parameters
      foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
      }
      $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);

      $stmt->execute();

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching students: " . $e->getMessage());
    }
  }


  /**
   * Get total count of students with filters
   * 
   * @param array<string, mixed> $filters
   * @return int
   * @throws Exception
   */
  public function getTotalCount(array $filters = []): int
  {
    try {
      $sql = "SELECT COUNT(*) as total FROM " . $this->table . " s WHERE 1=1";
      $params = [];

      if (isset($filters['class_id'])) {
        $sql .= " AND s.class_id = :class_id";
        $params[':class_id'] = $filters['class_id'];
      }

      if (isset($filters['status'])) {
        $sql .= " AND s.status = :status";
        $params[':status'] = $filters['status'];
      }

      if (isset($filters['search'])) {
        $sql .= " AND (s.name LIKE :search OR s.roll_no LIKE :search OR s.email LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      $result = $stmt->fetch(\PDO::FETCH_ASSOC);
      return $result ? (int)$result['total'] : 0; // Ensure int return
    } catch (\PDOException $e) {
      throw new Exception("Error fetching total count: " . $e->getMessage());
    }
  }

  /**
   * Get student by ID
   * 
   * @param int $id
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getById(int $id): array|false
  {
    try {
      $sql = "SELECT s.*, c.class_name, c.section 
                    FROM " . $this->table . " s
                    JOIN classes c ON s.class_id = c.id
                    WHERE s.id = :id";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':id' => $id]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching student: " . $e->getMessage());
    }
  }

  /**
   * Get student by user ID
   * 
   * @param int $user_id
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getByUserId(int $user_id): array|false
  {
    try {
      $sql = "SELECT s.*, c.class_name, c.section 
                    FROM " . $this->table . " s
                    JOIN classes c ON s.class_id = c.id
                    WHERE s.user_id = :user_id";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':user_id' => $user_id]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching student: " . $e->getMessage());
    }
  }

  /**
   * Get student by roll number
   * 
   * @param string $roll_no
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getByRollNo(string $roll_no): array|false
  {
    try {
      $sql = "SELECT s.*, c.class_name, c.section 
                    FROM " . $this->table . " s
                    JOIN classes c ON s.class_id = c.id
                    WHERE s.roll_no = :roll_no";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':roll_no' => $roll_no]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching student: " . $e->getMessage());
    }
  }

  /**
   * Get students by class
   * 
   * @param int $class_id
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getByClass(int $class_id): array
  {
    try {
      $sql = "SELECT s.*, c.class_name, c.section 
                    FROM " . $this->table . " s
                    JOIN classes c ON s.class_id = c.id
                    WHERE s.class_id = :class_id AND s.status = 'active'
                    ORDER BY s.roll_no ASC";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':class_id' => $class_id]);

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching students by class: " . $e->getMessage());
    }
  }

  /**
   * Get students by course
   * 
   * @param string $course
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getByCourse(string $course): array
  {
    try {
      $sql = "SELECT s.*, c.class_name, c.section 
                    FROM " . $this->table . " s
                    JOIN classes c ON s.class_id = c.id
                    WHERE c.class_name LIKE :course AND s.status = 'active'
                    ORDER BY s.roll_no";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':course' => '%' . $course . '%']);

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching students by course: " . $e->getMessage());
    }
  }
  /**
   * Create new student
   * 
   * @param array<string, mixed> $data
   * @return int|false
   * @throws Exception
   */
  public function create(array $data): int|false
  {
    try {
      // Start transaction
      $this->conn->beginTransaction();

      // Validate required fields
      $requiredFields = ['username', 'email', 'password', 'roll_no', 'name', 'class_id'];
      foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
          throw new Exception("Missing required field: {$field}");
        }
      }

      // Check if email already exists
      $checkSql = "SELECT id FROM users WHERE email = :email";
      $checkStmt = $this->conn->prepare($checkSql);
      $checkStmt->execute([':email' => $data['email']]);
      if ($checkStmt->fetch()) {
        throw new Exception("Email already exists");
      }

      // Check if username already exists
      $checkSql = "SELECT id FROM users WHERE username = :username";
      $checkStmt = $this->conn->prepare($checkSql);
      $checkStmt->execute([':username' => $data['username']]);
      if ($checkStmt->fetch()) {
        throw new Exception("Username already exists");
      }

      // Check if roll number already exists
      $checkSql = "SELECT id FROM " . $this->table . " WHERE roll_no = :roll_no";
      $checkStmt = $this->conn->prepare($checkSql);
      $checkStmt->execute([':roll_no' => $data['roll_no']]);
      if ($checkStmt->fetch()) {
        throw new Exception("Roll number already exists");
      }

      // First create user account
      $userSql = "INSERT INTO users (username, email, password, role, status, created_at) 
                    VALUES (:username, :email, :password, 'student', :status, NOW())";

      $userStmt = $this->conn->prepare($userSql);
      $userStmt->execute([
        ':username' => $data['username'],
        ':email' => $data['email'],
        ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
        ':status' => $data['user_status'] ?? 'active'
      ]);

      $userId = $this->conn->lastInsertId();
      $userId = $userId ? (int)$userId : false;

      if (!$userId) {
        throw new Exception("Failed to create user account");
      }

      // Then create student profile
      $studentSql = "INSERT INTO " . $this->table . " 
                      (user_id, roll_no, name, class_id, phone, address, 
                       parent_name, parent_phone, date_of_birth, gender, 
                       admission_date, status, created_at) 
                      VALUES (:user_id, :roll_no, :name, :class_id, :phone, :address, 
                              :parent_name, :parent_phone, :date_of_birth, :gender, 
                              :admission_date, :status, NOW())";

      $studentStmt = $this->conn->prepare($studentSql);
      $studentStmt->execute([
        ':user_id' => $userId,
        ':roll_no' => $data['roll_no'],
        ':name' => $data['name'],
        ':class_id' => $data['class_id'],
        ':phone' => $data['phone'] ?? null,
        ':address' => $data['address'] ?? null,
        ':parent_name' => $data['parent_name'] ?? null,
        ':parent_phone' => $data['parent_phone'] ?? null,
        ':date_of_birth' => $data['date_of_birth'] ?? null,
        ':gender' => $data['gender'] ?? null,
        ':admission_date' => $data['admission_date'] ?? date('Y-m-d'),
        ':status' => $data['status'] ?? 'active'
      ]);

      $studentId = $this->conn->lastInsertId();
      $studentId = $studentId ? (int)$studentId : false;

      if (!$studentId) {
        throw new Exception("Failed to create student profile");
      }

      $this->conn->commit();
      return $studentId;
    } catch (\PDOException $e) {
      $this->conn->rollBack();
      throw new Exception("Error creating student: " . $e->getMessage());
    } catch (Exception $e) {
      $this->conn->rollBack();
      throw new Exception($e->getMessage());
    }
  }

  /**
   * Update student
   * 
   * @param int $id
   * @param array<string, mixed> $data
   * @return bool
   * @throws Exception
   */
  public function update(int $id, array $data): bool
  {
    try {
      // Check if student exists
      $student = $this->getById($id);
      if (!$student) {
        throw new Exception("Student not found");
      }

      $fields = [];
      $params = [':id' => $id];

      $allowedFields = [
        'name',
        'class_id',
        'phone',
        'address',
        'parent_name',
        'parent_phone',
        'date_of_birth',
        'gender',
        'status'
      ];

      foreach ($allowedFields as $field) {
        if (array_key_exists($field, $data)) {
          $fields[] = "$field = :$field";
          $params[":$field"] = $data[$field];
        }
      }

      if (isset($data['roll_no'])) {
        $fields[] = "roll_no = :roll_no";
        $params[':roll_no'] = $data['roll_no'];
      }

      if (empty($fields)) {
        return false;
      }

      $fields[] = "updated_at = NOW()";
      $sql = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";

      $stmt = $this->conn->prepare($sql);
      $result = $stmt->execute($params);

      // Update user email if provided
      if (isset($data['email']) && !empty($data['email'])) {
        $userSql = "UPDATE users SET email = :email WHERE id = :user_id";
        $userStmt = $this->conn->prepare($userSql);
        $userStmt->execute([
          ':email' => $data['email'],
          ':user_id' => $student['user_id']
        ]);
      }

      // Update user password if provided
      if (isset($data['password']) && !empty($data['password'])) {
        $userSql = "UPDATE users SET password = :password WHERE id = :user_id";
        $userStmt = $this->conn->prepare($userSql);
        $userStmt->execute([
          ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
          ':user_id' => $student['user_id']
        ]);
      }

      // Update user status if provided
      if (isset($data['user_status']) && !empty($data['user_status'])) {
        $userSql = "UPDATE users SET status = :status WHERE id = :user_id";
        $userStmt = $this->conn->prepare($userSql);
        $userStmt->execute([
          ':status' => $data['user_status'],
          ':user_id' => $student['user_id']
        ]);
      }

      return $result;
    } catch (\PDOException $e) {
      throw new Exception("Error updating student: " . $e->getMessage());
    }
  }

  /**
   * Delete student (soft delete - set inactive)
   * 
   * @param int $id
   * @return bool
   * @throws Exception
   */
  public function delete(int $id): bool
  {
    try {
      $student = $this->getById($id);
      if (!$student) {
        return false;
      }

      $this->conn->beginTransaction();

      // Soft delete student profile
      $studentSql = "UPDATE " . $this->table . " SET status = 'inactive', updated_at = NOW() WHERE id = :id";
      $studentStmt = $this->conn->prepare($studentSql);
      $studentStmt->execute([':id' => $id]);

      // Set user account to inactive
      $userSql = "UPDATE users SET status = 'inactive', updated_at = NOW() WHERE id = :user_id";
      $userStmt = $this->conn->prepare($userSql);
      $userStmt->execute([':user_id' => $student['user_id']]);

      $this->conn->commit();
      return true;
    } catch (\PDOException $e) {
      $this->conn->rollBack();
      throw new Exception("Error deleting student: " . $e->getMessage());
    }
  }

  /**
   * Hard delete student (permanently)
   * 
   * @param int $id
   * @return bool
   * @throws Exception
   */
  public function hardDelete(int $id): bool
  {
    try {
      $student = $this->getById($id);
      if (!$student) {
        return false;
      }

      $this->conn->beginTransaction();

      // Delete student profile
      $studentSql = "DELETE FROM " . $this->table . " WHERE id = :id";
      $studentStmt = $this->conn->prepare($studentSql);
      $studentStmt->execute([':id' => $id]);

      // Delete user account
      $userSql = "DELETE FROM users WHERE id = :user_id";
      $userStmt = $this->conn->prepare($userSql);
      $userStmt->execute([':user_id' => $student['user_id']]);

      $this->conn->commit();
      return true;
    } catch (\PDOException $e) {
      $this->conn->rollBack();
      throw new Exception("Error hard deleting student: " . $e->getMessage());
    }
  }

  /**
   * Search students with pagination
   * 
   * @param string $keyword
   * @param int $limit
   * @param int $offset
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function search(string $keyword, int $limit = 10, int $offset = 0): array
  {
    try {
      $sql = "SELECT s.*, c.class_name, c.section 
                    FROM " . $this->table . " s
                    JOIN classes c ON s.class_id = c.id
                    WHERE s.name LIKE :keyword 
                       OR s.roll_no LIKE :keyword 
                       OR s.email LIKE :keyword
                       OR s.parent_name LIKE :keyword
                    ORDER BY s.name
                    LIMIT :limit OFFSET :offset";

      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(':keyword', '%' . $keyword . '%');
      $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
      $stmt->execute();

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error searching students: " . $e->getMessage());
    }
  }


  /**
   * Get search count
   * 
   * @param string $keyword
   * @return int
   * @throws Exception
   */
  public function getSearchCount(string $keyword): int
  {
    try {
      $sql = "SELECT COUNT(*) as total 
                FROM " . $this->table . " 
                WHERE name LIKE :keyword 
                   OR roll_no LIKE :keyword 
                   OR email LIKE :keyword
                   OR parent_name LIKE :keyword";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':keyword' => '%' . $keyword . '%']);

      $result = $stmt->fetch(\PDO::FETCH_ASSOC);
      return $result ? (int)$result['total'] : 0; // Ensure int return
    } catch (\PDOException $e) {
      throw new Exception("Error fetching search count: " . $e->getMessage());
    }
  }

  /**
   * Get student statistics
   * 
   * @return array<string, mixed>
   * @throws Exception
   */
  public function getStats(): array
  {
    try {
      $sql = "SELECT 
                        COUNT(*) as total_students,
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_students,
                        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_students,
                        COUNT(DISTINCT class_id) as total_classes
                    FROM " . $this->table;

      $stmt = $this->conn->prepare($sql);
      $stmt->execute();

      $result = $stmt->fetch(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [
        'total_students' => 0,
        'active_students' => 0,
        'inactive_students' => 0,
        'total_classes' => 0
      ];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching student stats: " . $e->getMessage());
    }
  }

  /**
   * Get active students count
   * 
   * @return int
   * @throws Exception
   */
  public function getActiveCount(): int
  {
    try {
      $sql = "SELECT COUNT(*) FROM " . $this->table . " WHERE status = 'active'";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute();

      return (int)$stmt->fetchColumn();
    } catch (\PDOException $e) {
      throw new Exception("Error fetching active students count: " . $e->getMessage());
    }
  }

  /**
   * Update student status
   * 
   * @param int $id
   * @param string $status
   * @return bool
   * @throws Exception
   */
  public function updateStatus(int $id, string $status): bool
  {
    try {
      $validStatuses = ['active', 'inactive'];
      if (!in_array($status, $validStatuses)) {
        throw new Exception("Invalid status. Must be: active, inactive");
      }

      $sql = "UPDATE " . $this->table . " SET status = :status, updated_at = NOW() WHERE id = :id";
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([
        ':id' => $id,
        ':status' => $status
      ]);
    } catch (\PDOException $e) {
      throw new Exception("Error updating student status: " . $e->getMessage());
    }
  }

  /**
   * Get students by parent phone
   * 
   * @param string $parent_phone
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getByParentPhone(string $parent_phone): array
  {
    try {
      $sql = "SELECT s.*, c.class_name, c.section 
                    FROM " . $this->table . " s
                    JOIN classes c ON s.class_id = c.id
                    WHERE s.parent_phone = :parent_phone AND s.status = 'active'
                    ORDER BY s.name";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':parent_phone' => $parent_phone]);

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching students by parent: " . $e->getMessage());
    }
  }
}
