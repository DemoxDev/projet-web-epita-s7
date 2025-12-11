<?php

namespace App\Models;

use function App\Config\getDbConnection;

class AppointmentModel
{
    public function findByTeacher(int $teacherId, ?string $status = null, ?int $courseId = null): array
    {
        $sql = '
            SELECT a.*, 
                   c.title as course_title,
                   u.name as student_name, 
                   u.email as student_email,
                   COUNT(ce.id) as enrolled_count
            FROM appointments a
            LEFT JOIN courses c ON a.course_id = c.id
            LEFT JOIN users u ON a.student_id = u.id
            LEFT JOIN course_enrollments ce ON ce.appointment_id = a.id AND ce.status IN ("approved", "pending")
            WHERE a.teacher_id = :teacher_id
        ';

        $params = ['teacher_id' => $teacherId];

        if ($status) {
            $sql .= ' AND a.status = :status';
            $params['status'] = $status;
        }

        if ($courseId) {
            $sql .= ' AND a.course_id = :course_id';
            $params['course_id'] = $courseId;
        }

        $sql .= ' GROUP BY a.id ORDER BY a.start_time ASC';

        $stmt = getDbConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function findById(int $appointmentId, int $teacherId): ?array
    {
        $stmt = getDbConnection()->prepare('
            SELECT a.*, c.title as course_title
            FROM appointments a
            LEFT JOIN courses c ON a.course_id = c.id
            WHERE a.id = :id AND a.teacher_id = :teacher_id
        ');
        $stmt->execute([
            'id' => $appointmentId,
            'teacher_id' => $teacherId,
        ]);
        return $stmt->fetch() ?: null;
    }

    public function findUpcoming(int $teacherId, int $limit = 10): array
    {
        $stmt = getDbConnection()->prepare('
            SELECT a.*, c.title as course_title
            FROM appointments a
            LEFT JOIN courses c ON a.course_id = c.id
            WHERE a.teacher_id = :teacher_id 
            AND a.start_time >= NOW()
            AND a.status IN ("open", "booked")
            ORDER BY a.start_time ASC
            LIMIT :limit
        ');
        $stmt->bindValue(':teacher_id', $teacherId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function create(array $data): int
    {
        $stmt = getDbConnection()->prepare('
            INSERT INTO appointments (teacher_id, course_id, start_time, end_time, max_students, status)
            VALUES (:teacher_id, :course_id, :start_time, :end_time, :max_students, :status)
        ');
        $stmt->execute([
            'teacher_id' => $data['teacher_id'],
            'course_id' => $data['course_id'] ?? null,
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'max_students' => $data['max_students'] ?? null,
            'status' => $data['status'] ?? 'open',
        ]);

        return (int) getDbConnection()->lastInsertId();
    }

    public function updateStatus(int $appointmentId, string $status): void
    {
        $stmt = getDbConnection()->prepare('
            UPDATE appointments 
            SET status = :status 
            WHERE id = :id
        ');
        $stmt->execute([
            'status' => $status,
            'id' => $appointmentId,
        ]);
    }

    public function delete(int $appointmentId, int $teacherId): bool
    {
        $stmt = getDbConnection()->prepare('
            DELETE FROM appointments 
            WHERE id = :id AND teacher_id = :teacher_id
        ');
        $stmt->execute([
            'id' => $appointmentId,
            'teacher_id' => $teacherId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getStats(int $teacherId): array
    {
        $stmt = getDbConnection()->prepare('
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = "open" THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN status = "booked" THEN 1 ELSE 0 END) as booked_count,
                SUM(CASE WHEN start_time >= NOW() AND status IN ("open", "booked") THEN 1 ELSE 0 END) as upcoming_count
            FROM appointments
            WHERE teacher_id = :teacher_id
        ');
        $stmt->execute(['teacher_id' => $teacherId]);
        return $stmt->fetch() ?: [];
    }
}

