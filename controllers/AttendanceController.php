<?php

require_once __DIR__ . '/../models/Attendance.php';
require_once __DIR__ . '/../helpers/ResponseHelper.php';
require_once __DIR__ . '/../helpers/ValidationHelper.php';

class AttendanceController
{
  private Attendance $attendanceModel;

  public function __construct()
  {
    $this->attendanceModel = new Attendance();
  }

  /**
   * Get all attendance records with filters
   * GET /api/attendance?class_id=1&date=2024-01-15&student_id=5
   */
  public function index(): void
  {
    try {
      $filters = [];

      if (isset($_GET['class_id'])) {
        $filters['class_id'] = (int)$_GET['class_id'];
      }
      if (isset($_GET['student_id'])) {
        $filters['student_id'] = (int)$_GET['student_id'];
      }
      if (isset($_GET['date'])) {
        $filters['date'] = $_GET['date'];
      }
      if (isset($_GET['start_date'])) {
        $filters['start_date'] = $_GET['start_date'];
      }
      if (isset($_GET['end_date'])) {
        $filters['end_date'] = $_GET['end_date'];
      }
      if (isset($_GET['status'])) {
        $filters['status'] = $_GET['status'];
      }

      $attendance = $this->attendanceModel->getAll($filters);
      ResponseHelper::success($attendance, 'Attendance records retrieved successfully');
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Get attendance by ID
   * GET /api/attendance/{id}
   */
  public function show(int $id): void
  {
    try {
      if (!$id) {
        ResponseHelper::error('Attendance ID is required', 400);
        return;
      }

      $attendance = $this->attendanceModel->getById($id);

      if (!$attendance) {
        ResponseHelper::error('Attendance record not found', 404);
        return;
      }

      ResponseHelper::success($attendance, 'Attendance record retrieved successfully');
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Create new attendance record
   * POST /api/attendance
   * Body: { student_id, class_id, date, status, remarks }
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
      $required = ['student_id', 'class_id', 'date', 'status'];
      if (!ValidationHelper::validateRequired($data, $required)) {
        ResponseHelper::error('Missing required fields: ' . implode(', ', $required), 400);
        return;
      }

      // Validate status
      $validStatuses = ['present', 'absent', 'late', 'excused'];
      if (!in_array($data['status'], $validStatuses)) {
        ResponseHelper::error('Invalid status. Must be: present, absent, late, excused', 400);
        return;
      }

      // Validate date format
      if (!ValidationHelper::validateDate($data['date'])) {
        ResponseHelper::error('Invalid date format. Use YYYY-MM-DD', 400);
        return;
      }

      // Check if attendance already marked for this student on this date
      if ($this->attendanceModel->isAttendanceMarked((int)$data['student_id'], $data['date'])) {
        ResponseHelper::error('Attendance already marked for this student on this date', 409);
        return;
      }

      $attendanceId = $this->attendanceModel->create($data);

      if ($attendanceId) {
        $attendance = $this->attendanceModel->getById($attendanceId);
        ResponseHelper::success($attendance, 'Attendance marked successfully', 201);
      } else {
        ResponseHelper::error('Failed to mark attendance', 500);
      }
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Bulk create attendance records
   * POST /api/attendance/bulk
   * Body: { class_id, date, records: [{ student_id, status, remarks }] }
   */
  public function bulkStore(): void
  {
    try {
      $data = json_decode(file_get_contents('php://input'), true);

      if ($data === null) {
        ResponseHelper::error('Invalid JSON data', 400);
        return;
      }

      // Validate required fields
      if (!isset($data['class_id']) || !isset($data['date']) || !isset($data['records'])) {
        ResponseHelper::error('Missing required fields: class_id, date, records', 400);
        return;
      }

      // Validate date format
      if (!ValidationHelper::validateDate($data['date'])) {
        ResponseHelper::error('Invalid date format. Use YYYY-MM-DD', 400);
        return;
      }

      $successCount = 0;
      $failedRecords = [];

      foreach ($data['records'] as $record) {
        if (!isset($record['student_id']) || !isset($record['status'])) {
          $failedRecords[] = [
            'student_id' => $record['student_id'] ?? 'unknown',
            'error' => 'Missing student_id or status'
          ];
          continue;
        }

        // Validate status
        $validStatuses = ['present', 'absent', 'late', 'excused'];
        if (!in_array($record['status'], $validStatuses)) {
          $failedRecords[] = [
            'student_id' => $record['student_id'],
            'error' => 'Invalid status'
          ];
          continue;
        }

        $attendanceData = [
          'student_id' => $record['student_id'],
          'class_id' => $data['class_id'],
          'date' => $data['date'],
          'status' => $record['status'],
          'remarks' => $record['remarks'] ?? null
        ];

        if ($this->attendanceModel->create($attendanceData)) {
          $successCount++;
        } else {
          $failedRecords[] = [
            'student_id' => $record['student_id'],
            'error' => 'Failed to save'
          ];
        }
      }

      ResponseHelper::success([
        'success_count' => $successCount,
        'failed_count' => count($failedRecords),
        'failed_records' => $failedRecords
      ], "Attendance marked successfully for $successCount students");
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Update attendance record
   * PUT /api/attendance/{id}
   */
  public function update(int $id): void
  {
    try {
      if (!$id) {
        ResponseHelper::error('Attendance ID is required', 400);
        return;
      }

      $data = json_decode(file_get_contents('php://input'), true);

      if ($data === null) {
        ResponseHelper::error('Invalid JSON data', 400);
        return;
      }

      // Check if attendance exists
      $existing = $this->attendanceModel->getById($id);
      if (!$existing) {
        ResponseHelper::error('Attendance record not found', 404);
        return;
      }

      // Validate status if provided
      if (isset($data['status'])) {
        $validStatuses = ['present', 'absent', 'late', 'excused'];
        if (!in_array($data['status'], $validStatuses)) {
          ResponseHelper::error('Invalid status. Must be: present, absent, late, excused', 400);
          return;
        }
      }

      if ($this->attendanceModel->update($id, $data)) {
        $attendance = $this->attendanceModel->getById($id);
        ResponseHelper::success($attendance, 'Attendance record updated successfully');
      } else {
        ResponseHelper::error('Failed to update attendance record', 500);
      }
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Delete attendance record
   * DELETE /api/attendance/{id}
   */
  public function destroy(int $id): void
  {
    try {
      if (!$id) {
        ResponseHelper::error('Attendance ID is required', 400);
        return;
      }

      // Check if attendance exists
      $existing = $this->attendanceModel->getById($id);
      if (!$existing) {
        ResponseHelper::error('Attendance record not found', 404);
        return;
      }

      if ($this->attendanceModel->delete($id)) {
        ResponseHelper::success(null, 'Attendance record deleted successfully');
      } else {
        ResponseHelper::error('Failed to delete attendance record', 500);
      }
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Get attendance by student
   * GET /api/attendance/student/{student_id}
   */
  public function getByStudent(int $student_id): void
  {
    try {
      if (!$student_id) {
        ResponseHelper::error('Student ID is required', 400);
        return;
      }

      $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
      $attendance = $this->attendanceModel->getByStudent($student_id, $limit);
      ResponseHelper::success($attendance, 'Student attendance retrieved successfully');
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Get attendance by class
   * GET /api/attendance/class/{class_id}?date=2024-01-15
   */
  public function getByClass(int $class_id): void
  {
    try {
      if (!$class_id) {
        ResponseHelper::error('Class ID is required', 400);
        return;
      }

      $date = $_GET['date'] ?? date('Y-m-d');

      if (!ValidationHelper::validateDate($date)) {
        ResponseHelper::error('Invalid date format. Use YYYY-MM-DD', 400);
        return;
      }

      $attendance = $this->attendanceModel->getByClass($class_id, $date);
      ResponseHelper::success($attendance, 'Class attendance retrieved successfully');
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Get attendance summary
   * GET /api/attendance/summary/class/{class_id}?month=2024-01
   */
  public function getSummary(int $class_id): void
  {
    try {
      if (!$class_id) {
        ResponseHelper::error('Class ID is required', 400);
        return;
      }

      $month = $_GET['month'] ?? date('Y-m');

      // Validate month format
      if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        ResponseHelper::error('Invalid month format. Use YYYY-MM', 400);
        return;
      }

      $summary = $this->attendanceModel->getSummary($class_id, $month);
      ResponseHelper::success($summary, 'Attendance summary retrieved successfully');
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Get attendance statistics
   * GET /api/attendance/stats?class_id=1&start_date=2024-01-01&end_date=2024-01-31
   */
  public function getStats(): void
  {
    try {
      $filters = [];

      if (isset($_GET['class_id'])) {
        $filters['class_id'] = (int)$_GET['class_id'];
      }
      if (isset($_GET['start_date'])) {
        if (!ValidationHelper::validateDate($_GET['start_date'])) {
          ResponseHelper::error('Invalid start_date format. Use YYYY-MM-DD', 400);
          return;
        }
        $filters['start_date'] = $_GET['start_date'];
      }
      if (isset($_GET['end_date'])) {
        if (!ValidationHelper::validateDate($_GET['end_date'])) {
          ResponseHelper::error('Invalid end_date format. Use YYYY-MM-DD', 400);
          return;
        }
        $filters['end_date'] = $_GET['end_date'];
      }

      $stats = $this->attendanceModel->getStats($filters);
      ResponseHelper::success($stats, 'Attendance statistics retrieved successfully');
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }

  /**
   * Mark attendance for entire class (quick mark)
   * POST /api/attendance/class/mark
   * Body: { class_id, date, status, absent_students, late_students }
   */
  public function markClassAttendance(): void
  {
    try {
      $data = json_decode(file_get_contents('php://input'), true);

      if ($data === null) {
        ResponseHelper::error('Invalid JSON data', 400);
        return;
      }

      // Validate required fields
      if (!isset($data['class_id']) || !isset($data['date'])) {
        ResponseHelper::error('Missing required fields: class_id, date', 400);
        return;
      }

      // Validate date format
      if (!ValidationHelper::validateDate($data['date'])) {
        ResponseHelper::error('Invalid date format. Use YYYY-MM-DD', 400);
        return;
      }

      // Get all students in class
      $students = $this->attendanceModel->getClassStudents((int)$data['class_id']);

      if (empty($students)) {
        ResponseHelper::error('No students found in this class', 404);
        return;
      }

      $defaultStatus = $data['status'] ?? 'present';
      $absentStudents = $data['absent_students'] ?? [];
      $lateStudents = $data['late_students'] ?? [];
      $excusedStudents = $data['excused_students'] ?? [];

      $successCount = 0;

      foreach ($students as $student) {
        $status = $defaultStatus;

        if (in_array($student['id'], $absentStudents)) {
          $status = 'absent';
        } elseif (in_array($student['id'], $lateStudents)) {
          $status = 'late';
        } elseif (in_array($student['id'], $excusedStudents)) {
          $status = 'excused';
        }

        $attendanceData = [
          'student_id' => $student['id'],
          'class_id' => (int)$data['class_id'],
          'date' => $data['date'],
          'status' => $status,
          'remarks' => $data['remarks'] ?? null
        ];

        // Check if attendance already marked
        if ($this->attendanceModel->isAttendanceMarked($student['id'], $data['date'])) {
          // Update existing
          $existing = $this->attendanceModel->getByStudentAndDate($student['id'], $data['date']);
          if ($existing) {
            $this->attendanceModel->update($existing['id'], ['status' => $status]);
            $successCount++;
          }
        } else {
          // Create new
          if ($this->attendanceModel->create($attendanceData)) {
            $successCount++;
          }
        }
      }

      ResponseHelper::success([
        'total_students' => count($students),
        'marked_count' => $successCount
      ], "Class attendance marked successfully for $successCount students");
    } catch (Exception $e) {
      ResponseHelper::error($e->getMessage(), 500);
    }
  }
}
