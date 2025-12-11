<?php

namespace App\Models;

use function App\Config\getDbConnection;

class EnrollmentModel
{
    public function findByAppointment(int $appointmentId): array
    {
        $stmt = getDbConnection()->prepare('
            SELECT ce.*, u.name as student_name, u.email as student_email
            FROM course_enrollments ce
            INNER JOIN users u ON ce.student_id = u.id
            WHERE ce.appointment_id = :appointment_id
            ORDER BY ce.created_at ASC
        ');
        $stmt->execute(['appointment_id' => $appointmentId]);
        return $stmt->fetchAll() ?: [];
    }

    public function findByTeacher(int $teacherId, ?string $status = null): array
    {
        $sql = '
            SELECT ce.*, 
                   u.name as student_name, 
                   u.email as student_email,
                   a.start_time,
                   a.end_time,
                   c.title as course_title
            FROM course_enrollments ce
            INNER JOIN users u ON ce.student_id = u.id
            INNER JOIN appointments a ON ce.appointment_id = a.id
            LEFT JOIN courses c ON a.course_id = c.id
            WHERE a.teacher_id = :teacher_id
        ';

        $params = ['teacher_id' => $teacherId];

        if ($status) {
            $sql .= ' AND ce.status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY a.start_time ASC';

        $stmt = getDbConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function create(int $appointmentId, int $studentId): int
    {
        $stmt = getDbConnection()->prepare('
            INSERT INTO course_enrollments (appointment_id, student_id, status)
            VALUES (:appointment_id, :student_id, "pending")
            ON DUPLICATE KEY UPDATE status = "pending"
        ');
        $stmt->execute([
            'appointment_id' => $appointmentId,
            'student_id' => $studentId,
        ]);

        return (int) getDbConnection()->lastInsertId();
    }

    public function updateStatus(int $enrollmentId, string $status): void
    {
        $stmt = getDbConnection()->prepare('
            UPDATE course_enrollments 
            SET status = :status 
            WHERE id = :id
        ');
        $stmt->execute([
            'status' => $status,
            'id' => $enrollmentId,
        ]);
    }

    public function updateAttendance(int $enrollmentId, string $attendanceStatus, ?string $notes = null): void
    {
        $stmt = getDbConnection()->prepare('
            UPDATE course_enrollments 
            SET attendance_status = :attendance_status, notes = :notes
            WHERE id = :id
        ');
        $stmt->execute([
            'attendance_status' => $attendanceStatus,
            'notes' => $notes,
            'id' => $enrollmentId,
        ]);
    }

    public function updateNotes(int $enrollmentId, string $notes): void
    {
        $stmt = getDbConnection()->prepare('
            UPDATE course_enrollments 
            SET notes = :notes 
            WHERE id = :id
        ');
        $stmt->execute([
            'notes' => $notes,
            'id' => $enrollmentId,
        ]);
    }

    public function delete(int $enrollmentId): bool
    {
        $stmt = getDbConnection()->prepare('
            DELETE FROM course_enrollments WHERE id = :id
        ');
        $stmt->execute(['id' => $enrollmentId]);
        return $stmt->rowCount() > 0;
    }

    public function getPendingCount(int $teacherId): int
    {
        $stmt = getDbConnection()->prepare('
            SELECT COUNT(*) as count
            FROM course_enrollments ce
            INNER JOIN appointments a ON ce.appointment_id = a.id
            WHERE a.teacher_id = :teacher_id AND ce.status = "pending"
        ');
        $stmt->execute(['teacher_id' => $teacherId]);
        $result = $stmt->fetch();
        return (int) ($result['count'] ?? 0);
    }
}

