<?php

namespace App\Models;

use function App\Config\getDbConnection;

class CourseModel
{
    public function findByTeacher(int $teacherId, bool $publishedOnly = false): array
    {
        $sql = '
            SELECT * FROM courses
            WHERE teacher_id = :teacher_id
        ';
        
        if ($publishedOnly) {
            $sql .= ' AND is_published = TRUE';
        }
        
        $sql .= ' ORDER BY created_at DESC';
        
        $stmt = getDbConnection()->prepare($sql);
        $stmt->execute(['teacher_id' => $teacherId]);
        return $stmt->fetchAll() ?: [];
    }

    public function findById(int $courseId, int $teacherId): ?array
    {
        $stmt = getDbConnection()->prepare('
            SELECT * FROM courses
            WHERE id = :id AND teacher_id = :teacher_id
        ');
        $stmt->execute([
            'id' => $courseId,
            'teacher_id' => $teacherId,
        ]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = getDbConnection()->prepare('
            INSERT INTO courses (teacher_id, title, description, level, duration, price, lesson_type, max_students, required_material, is_published)
            VALUES (:teacher_id, :title, :description, :level, :duration, :price, :lesson_type, :max_students, :required_material, :is_published)
        ');
        $stmt->execute([
            'teacher_id' => $data['teacher_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'level' => $data['level'],
            'duration' => $data['duration'],
            'price' => $data['price'],
            'lesson_type' => $data['lesson_type'],
            'max_students' => $data['max_students'] ?? null,
            'required_material' => $data['required_material'] ?? null,
            'is_published' => $data['is_published'] ?? true,
        ]);

        return (int) getDbConnection()->lastInsertId();
    }

    public function update(int $courseId, int $teacherId, array $data): bool
    {
        $fields = [];
        $params = ['id' => $courseId, 'teacher_id' => $teacherId];

        foreach (['title', 'description', 'level', 'duration', 'price', 'lesson_type', 'max_students', 'required_material', 'is_published'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE courses SET ' . implode(', ', $fields) . ' WHERE id = :id AND teacher_id = :teacher_id';
        $stmt = getDbConnection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $courseId, int $teacherId): bool
    {
        $stmt = getDbConnection()->prepare('
            DELETE FROM courses WHERE id = :id AND teacher_id = :teacher_id
        ');
        $stmt->execute([
            'id' => $courseId,
            'teacher_id' => $teacherId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function duplicate(int $courseId, int $teacherId): ?int
    {
        $course = $this->findById($courseId, $teacherId);
        if (!$course) {
            return null;
        }

        $newData = [
            'teacher_id' => $teacherId,
            'title' => $course['title'] . ' (Copie)',
            'description' => $course['description'],
            'level' => $course['level'],
            'duration' => $course['duration'],
            'price' => $course['price'],
            'lesson_type' => $course['lesson_type'],
            'max_students' => $course['max_students'],
            'required_material' => $course['required_material'],
            'is_published' => false,
        ];

        return $this->create($newData);
    }

    public function getEnrolledStudentsCount(int $courseId): int
    {
        $stmt = getDbConnection()->prepare('
            SELECT COUNT(DISTINCT ce.student_id) as count
            FROM course_enrollments ce
            INNER JOIN appointments a ON ce.appointment_id = a.id
            WHERE a.course_id = :course_id AND ce.status IN ("approved", "pending")
        ');
        $stmt->execute(['course_id' => $courseId]);
        $result = $stmt->fetch();
        return (int) ($result['count'] ?? 0);
    }
}

