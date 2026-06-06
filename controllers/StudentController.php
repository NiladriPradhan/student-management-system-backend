<?php

require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../helpers/ResponseHelper.php';
require_once __DIR__ . '/../helpers/ValidationHelper.php';

class StudentController
{
    private Student $studentModel;

    public function __construct()
    {
        $this->studentModel = new Student();
    }

    /**
     * Get all students with filters
     * GET /api/students?class_id=1&status=active&search=john&page=1&limit=10
     */
    public function index(): void
    {
        try {
            $filters = [];

            if (isset($_GET['class_id'])) {
                $filters['class_id'] = (int)$_GET['class_id'];
            }
            if (isset($_GET['status'])) {
                $filters['status'] = $_GET['status'];
            }
            if (isset($_GET['search'])) {
                $filters['search'] = $_GET['search'];
            }

            // Pagination
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $offset = ($page - 1) * $limit;

            $students = $this->studentModel->getAll($filters, $limit, $offset);
            $total = $this->studentModel->getTotalCount($filters);

            ResponseHelper::success([
                'data' => $students,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ], 'Students retrieved successfully');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Get student by ID
     * GET /api/students/{id}
     */
    public function show(int $id): void
    {
        try {
            if (!$id) {
                ResponseHelper::error('Student ID is required', 400);
                return;
            }

            $student = $this->studentModel->getById($id);

            if (!$student) {
                ResponseHelper::error('Student not found', 404);
                return;
            }

            ResponseHelper::success($student, 'Student retrieved successfully');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Create new student
     * POST /api/students
     * Body: { username, email, password, roll_no, name, class_id, phone, address, parent_name, parent_phone }
     */
    public function store(): void
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            if ($data === null) {
                ResponseHelper::error('Invalid JSON data', 400);
                return;
            }

            // Validate required fields
            $required = ['username', 'email', 'password', 'roll_no', 'name', 'class_id'];
            if (!ValidationHelper::validateRequired($data, $required)) {
                ResponseHelper::error('Missing required fields: ' . implode(', ', $required), 400);
                return;
            }

            // Validate email format - Using PHP's built-in filter
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                ResponseHelper::error('Invalid email format', 400);
                return;
            }

            $studentId = $this->studentModel->create($data);

            if ($studentId) {
                $student = $this->studentModel->getById($studentId);
                ResponseHelper::success($student, 'Student created successfully', 201);
            } else {
                ResponseHelper::error('Failed to create student', 500);
            }
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Update student
     * PUT /api/students/{id}
     */
    public function update(int $id): void
    {
        try {
            if (!$id) {
                ResponseHelper::error('Student ID is required', 400);
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true);

            if ($data === null) {
                ResponseHelper::error('Invalid JSON data', 400);
                return;
            }

            // Check if student exists
            $existing = $this->studentModel->getById($id);
            if (!$existing) {
                ResponseHelper::error('Student not found', 404);
                return;
            }

            // Validate email if provided - Using PHP's built-in filter
            if (isset($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                ResponseHelper::error('Invalid email format', 400);
                return;
            }

            if ($this->studentModel->update($id, $data)) {
                $student = $this->studentModel->getById($id);
                ResponseHelper::success($student, 'Student updated successfully');
            } else {
                ResponseHelper::error('Failed to update student', 500);
            }
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Delete student (soft delete)
     * DELETE /api/students/{id}
     */
    public function destroy(int $id): void
    {
        try {
            if (!$id) {
                ResponseHelper::error('Student ID is required', 400);
                return;
            }

            // Check if student exists
            $existing = $this->studentModel->getById($id);
            if (!$existing) {
                ResponseHelper::error('Student not found', 404);
                return;
            }

            if ($this->studentModel->delete($id)) {
                ResponseHelper::success(null, 'Student deleted successfully');
            } else {
                ResponseHelper::error('Failed to delete student', 500);
            }
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Hard delete student (permanently)
     * DELETE /api/students/{id}/hard
     */
    public function hardDestroy(int $id): void
    {
        try {
            if (!$id) {
                ResponseHelper::error('Student ID is required', 400);
                return;
            }

            // Check if student exists
            $existing = $this->studentModel->getById($id);
            if (!$existing) {
                ResponseHelper::error('Student not found', 404);
                return;
            }

            if ($this->studentModel->hardDelete($id)) {
                ResponseHelper::success(null, 'Student permanently deleted');
            } else {
                ResponseHelper::error('Failed to delete student', 500);
            }
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Get student by user ID
     * GET /api/students/user/{user_id}
     */
    public function getByUserId(int $user_id): void
    {
        try {
            if (!$user_id) {
                ResponseHelper::error('User ID is required', 400);
                return;
            }

            $student = $this->studentModel->getByUserId($user_id);

            if (!$student) {
                ResponseHelper::error('Student not found', 404);
                return;
            }

            ResponseHelper::success($student, 'Student retrieved successfully');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Get student by roll number
     * GET /api/students/rollno/{roll_no}
     */
    public function getByRollNo(string $roll_no): void
    {
        try {
            if (!$roll_no) {
                ResponseHelper::error('Roll number is required', 400);
                return;
            }

            $student = $this->studentModel->getByRollNo($roll_no);

            if (!$student) {
                ResponseHelper::error('Student not found', 404);
                return;
            }

            ResponseHelper::success($student, 'Student retrieved successfully');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Get students by class
     * GET /api/students/class/{class_id}
     */
    public function getByClass(int $class_id): void
    {
        try {
            if (!$class_id) {
                ResponseHelper::error('Class ID is required', 400);
                return;
            }

            $students = $this->studentModel->getByClass($class_id);
            ResponseHelper::success($students, 'Students retrieved successfully');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Search students
     * GET /api/students/search?q=john&page=1&limit=10
     */
    public function search(): void
    {
        try {
            $searchTerm = $_GET['q'] ?? $_GET['search'] ?? '';

            if (empty($searchTerm)) {
                ResponseHelper::error('Search term is required', 400);
                return;
            }

            // Pagination
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $offset = ($page - 1) * $limit;

            $students = $this->studentModel->search($searchTerm, $limit, $offset);
            $total = $this->studentModel->getSearchCount($searchTerm);

            ResponseHelper::success([
                'data' => $students,
                'search_term' => $searchTerm,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ], 'Search completed successfully');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Get students by parent phone
     * GET /api/students/parent/{phone}
     */
    public function getByParentPhone(string $phone): void
    {
        try {
            if (!$phone) {
                ResponseHelper::error('Parent phone number is required', 400);
                return;
            }

            $students = $this->studentModel->getByParentPhone($phone);
            ResponseHelper::success($students, 'Students retrieved successfully');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Get student statistics
     * GET /api/students/stats
     */
    public function getStats(): void
    {
        try {
            $stats = $this->studentModel->getStats();
            ResponseHelper::success($stats, 'Statistics retrieved successfully');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Get active students count
     * GET /api/students/active/count
     */
    public function getActiveCount(): void
    {
        try {
            $count = $this->studentModel->getActiveCount();
            ResponseHelper::success(['active_students' => $count], 'Active students count retrieved');
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Update student status
     * PATCH /api/students/{id}/status
     * Body: { status: active|inactive }
     */
    public function updateStatus(int $id): void
    {
        try {
            if (!$id) {
                ResponseHelper::error('Student ID is required', 400);
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true);

            if ($data === null || !isset($data['status'])) {
                ResponseHelper::error('Status is required', 400);
                return;
            }

            // Check if student exists
            $existing = $this->studentModel->getById($id);
            if (!$existing) {
                ResponseHelper::error('Student not found', 404);
                return;
            }

            if ($this->studentModel->updateStatus($id, $data['status'])) {
                $student = $this->studentModel->getById($id);
                ResponseHelper::success($student, 'Student status updated successfully');
            } else {
                ResponseHelper::error('Failed to update student status', 500);
            }
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /**
     * Export students to CSV
     * GET /api/students/export/csv?class_id=1
     */
    public function exportCSV(): void
    {
        try {
            $filters = [];

            if (isset($_GET['class_id'])) {
                $filters['class_id'] = (int)$_GET['class_id'];
            }
            if (isset($_GET['status'])) {
                $filters['status'] = $_GET['status'];
            }

            $students = $this->studentModel->getAll($filters, 10000, 0);

            // Set headers for CSV download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="students_' . date('Y-m-d') . '.csv"');

            $output = fopen('php://output', 'w');

            // Add CSV headers
            fputcsv($output, ['ID', 'Roll No', 'Name', 'Email', 'Phone', 'Class', 'Parent Name', 'Parent Phone', 'Status']);

            // Add data rows
            foreach ($students as $student) {
                fputcsv($output, [
                    $student['id'],
                    $student['roll_no'],
                    $student['name'],
                    $student['email'],
                    $student['phone'] ?? '',
                    $student['class_name'] ?? '',
                    $student['parent_name'] ?? '',
                    $student['parent_phone'] ?? '',
                    $student['status']
                ]);
            }

            fclose($output);
            exit;
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }
}
