<?php

require_once __DIR__ . '/../config/db.php';

class Teacher
{
  private \PDO $conn;
  private string $table = 'teachers';

  public function __construct()
  {
    $this->conn = getDBConnection();
  }

  /**
   * Get all teachers with filters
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
      $sql = "SELECT t.*, u.email, u.role 
                    FROM " . $this->table . " t
                    JOIN users u ON t.user_id = u.id
                    WHERE 1=1";
      $params = [];

      if (isset($filters['department'])) {
        $sql .= " AND t.department = :department";
        $params[':department'] = $filters['department'];
      }

      if (isset($filters['status'])) {
        $sql .= " AND t.status = :status";
        $params[':status'] = $filters['status'];
      }

      if (isset($filters['search'])) {
        $sql .= " AND (t.name LIKE :search OR t.employee_id LIKE :search OR u.email LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
      }

      $sql .= " ORDER BY t.name ASC LIMIT :limit OFFSET :offset";

      $stmt = $this->conn->prepare($sql);

      foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
      }
      $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);

      $stmt->execute();

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching teachers: " . $e->getMessage());
    }
  }

  /**
   * Get total count of teachers with filters
   * 
   * @param array<string, mixed> $filters
   * @return int
   * @throws Exception
   */
  public function getTotalCount(array $filters = []): int
  {
    try {
      $sql = "SELECT COUNT(*) as total FROM " . $this->table . " t WHERE 1=1";
      $params = [];

      if (isset($filters['department'])) {
        $sql .= " AND t.department = :department";
        $params[':department'] = $filters['department'];
      }

      if (isset($filters['status'])) {
        $sql .= " AND t.status = :status";
        $params[':status'] = $filters['status'];
      }

      if (isset($filters['search'])) {
        $sql .= " AND (t.name LIKE :search OR t.employee_id LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      $result = $stmt->fetch(\PDO::FETCH_ASSOC);
      return $result ? (int)$result['total'] : 0;
    } catch (\PDOException $e) {
      throw new Exception("Error fetching total count: " . $e->getMessage());
    }
  }

  /**
   * Get teacher by ID
   * 
   * @param int $id
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getById(int $id): array|false
  {
    try {
      $sql = "SELECT t.*, u.email, u.role, u.created_at as user_created_at 
                    FROM " . $this->table . " t
                    JOIN users u ON t.user_id = u.id
                    WHERE t.id = :id";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':id' => $id]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching teacher: " . $e->getMessage());
    }
  }

  /**
   * Get teacher by user ID
   * 
   * @param int $user_id
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getByUserId(int $user_id): array|false
  {
    try {
      $sql = "SELECT t.*, u.email, u.role 
                    FROM " . $this->table . " t
                    JOIN users u ON t.user_id = u.id
                    WHERE t.user_id = :user_id";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':user_id' => $user_id]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching teacher: " . $e->getMessage());
    }
  }

  /**
   * Get teacher by employee ID
   * 
   * @param string $employee_id
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getByEmployeeId(string $employee_id): array|false
  {
    try {
      $sql = "SELECT * FROM " . $this->table . " WHERE employee_id = :employee_id";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':employee_id' => $employee_id]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching teacher: " . $e->getMessage());
    }
  }

  /**
   * Get teachers by department
   * 
   * @param string $department
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getByDepartment(string $department): array
  {
    try {
      $sql = "SELECT t.*, u.email 
                    FROM " . $this->table . " t
                    JOIN users u ON t.user_id = u.id
                    WHERE t.department = :department AND t.status = 'active'
                    ORDER BY t.name";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':department' => $department]);

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching teachers by department: " . $e->getMessage());
    }
  }

  /**
   * Get classes taught by teacher
   * 
   * @param int $teacher_id
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getTeacherClasses(int $teacher_id): array
  {
    try {
      $sql = "SELECT c.*, s.name as subject_name 
                    FROM teacher_classes tc
                    JOIN classes c ON tc.class_id = c.id
                    JOIN subjects s ON c.subject_id = s.id
                    WHERE tc.teacher_id = :teacher_id
                    ORDER BY c.class_name";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':teacher_id' => $teacher_id]);

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching teacher classes: " . $e->getMessage());
    }
  }

  /**
   * Create new teacher
   * 
   * @param array<string, mixed> $data
   * @return int|false
   * @throws Exception
   */
  public function create(array $data): int|false
  {
    try {
      $this->conn->beginTransaction();

      $requiredFields = ['username', 'email', 'password', 'employee_id', 'name', 'department'];
      foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
          throw new Exception("Missing required field: {$field}");
        }
      }

      $userSql = "INSERT INTO users (username, email, password, role, status, created_at) 
                        VALUES (:username, :email, :password, 'teacher', :status, NOW())";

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

      $teacherSql = "INSERT INTO " . $this->table . " 
                          (user_id, employee_id, name, department, qualification, 
                           specialization, phone, address, joining_date, status, created_at) 
                          VALUES (:user_id, :employee_id, :name, :department, :qualification, 
                                  :specialization, :phone, :address, :joining_date, :status, NOW())";

      $teacherStmt = $this->conn->prepare($teacherSql);
      $teacherStmt->execute([
        ':user_id' => $userId,
        ':employee_id' => $data['employee_id'],
        ':name' => $data['name'],
        ':department' => $data['department'],
        ':qualification' => $data['qualification'] ?? null,
        ':specialization' => $data['specialization'] ?? null,
        ':phone' => $data['phone'] ?? null,
        ':address' => $data['address'] ?? null,
        ':joining_date' => $data['joining_date'] ?? date('Y-m-d'),
        ':status' => $data['status'] ?? 'active'
      ]);

      $teacherId = $this->conn->lastInsertId();
      $teacherId = $teacherId ? (int)$teacherId : false;

      if (!$teacherId) {
        throw new Exception("Failed to create teacher profile");
      }

      if (isset($data['class_ids']) && is_array($data['class_ids']) && !empty($data['class_ids'])) {
        $this->assignClasses($teacherId, $data['class_ids']);
      }

      $this->conn->commit();
      return $teacherId;
    } catch (\PDOException $e) {
      $this->conn->rollBack();
      throw new Exception("Error creating teacher: " . $e->getMessage());
    } catch (Exception $e) {
      $this->conn->rollBack();
      throw new Exception($e->getMessage());
    }
  }

  /**
   * Update teacher
   * 
   * @param int $id
   * @param array<string, mixed> $data
   * @return bool
   * @throws Exception
   */
  public function update(int $id, array $data): bool
  {
    try {
      $teacher = $this->getById($id);
      if (!$teacher) {
        throw new Exception("Teacher not found");
      }

      $fields = [];
      $params = [':id' => $id];

      $allowedFields = [
        'name',
        'department',
        'qualification',
        'specialization',
        'phone',
        'address',
        'status'
      ];

      foreach ($allowedFields as $field) {
        if (array_key_exists($field, $data)) {
          $fields[] = "$field = :$field";
          $params[":$field"] = $data[$field];
        }
      }

      if (isset($data['joining_date'])) {
        $fields[] = "joining_date = :joining_date";
        $params[':joining_date'] = $data['joining_date'];
      }

      if (empty($fields)) {
        return false;
      }

      $fields[] = "updated_at = NOW()";
      $sql = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";

      $stmt = $this->conn->prepare($sql);
      $result = $stmt->execute($params);

      if (isset($data['email']) && !empty($data['email'])) {
        $userSql = "UPDATE users SET email = :email WHERE id = :user_id";
        $userStmt = $this->conn->prepare($userSql);
        $userStmt->execute([
          ':email' => $data['email'],
          ':user_id' => $teacher['user_id']
        ]);
      }

      if (isset($data['password']) && !empty($data['password'])) {
        $userSql = "UPDATE users SET password = :password WHERE id = :user_id";
        $userStmt = $this->conn->prepare($userSql);
        $userStmt->execute([
          ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
          ':user_id' => $teacher['user_id']
        ]);
      }

      return $result;
    } catch (\PDOException $e) {
      throw new Exception("Error updating teacher: " . $e->getMessage());
    }
  }

  /**
   * Delete teacher (soft delete)
   * 
   * @param int $id
   * @return bool
   * @throws Exception
   */
  public function delete(int $id): bool
  {
    try {
      $teacher = $this->getById($id);
      if (!$teacher) {
        return false;
      }

      $this->conn->beginTransaction();

      $teacherSql = "UPDATE " . $this->table . " SET status = 'inactive', updated_at = NOW() WHERE id = :id";
      $teacherStmt = $this->conn->prepare($teacherSql);
      $teacherStmt->execute([':id' => $id]);

      $userSql = "UPDATE users SET status = 'inactive', updated_at = NOW() WHERE id = :user_id";
      $userStmt = $this->conn->prepare($userSql);
      $userStmt->execute([':user_id' => $teacher['user_id']]);

      $this->conn->commit();
      return true;
    } catch (\PDOException $e) {
      $this->conn->rollBack();
      throw new Exception("Error deleting teacher: " . $e->getMessage());
    }
  }

  /**
   * Hard delete teacher
   * 
   * @param int $id
   * @return bool
   * @throws Exception
   */
  public function hardDelete(int $id): bool
  {
    try {
      $teacher = $this->getById($id);
      if (!$teacher) {
        return false;
      }

      $this->conn->beginTransaction();

      $classSql = "DELETE FROM teacher_classes WHERE teacher_id = :teacher_id";
      $classStmt = $this->conn->prepare($classSql);
      $classStmt->execute([':teacher_id' => $id]);

      $teacherSql = "DELETE FROM " . $this->table . " WHERE id = :id";
      $teacherStmt = $this->conn->prepare($teacherSql);
      $teacherStmt->execute([':id' => $id]);

      $userSql = "DELETE FROM users WHERE id = :user_id";
      $userStmt = $this->conn->prepare($userSql);
      $userStmt->execute([':user_id' => $teacher['user_id']]);

      $this->conn->commit();
      return true;
    } catch (\PDOException $e) {
      $this->conn->rollBack();
      throw new Exception("Error hard deleting teacher: " . $e->getMessage());
    }
  }

  /**
   * Assign classes to teacher
   * 
   * @param int $teacher_id
   * @param array<int> $class_ids
   * @return bool
   * @throws Exception
   */
  public function assignClasses(int $teacher_id, array $class_ids): bool
  {
    try {
      $deleteSql = "DELETE FROM teacher_classes WHERE teacher_id = :teacher_id";
      $deleteStmt = $this->conn->prepare($deleteSql);
      $deleteStmt->execute([':teacher_id' => $teacher_id]);

      $insertSql = "INSERT INTO teacher_classes (teacher_id, class_id) VALUES (:teacher_id, :class_id)";
      $insertStmt = $this->conn->prepare($insertSql);

      foreach ($class_ids as $class_id) {
        $insertStmt->execute([
          ':teacher_id' => $teacher_id,
          ':class_id' => $class_id
        ]);
      }

      return true;
    } catch (\PDOException $e) {
      throw new Exception("Error assigning classes: " . $e->getMessage());
    }
  }

  /**
   * Search teachers with pagination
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
      $sql = "SELECT t.*, u.email 
                    FROM " . $this->table . " t
                    JOIN users u ON t.user_id = u.id
                    WHERE t.name LIKE :keyword 
                       OR t.employee_id LIKE :keyword 
                       OR t.department LIKE :keyword
                       OR u.email LIKE :keyword
                    ORDER BY t.name
                    LIMIT :limit OFFSET :offset";

      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(':keyword', '%' . $keyword . '%');
      $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
      $stmt->execute();

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error searching teachers: " . $e->getMessage());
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
                    FROM " . $this->table . " t
                    JOIN users u ON t.user_id = u.id
                    WHERE t.name LIKE :keyword 
                       OR t.employee_id LIKE :keyword 
                       OR t.department LIKE :keyword
                       OR u.email LIKE :keyword";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':keyword' => '%' . $keyword . '%']);

      $result = $stmt->fetch(\PDO::FETCH_ASSOC);
      return $result ? (int)$result['total'] : 0;
    } catch (\PDOException $e) {
      throw new Exception("Error fetching search count: " . $e->getMessage());
    }
  }

  /**
   * Get teacher statistics
   * 
   * @return array<string, mixed>
   * @throws Exception
   */
  public function getStats(): array
  {
    try {
      $sql = "SELECT 
                        COUNT(*) as total_teachers,
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_teachers,
                        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_teachers,
                        COUNT(DISTINCT department) as total_departments
                    FROM " . $this->table;

      $stmt = $this->conn->prepare($sql);
      $stmt->execute();

      $result = $stmt->fetch(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [
        'total_teachers' => 0,
        'active_teachers' => 0,
        'inactive_teachers' => 0,
        'total_departments' => 0
      ];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching teacher stats: " . $e->getMessage());
    }
  }

  /**
   * Get active teachers count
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
      throw new Exception("Error fetching active teachers count: " . $e->getMessage());
    }
  }

  /**
   * Update teacher status
   * 
   * @param int $id
   * @param string $status
   * @return bool
   * @throws Exception
   */
  public function updateStatus(int $id, string $status): bool
  {
    try {
      $validStatuses = ['active', 'inactive', 'on_leave'];
      if (!in_array($status, $validStatuses)) {
        throw new Exception("Invalid status. Must be: " . implode(', ', $validStatuses));
      }

      $sql = "UPDATE " . $this->table . " SET status = :status, updated_at = NOW() WHERE id = :id";
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([
        ':id' => $id,
        ':status' => $status
      ]);
    } catch (\PDOException $e) {
      throw new Exception("Error updating teacher status: " . $e->getMessage());
    }
  }

  /**
   * Get upcoming birthdays
   * 
   * @param int $days
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getUpcomingBirthdays(int $days = 30): array
  {
    try {
      $sql = "SELECT t.*, u.email 
                    FROM " . $this->table . " t
                    JOIN users u ON t.user_id = u.id
                    WHERE t.date_of_birth IS NOT NULL
                    AND DATE_FORMAT(t.date_of_birth, '%m-%d') BETWEEN DATE_FORMAT(NOW(), '%m-%d') 
                    AND DATE_FORMAT(DATE_ADD(NOW(), INTERVAL :days DAY), '%m-%d')
                    ORDER BY DATE_FORMAT(t.date_of_birth, '%m-%d')";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':days' => $days]);

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching upcoming birthdays: " . $e->getMessage());
    }
  }
}
