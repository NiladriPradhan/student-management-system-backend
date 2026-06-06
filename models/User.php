<?php

namespace Models;

use Config\Database;

require_once __DIR__ . '/../config/database.php';

class User
{
  private \PDO $conn;
  private string $table = 'users';

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->getConnection();
  }


  /**
   * Get all users with filters
   * 
   * @param array<string, mixed> $filters
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getAll(array $filters = []): array
  {
    try {
      $sql = "SELECT u.*, 
                    CASE 
                        WHEN u.role = 'admin' THEN a.name
                        WHEN u.role = 'teacher' THEN t.name
                        WHEN u.role = 'student' THEN s.name
                    END as full_name
                    FROM " . $this->table . " u
                    LEFT JOIN admins a ON u.id = a.user_id AND u.role = 'admin'
                    LEFT JOIN teachers t ON u.id = t.user_id AND u.role = 'teacher'
                    LEFT JOIN students s ON u.id = s.user_id AND u.role = 'student'
                    WHERE 1=1";

      $params = [];

      if (isset($filters['role'])) {
        $sql .= " AND u.role = :role";
        $params[':role'] = $filters['role'];
      }

      if (isset($filters['status'])) {
        $sql .= " AND u.status = :status";
        $params[':status'] = $filters['status'];
      }

      if (isset($filters['search'])) {
        $sql .= " AND (u.username LIKE :search OR u.email LIKE :search 
                         OR a.name LIKE :search OR t.name LIKE :search OR s.name LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
      }

      $sql .= " ORDER BY u.created_at DESC";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching users: " . $e->getMessage());
    }
  }

  /**
   * Get user by ID
   * 
   * @param int $id
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getById(int $id): array|false
  {
    try {
      $sql = "SELECT u.*,
                    CASE 
                        WHEN u.role = 'admin' THEN a.name
                        WHEN u.role = 'teacher' THEN t.name
                        WHEN u.role = 'student' THEN s.name
                    END as full_name,
                    CASE 
                        WHEN u.role = 'admin' THEN a.phone
                        WHEN u.role = 'teacher' THEN t.phone
                        WHEN u.role = 'student' THEN s.phone
                    END as phone
                    FROM " . $this->table . " u
                    LEFT JOIN admins a ON u.id = a.user_id AND u.role = 'admin'
                    LEFT JOIN teachers t ON u.id = t.user_id AND u.role = 'teacher'
                    LEFT JOIN students s ON u.id = s.user_id AND u.role = 'student'
                    WHERE u.id = :id";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':id' => $id]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching user: " . $e->getMessage());
    }
  }

  /**
   * Get user by email
   * 
   * @param string $email
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getByEmail(string $email): array|false
  {
    try {
      $sql = "SELECT * FROM " . $this->table . " WHERE email = :email";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':email' => $email]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching user: " . $e->getMessage());
    }
  }

  /**
   * Get user by username
   * 
   * @param string $username
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function getByUsername(string $username): array|false
  {
    try {
      $sql = "SELECT * FROM " . $this->table . " WHERE username = :username";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':username' => $username]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error fetching user: " . $e->getMessage());
    }
  }

  /**
   * Authenticate user
   * 
   * @param string $email
   * @param string $password
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function authenticate(string $email, string $password): array|false
  {
    try {
      $user = $this->getByEmail($email);

      if (!$user) {
        return false;
      }

      if ($user['status'] !== 'active') {
        throw new Exception("Account is inactive. Please contact administrator.");
      }

      if (password_verify($password, $user['password'])) {
        // Update last login
        $this->updateLastLogin($user['id']);
        return $user;
      }

      return false;
    } catch (\PDOException $e) {
      throw new Exception("Error authenticating user: " . $e->getMessage());
    }
  }

  /**
   * Create new user
   * 
   * @param array<string, mixed> $data
   * @return int|false
   * @throws Exception
   */
  public function create(array $data): int|false
  {
    try {
      // Check if email already exists
      if ($this->getByEmail($data['email'])) {
        throw new Exception("Email already exists");
      }

      // Check if username already exists
      if ($this->getByUsername($data['username'])) {
        throw new Exception("Username already exists");
      }

      $sql = "INSERT INTO " . $this->table . " 
                    (username, email, password, role, status, created_at) 
                    VALUES (:username, :email, :password, :role, :status, NOW())";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([
        ':username' => $data['username'],
        ':email' => $data['email'],
        ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
        ':role' => $data['role'] ?? 'student',
        ':status' => $data['status'] ?? 'active'
      ]);

      return $this->conn->lastInsertId();
    } catch (\PDOException $e) {
      throw new Exception("Error creating user: " . $e->getMessage());
    }
  }

  /**
   * Update user
   * 
   * @param int $id
   * @param array<string, mixed> $data
   * @return bool
   * @throws Exception
   */
  public function update(int $id, array $data): bool
  {
    try {
      $fields = [];
      $params = [':id' => $id];

      $allowedFields = ['username', 'email', 'role', 'status'];
      foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
          $fields[] = "$field = :$field";
          $params[":$field"] = $data[$field];
        }
      }

      if (isset($data['password']) && !empty($data['password'])) {
        $fields[] = "password = :password";
        $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
      }

      if (empty($fields)) {
        return false;
      }

      $fields[] = "updated_at = NOW()";
      $sql = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";

      $stmt = $this->conn->prepare($sql);
      return $stmt->execute($params);
    } catch (\PDOException $e) {
      throw new Exception("Error updating user: " . $e->getMessage());
    }
  }

  /**
   * Update last login timestamp
   * 
   * @param int $id
   * @return bool
   * @throws Exception
   */
  public function updateLastLogin(int $id): bool
  {
    try {
      $sql = "UPDATE " . $this->table . " SET last_login = NOW() WHERE id = :id";
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([':id' => $id]);
    } catch (\PDOException $e) {
      throw new Exception("Error updating last login: " . $e->getMessage());
    }
  }

  /**
   * Change password
   * 
   * @param int $id
   * @param string $old_password
   * @param string $new_password
   * @return bool
   * @throws Exception
   */
  public function changePassword(int $id, string $old_password, string $new_password): bool
  {
    try {
      $user = $this->getById($id);

      if (!$user) {
        throw new Exception("User not found");
      }

      if (!password_verify($old_password, $user['password'])) {
        throw new Exception("Current password is incorrect");
      }

      $sql = "UPDATE " . $this->table . " SET password = :password, updated_at = NOW() WHERE id = :id";
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([
        ':id' => $id,
        ':password' => password_hash($new_password, PASSWORD_DEFAULT)
      ]);
    } catch (\PDOException $e) {
      throw new Exception("Error changing password: " . $e->getMessage());
    }
  }

  /**
   * Delete user (soft delete - set status to inactive)
   * 
   * @param int $id
   * @return bool
   * @throws Exception
   */
  public function delete(int $id): bool
  {
    try {
      $sql = "UPDATE " . $this->table . " SET status = 'inactive', updated_at = NOW() WHERE id = :id";
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([':id' => $id]);
    } catch (\PDOException $e) {
      throw new Exception("Error deleting user: " . $e->getMessage());
    }
  }

  /**
   * Hard delete user (permanently)
   * 
   * @param int $id
   * @return bool
   * @throws Exception
   */
  public function hardDelete(int $id): bool
  {
    try {
      $sql = "DELETE FROM " . $this->table . " WHERE id = :id";
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([':id' => $id]);
    } catch (\PDOException $e) {
      throw new Exception("Error permanently deleting user: " . $e->getMessage());
    }
  }

  /**
   * Get user statistics
   * 
   * @return array<string, mixed>
   * @throws Exception
   */
  public function getStats(): array
  {
    try {
      $sql = "SELECT 
                        COUNT(*) as total_users,
                        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as total_admins,
                        SUM(CASE WHEN role = 'teacher' THEN 1 ELSE 0 END) as total_teachers,
                        SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as total_students,
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
                        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_users
                    FROM " . $this->table;

      $stmt = $this->conn->prepare($sql);
      $stmt->execute();

      $result = $stmt->fetch(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching user stats: " . $e->getMessage());
    }
  }

  /**
   * Get recent users
   * 
   * @param int $limit
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getRecent(int $limit = 10): array
  {
    try {
      $sql = "SELECT u.*,
                    CASE 
                        WHEN u.role = 'admin' THEN a.name
                        WHEN u.role = 'teacher' THEN t.name
                        WHEN u.role = 'student' THEN s.name
                    END as full_name
                    FROM " . $this->table . " u
                    LEFT JOIN admins a ON u.id = a.user_id AND u.role = 'admin'
                    LEFT JOIN teachers t ON u.id = t.user_id AND u.role = 'teacher'
                    LEFT JOIN students s ON u.id = s.user_id AND u.role = 'student'
                    ORDER BY u.created_at DESC
                    LIMIT :limit";

      $stmt = $this->conn->prepare($sql);
      $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
      $stmt->execute();

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching recent users: " . $e->getMessage());
    }
  }

  /**
   * Validate token (for password reset, email verification, etc.)
   * 
   * @param string $token
   * @param string $type
   * @return array<string, mixed>|false
   * @throws Exception
   */
  public function validateToken(string $token, string $type = 'password_reset'): array|false
  {
    try {
      $sql = "SELECT * FROM user_tokens WHERE token = :token AND type = :type AND expires_at > NOW() AND used = 0";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([
        ':token' => $token,
        ':type' => $type
      ]);

      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      throw new Exception("Error validating token: " . $e->getMessage());
    }
  }

  /**
   * Create password reset token
   * 
   * @param int $user_id
   * @param int $expiry_hours
   * @return string|false
   * @throws Exception
   */
  public function createPasswordResetToken(int $user_id, int $expiry_hours = 24): string|false
  {
    try {
      // Generate unique token
      $token = bin2hex(random_bytes(32));

      $sql = "INSERT INTO user_tokens (user_id, token, type, expires_at, created_at) 
                    VALUES (:user_id, :token, 'password_reset', DATE_ADD(NOW(), INTERVAL :expiry_hours HOUR), NOW())";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([
        ':user_id' => $user_id,
        ':token' => $token,
        ':expiry_hours' => $expiry_hours
      ]);

      return $token;
    } catch (\PDOException $e) {
      throw new Exception("Error creating password reset token: " . $e->getMessage());
    }
  }

  /**
   * Mark token as used
   * 
   * @param string $token
   * @return bool
   * @throws Exception
   */
  public function markTokenAsUsed(string $token): bool
  {
    try {
      $sql = "UPDATE user_tokens SET used = 1, used_at = NOW() WHERE token = :token";
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([':token' => $token]);
    } catch (\PDOException $e) {
      throw new Exception("Error marking token as used: " . $e->getMessage());
    }
  }

  /**
   * Reset password using token
   * 
   * @param string $token
   * @param string $new_password
   * @return bool
   * @throws Exception
   */
  public function resetPassword(string $token, string $new_password): bool
  {
    try {
      $tokenData = $this->validateToken($token, 'password_reset');

      if (!$tokenData) {
        throw new Exception("Invalid or expired token");
      }

      $this->conn->beginTransaction();

      // Update user password
      $sql = "UPDATE " . $this->table . " SET password = :password, updated_at = NOW() WHERE id = :user_id";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([
        ':password' => password_hash($new_password, PASSWORD_DEFAULT),
        ':user_id' => $tokenData['user_id']
      ]);

      // Mark token as used
      $this->markTokenAsUsed($token);

      $this->conn->commit();
      return true;
    } catch (\PDOException $e) {
      $this->conn->rollBack();
      throw new Exception("Error resetting password: " . $e->getMessage());
    }
  }

  /**
   * Get users by role
   * 
   * @param string $role
   * @return array<int, array<string, mixed>>
   * @throws Exception
   */
  public function getByRole(string $role): array
  {
    try {
      $sql = "SELECT u.*,
                    CASE 
                        WHEN u.role = 'admin' THEN a.name
                        WHEN u.role = 'teacher' THEN t.name
                        WHEN u.role = 'student' THEN s.name
                    END as full_name
                    FROM " . $this->table . " u
                    LEFT JOIN admins a ON u.id = a.user_id AND u.role = 'admin'
                    LEFT JOIN teachers t ON u.id = t.user_id AND u.role = 'teacher'
                    LEFT JOIN students s ON u.id = s.user_id AND u.role = 'student'
                    WHERE u.role = :role AND u.status = 'active'
                    ORDER BY full_name ASC";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([':role' => $role]);

      $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
      return $result !== false ? $result : [];
    } catch (\PDOException $e) {
      throw new Exception("Error fetching users by role: " . $e->getMessage());
    }
  }
}
