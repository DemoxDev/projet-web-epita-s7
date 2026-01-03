<?php

namespace App\Models;

use PDO;

use function App\Config\getDbConnection;

class ReviewModel
{
    public function getReviewsByTeacherId(int $teacherId): array
    {
        $stmt = getDbConnection()->prepare('SELECT * FROM reviews WHERE teacher_id = :teacher_id ORDER BY created_at DESC');
        $stmt->execute(['teacher_id' => $teacherId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAverageRatingByTeacherId(int $teacherId): float
    {
        $stmt = getDbConnection()->prepare('SELECT AVG(rating) as average_rating FROM reviews WHERE teacher_id = :teacher_id');
        $stmt->execute(['teacher_id' => $teacherId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (float) ($result['average_rating'] ?? 0.0);
    }

    public function create(array $data): int
    {
        $stmt = getDbConnection()->prepare('INSERT INTO reviews (student_id, teacher_id, rating, comment, created_at) VALUES (:student_id, :teacher_id, :rating, :comment, NOW())');
        $stmt->execute([
            'student_id' => $data['student_id'],
            'teacher_id' => $data['teacher_id'],
            'rating' => $data['rating'],
            'comment' => $data['comment'],
        ]);

        return (int) getDbConnection()->lastInsertId();
    }

    public function hasStudentCompletedLessonWithTeacher(int $studentId, int $teacherId): bool
    {
        $stmt = getDbConnection()->prepare('SELECT COUNT(*) FROM appointments WHERE student_id = :student_id AND teacher_id = :teacher_id AND status = :status AND end_time < NOW()');
        $stmt->execute([
            'student_id' => $studentId,
            'teacher_id' => $teacherId,
            'status' => 'booked', // Assuming 'booked' means completed after end_time has passed
        ]);
        return $stmt->fetchColumn() > 0;
    }
}