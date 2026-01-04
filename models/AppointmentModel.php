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
                   COUNT(DISTINCT ce.id) as enrolled_count,
                   (SELECT COUNT(*) FROM appointments a2 
                    WHERE a2.recurrence_group_id = a.recurrence_group_id 
                    AND a2.recurrence_group_id IS NOT NULL
                    AND a2.teacher_id = a.teacher_id) as recurrence_count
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
        $results = $stmt->fetchAll() ?: [];
        
        // Ensure recurrence_count is set to 0 if recurrence_group_id is null
        foreach ($results as &$result) {
            if (empty($result['recurrence_group_id'])) {
                $result['recurrence_count'] = 0;
            }
        }
        
        return $results;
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

    public function book(int $appointmentId, int $studentId): bool
    {
        $pdo = getDbConnection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT status FROM appointments WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $appointmentId]);
            $status = $stmt->fetchColumn();

            if ($status !== 'open') {
                $pdo->rollBack();
                return false; // Slot already booked or cancelled
            }

            $updateStmt = $pdo->prepare('UPDATE appointments SET student_id = :student_id, status = :status WHERE id = :id');
            $updateStmt->execute([
                'student_id' => $studentId,
                'status' => 'booked',
                'id' => $appointmentId,
            ]);

            $pdo->commit();
            return true;
        } catch (\Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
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

    public function findByStudent(int $studentId): array
    {
        $stmt = getDbConnection()->prepare('
            SELECT a.*, u.name as teacher_name
            FROM appointments a
            JOIN users u ON a.teacher_id = u.id
            WHERE a.student_id = :student_id
            ORDER BY a.start_time DESC
        ');
        $stmt->execute(['student_id' => $studentId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function findUpcomingByStudent(int $studentId, int $limit = 3): array
    {
        $stmt = getDbConnection()->prepare('
            SELECT a.*, u.name as teacher_name
            FROM appointments a
            JOIN users u ON a.teacher_id = u.id
            WHERE a.student_id = :student_id AND a.start_time > NOW() AND a.status = \'booked\'
            ORDER BY a.start_time ASC
            LIMIT :limit
        ');
        $stmt->bindValue(':student_id', $studentId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function create(array $data): int
    {
        $stmt = getDbConnection()->prepare('
            INSERT INTO appointments (teacher_id, course_id, recurrence_group_id, start_time, end_time, max_students, status)
            VALUES (:teacher_id, :course_id, :recurrence_group_id, :start_time, :end_time, :max_students, :status)
        ');
        $stmt->execute([
            'teacher_id' => $data['teacher_id'],
            'course_id' => $data['course_id'] ?? null,
            'recurrence_group_id' => $data['recurrence_group_id'] ?? null,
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

    public function countByRecurrenceGroup(string $recurrenceGroupId, int $teacherId): int
    {
        $stmt = getDbConnection()->prepare('
            SELECT COUNT(*) as count
            FROM appointments
            WHERE recurrence_group_id = :recurrence_group_id AND teacher_id = :teacher_id
        ');
        $stmt->execute([
            'recurrence_group_id' => $recurrenceGroupId,
            'teacher_id' => $teacherId,
        ]);
        $result = $stmt->fetch();
        return (int) ($result['count'] ?? 0);
    }

    public function deleteByRecurrenceGroup(string $recurrenceGroupId, int $teacherId): int
    {
        $stmt = getDbConnection()->prepare('
            DELETE FROM appointments
            WHERE recurrence_group_id = :recurrence_group_id AND teacher_id = :teacher_id
        ');
        $stmt->execute([
            'recurrence_group_id' => $recurrenceGroupId,
            'teacher_id' => $teacherId,
        ]);
        return $stmt->rowCount();
    }
}

