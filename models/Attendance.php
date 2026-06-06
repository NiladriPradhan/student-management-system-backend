<?php

require_once __DIR__ . '/../config/database.php';

class Attendance
{
    private \PDO $conn;
    private string $table = 'attendance';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Get all attendance records with filters
     */
    public function getAll($filters = []) {
        try {
            $sql = "SELECT a.*, s.name as student_name, s.roll_no, c.class_name, c.section 
                    FROM " . $this->table . " a
                    JOIN students s ON a.student_id = s.id
                    JOIN classes c ON a.class_id = c.id
                    WHERE 1=1";
            $params = [];
            
            if (isset($filters['class_id'])) {
                $sql .= " AND a.class_id = :class_id";
                $params[':class_id'] = $filters['class_id'];
            }
            
            if (isset($filters['student_id'])) {
                $sql .= " AND a.student_id = :student_id";
                $params[':student_id'] = $filters['student_id'];
            }
            
            if (isset($filters['date'])) {
                $sql .= " AND a.date = :date";
                $params[':date'] = $filters['date'];
            }
            
            if (isset($filters['start_date'])) {
                $sql .= " AND a.date >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }
            
            if (isset($filters['end_date'])) {
                $sql .= " AND a.date <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }
            
            if (isset($filters['status'])) {
                $sql .= " AND a.status = :status";
                $params[':status'] = $filters['status'];
            }
            
            $sql .= " ORDER BY a.date DESC, a.created_at DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance by ID
     */
    public function getById($id) {
        try {
            $sql = "SELECT a.*, s.name as student_name, s.roll_no, c.class_name, c.section 
                    FROM " . $this->table . " a
                    JOIN students s ON a.student_id = s.id
                    JOIN classes c ON a.class_id = c.id
                    WHERE a.id = :id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance by student
     */
    public function getByStudent($student_id, $limit = null) {
        try {
            $sql = "SELECT a.*, c.class_name, c.section 
                    FROM " . $this->table . " a
                    JOIN classes c ON a.class_id = c.id
                    WHERE a.student_id = :student_id 
                    ORDER BY a.date DESC";
            
            if ($limit !== null && is_numeric($limit)) {
                $sql .= " LIMIT " . intval($limit);
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':student_id', $student_id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching student attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance by class and date
     */
    public function getByClass(int $class_id, string $date) {
        try {
            $sql = "SELECT a.*, s.name as student_name, s.roll_no 
                    FROM " . $this->table . " a
                    JOIN students s ON a.student_id = s.id
                    WHERE a.class_id = :class_id AND a.date = :date
                    ORDER BY s.roll_no";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':class_id' => $class_id,
                ':date' => $date
            ]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching class attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Check if attendance already marked
     */
    public function isAttendanceMarked($student_id, $date) {
        try {
            $sql = "SELECT COUNT(*) FROM " . $this->table . " 
                    WHERE student_id = :student_id AND date = :date";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':student_id' => $student_id,
                ':date' => $date
            ]);
            
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error checking attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance by student and date
     */
    public function getByStudentAndDate($student_id, $date) {
        try {
            $sql = "SELECT * FROM " . $this->table . " 
                    WHERE student_id = :student_id AND date = :date";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':student_id' => $student_id,
                ':date' => $date
            ]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Create new attendance record
     */
    public function create($data) {
        try {
            $sql = "INSERT INTO " . $this->table . " 
                    (student_id, class_id, date, status, remarks, created_at) 
                    VALUES (:student_id, :class_id, :date, :status, :remarks, NOW())";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':student_id' => $data['student_id'],
                ':class_id' => $data['class_id'],
                ':date' => $data['date'],
                ':status' => $data['status'],
                ':remarks' => $data['remarks'] ?? null
            ]);
            
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error creating attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Update attendance record
     */
    public function update($id, $data) {
        try {
            $fields = [];
            $params = [':id' => $id];
            
            $allowedFields = ['student_id', 'class_id', 'date', 'status', 'remarks'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = :$field";
                    $params[":$field"] = $data[$field];
                }
            }
            
            if (empty($fields)) {
                return false;
            }
            
            $fields[] = "updated_at = NOW()";
            $sql = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";
            
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            throw new Exception("Error updating attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Delete attendance record
     */
    public function delete($id) {
        try {
            $sql = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            throw new Exception("Error deleting attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance summary for class
     */
    public function getSummary($class_id, $month) {
        try {
            $sql = "SELECT 
                        s.id as student_id,
                        s.name as student_name,
                        s.roll_no,
                        COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_days,
                        COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_days,
                        COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late_days,
                        COUNT(CASE WHEN a.status = 'excused' THEN 1 END) as excused_days,
                        COUNT(a.id) as total_days,
                        ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / COUNT(a.id)) * 100, 2) as percentage
                    FROM students s
                    LEFT JOIN " . $this->table . " a ON s.id = a.student_id AND DATE_FORMAT(a.date, '%Y-%m') = :month
                    WHERE s.class_id = :class_id
                    GROUP BY s.id, s.name, s.roll_no
                    ORDER BY s.roll_no";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':class_id' => $class_id,
                ':month' => $month
            ]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching attendance summary: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance statistics
     */
    public function getStats($filters = []) {
        try {
            $sql = "SELECT 
                        COUNT(DISTINCT student_id) as total_students,
                        COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
                        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
                        COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count,
                        COUNT(CASE WHEN status = 'excused' THEN 1 END) as excused_count,
                        COUNT(*) as total_records,
                        ROUND((COUNT(CASE WHEN status = 'present' THEN 1 END) / COUNT(*)) * 100, 2) as overall_percentage
                    FROM " . $this->table . " WHERE 1=1";
            
            $params = [];
            
            if (isset($filters['class_id'])) {
                $sql .= " AND class_id = :class_id";
                $params[':class_id'] = $filters['class_id'];
            }
            
            if (isset($filters['start_date'])) {
                $sql .= " AND date >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }
            
            if (isset($filters['end_date'])) {
                $sql .= " AND date <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching attendance stats: " . $e->getMessage());
        }
    }
    
    /**
     * Get all students in a class
     */
    public function getClassStudents($class_id) {
        try {
            $sql = "SELECT id, name, roll_no FROM students WHERE class_id = :class_id AND status = 'active' ORDER BY roll_no";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':class_id' => $class_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching class students: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance report for date range
     */
    public function getReport($start_date, $end_date, $class_id = null) {
        try {
            $sql = "SELECT 
                        a.date,
                        s.name as student_name,
                        s.roll_no,
                        c.class_name,
                        a.status,
                        a.remarks
                    FROM " . $this->table . " a
                    JOIN students s ON a.student_id = s.id
                    JOIN classes c ON a.class_id = c.id
                    WHERE a.date BETWEEN :start_date AND :end_date";
            
            $params = [
                ':start_date' => $start_date,
                ':end_date' => $end_date
            ];
            
            if ($class_id) {
                $sql .= " AND a.class_id = :class_id";
                $params[':class_id'] = $class_id;
            }
            
            $sql .= " ORDER BY a.date DESC, s.roll_no";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching attendance report: " . $e->getMessage());
        }
    }
}<?php

require_once __DIR__ . '/../config/database.php';

class Attendance {
    private \PDO $conn;
    private string $table = 'attendance';
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Get all attendance records with filters
     * 
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    public function getAll(array $filters = []): array {
        try {
            $sql = "SELECT a.*, s.name as student_name, s.roll_no, c.class_name, c.section 
                    FROM " . $this->table . " a
                    JOIN students s ON a.student_id = s.id
                    JOIN classes c ON a.class_id = c.id
                    WHERE 1=1";
            $params = [];
            
            if (isset($filters['class_id'])) {
                $sql .= " AND a.class_id = :class_id";
                $params[':class_id'] = $filters['class_id'];
            }
            
            if (isset($filters['student_id'])) {
                $sql .= " AND a.student_id = :student_id";
                $params[':student_id'] = $filters['student_id'];
            }
            
            if (isset($filters['date'])) {
                $sql .= " AND a.date = :date";
                $params[':date'] = $filters['date'];
            }
            
            if (isset($filters['start_date'])) {
                $sql .= " AND a.date >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }
            
            if (isset($filters['end_date'])) {
                $sql .= " AND a.date <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }
            
            if (isset($filters['status'])) {
                $sql .= " AND a.status = :status";
                $params[':status'] = $filters['status'];
            }
            
            $sql .= " ORDER BY a.date DESC, a.created_at DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $result !== false ? $result : [];
        } catch (\PDOException $e) {
            throw new Exception("Error fetching attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance by ID
     * 
     * @param int $id
     * @return array<string, mixed>|false
     * @throws Exception
     */
    public function getById(int $id): array|false {
        try {
            $sql = "SELECT a.*, s.name as student_name, s.roll_no, c.class_name, c.section 
                    FROM " . $this->table . " a
                    JOIN students s ON a.student_id = s.id
                    JOIN classes c ON a.class_id = c.id
                    WHERE a.id = :id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            return $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            throw new Exception("Error fetching attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance by student
     * 
     * @param int $student_id
     * @param int|null $limit
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    public function getByStudent(int $student_id, ?int $limit = null): array {
        try {
            $sql = "SELECT a.*, c.class_name, c.section 
                    FROM " . $this->table . " a
                    JOIN classes c ON a.class_id = c.id
                    WHERE a.student_id = :student_id 
                    ORDER BY a.date DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':student_id', $student_id, \PDO::PARAM_INT);
            
            if ($limit !== null) {
                $sql .= " LIMIT :limit";
                $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
            }
            
            $stmt->execute();
            
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $result !== false ? $result : [];
        } catch (\PDOException $e) {
            throw new Exception("Error fetching student attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance by class and date
     * 
     * @param int $class_id
     * @param string $date
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    public function getByClass(int $class_id, string $date): array {
        try {
            $sql = "SELECT a.*, s.name as student_name, s.roll_no 
                    FROM " . $this->table . " a
                    JOIN students s ON a.student_id = s.id
                    WHERE a.class_id = :class_id AND a.date = :date
                    ORDER BY s.roll_no";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':class_id' => $class_id,
                ':date' => $date
            ]);
            
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $result !== false ? $result : [];
        } catch (\PDOException $e) {
            throw new Exception("Error fetching class attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Check if attendance already marked
     * 
     * @param int $student_id
     * @param string $date
     * @return bool
     * @throws Exception
     */
    public function isAttendanceMarked(int $student_id, string $date): bool {
        try {
            $sql = "SELECT COUNT(*) FROM " . $this->table . " 
                    WHERE student_id = :student_id AND date = :date";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':student_id' => $student_id,
                ':date' => $date
            ]);
            
            return (int)$stmt->fetchColumn() > 0;
        } catch (\PDOException $e) {
            throw new Exception("Error checking attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance by student and date
     * 
     * @param int $student_id
     * @param string $date
     * @return array<string, mixed>|false
     * @throws Exception
     */
    public function getByStudentAndDate(int $student_id, string $date): array|false {
        try {
            $sql = "SELECT * FROM " . $this->table . " 
                    WHERE student_id = :student_id AND date = :date";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':student_id' => $student_id,
                ':date' => $date
            ]);
            
            return $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            throw new Exception("Error fetching attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Create new attendance record
     * 
     * @param array<string, mixed> $data
     * @return int|false
     * @throws Exception
     */
    public function create(array $data): int|false {
        try {
            $sql = "INSERT INTO " . $this->table . " 
                    (student_id, class_id, date, status, remarks, created_at) 
                    VALUES (:student_id, :class_id, :date, :status, :remarks, NOW())";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':student_id' => $data['student_id'],
                ':class_id' => $data['class_id'],
                ':date' => $data['date'],
                ':status' => $data['status'],
                ':remarks' => $data['remarks'] ?? null
            ]);
            
            return $this->conn->lastInsertId();
        } catch (\PDOException $e) {
            throw new Exception("Error creating attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Update attendance record
     * 
     * @param int $id
     * @param array<string, mixed> $data
     * @return bool
     * @throws Exception
     */
    public function update(int $id, array $data): bool {
        try {
            $fields = [];
            $params = [':id' => $id];
            
            $allowedFields = ['student_id', 'class_id', 'date', 'status', 'remarks'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = :$field";
                    $params[":$field"] = $data[$field];
                }
            }
            
            if (empty($fields)) {
                return false;
            }
            
            $fields[] = "updated_at = NOW()";
            $sql = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";
            
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute($params);
        } catch (\PDOException $e) {
            throw new Exception("Error updating attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Delete attendance record
     * 
     * @param int $id
     * @return bool
     * @throws Exception
     */
    public function delete(int $id): bool {
        try {
            $sql = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':id' => $id]);
        } catch (\PDOException $e) {
            throw new Exception("Error deleting attendance: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance summary for class
     * 
     * @param int $class_id
     * @param string $month
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    public function getSummary(int $class_id, string $month): array {
        try {
            $sql = "SELECT 
                        s.id as student_id,
                        s.name as student_name,
                        s.roll_no,
                        COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_days,
                        COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_days,
                        COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late_days,
                        COUNT(CASE WHEN a.status = 'excused' THEN 1 END) as excused_days,
                        COUNT(a.id) as total_days,
                        ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / NULLIF(COUNT(a.id), 0)) * 100, 2) as percentage
                    FROM students s
                    LEFT JOIN " . $this->table . " a ON s.id = a.student_id AND DATE_FORMAT(a.date, '%Y-%m') = :month
                    WHERE s.class_id = :class_id
                    GROUP BY s.id, s.name, s.roll_no
                    ORDER BY s.roll_no";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':class_id' => $class_id,
                ':month' => $month
            ]);
            
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $result !== false ? $result : [];
        } catch (\PDOException $e) {
            throw new Exception("Error fetching attendance summary: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance statistics
     * 
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     * @throws Exception
     */
    public function getStats(array $filters = []): array {
        try {
            $sql = "SELECT 
                        COUNT(DISTINCT student_id) as total_students,
                        COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
                        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
                        COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count,
                        COUNT(CASE WHEN status = 'excused' THEN 1 END) as excused_count,
                        COUNT(*) as total_records,
                        ROUND((COUNT(CASE WHEN status = 'present' THEN 1 END) / NULLIF(COUNT(*), 0)) * 100, 2) as overall_percentage
                    FROM " . $this->table . " WHERE 1=1";
            
            $params = [];
            
            if (isset($filters['class_id'])) {
                $sql .= " AND class_id = :class_id";
                $params[':class_id'] = $filters['class_id'];
            }
            
            if (isset($filters['start_date'])) {
                $sql .= " AND date >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }
            
            if (isset($filters['end_date'])) {
                $sql .= " AND date <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result !== false ? $result : [];
        } catch (\PDOException $e) {
            throw new Exception("Error fetching attendance stats: " . $e->getMessage());
        }
    }
    
    /**
     * Get all students in a class
     * 
     * @param int $class_id
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    public function getClassStudents(int $class_id): array {
        try {
            $sql = "SELECT id, name, roll_no FROM students WHERE class_id = :class_id AND status = 'active' ORDER BY roll_no";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':class_id' => $class_id]);
            
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $result !== false ? $result : [];
        } catch (\PDOException $e) {
            throw new Exception("Error fetching class students: " . $e->getMessage());
        }
    }
    
    /**
     * Get attendance report for date range
     * 
     * @param string $start_date
     * @param string $end_date
     * @param int|null $class_id
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    public function getReport(string $start_date, string $end_date, ?int $class_id = null): array {
        try {
            $sql = "SELECT 
                        a.date,
                        s.name as student_name,
                        s.roll_no,
                        c.class_name,
                        a.status,
                        a.remarks
                    FROM " . $this->table . " a
                    JOIN students s ON a.student_id = s.id
                    JOIN classes c ON a.class_id = c.id
                    WHERE a.date BETWEEN :start_date AND :end_date";
            
            $params = [
                ':start_date' => $start_date,
                ':end_date' => $end_date
            ];
            
            if ($class_id !== null) {
                $sql .= " AND a.class_id = :class_id";
                $params[':class_id'] = $class_id;
            }
            
            $sql .= " ORDER BY a.date DESC, s.roll_no";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $result !== false ? $result : [];
        } catch (\PDOException $e) {
            throw new Exception("Error fetching attendance report: " . $e->getMessage());
        }
    }
}