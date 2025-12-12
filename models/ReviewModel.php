<?php

namespace App\Models;

use function App\Config\getDbConnection;

class ReviewModel
{
    public function findByTeacher(int $teacherId): array
    {
        $stmt = getDbConnection()->prepare('
            SELECT r.*, u.name as student_name, u.email as student_email
            FROM reviews r
            INNER JOIN users u ON r.student_id = u.id
            WHERE r.teacher_id = :teacher_id
            ORDER BY r.created_at DESC
        ');
        $stmt->execute(['teacher_id' => $teacherId]);
        return $stmt->fetchAll() ?: [];
    }

    public function getAverageRating(int $teacherId): float
    {
        $stmt = getDbConnection()->prepare('
            SELECT AVG(rating) as average
            FROM reviews
            WHERE teacher_id = :teacher_id
        ');
        $stmt->execute(['teacher_id' => $teacherId]);
        $result = $stmt->fetch();
        return round((float) ($result['average'] ?? 0), 2);
    }

    public function getRatingCount(int $teacherId): int
    {
        $stmt = getDbConnection()->prepare('
            SELECT COUNT(*) as count
            FROM reviews
            WHERE teacher_id = :teacher_id
        ');
        $stmt->execute(['teacher_id' => $teacherId]);
        $result = $stmt->fetch();
        return (int) ($result['count'] ?? 0);
    }

    public function getRatingDistribution(int $teacherId): array
    {
        $stmt = getDbConnection()->prepare('
            SELECT rating, COUNT(*) as count
            FROM reviews
            WHERE teacher_id = :teacher_id
            GROUP BY rating
            ORDER BY rating DESC
        ');
        $stmt->execute(['teacher_id' => $teacherId]);
        return $stmt->fetchAll() ?: [];
    }

    public function addResponse(int $reviewId, int $teacherId, string $response): bool
    {
        $stmt = getDbConnection()->prepare('
            UPDATE reviews 
            SET teacher_response = :response, response_date = NOW()
            WHERE id = :id AND teacher_id = :teacher_id
        ');
        $stmt->execute([
            'response' => $response,
            'id' => $reviewId,
            'teacher_id' => $teacherId,
        ]);

        return $stmt->rowCount() > 0;
    }
}

