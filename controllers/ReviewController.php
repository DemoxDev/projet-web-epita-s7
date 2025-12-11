<?php

namespace App\Controllers;

use App\Models\ReviewModel;
use Throwable;

class ReviewController
{
    public function __construct(private readonly ReviewModel $reviews = new ReviewModel()) {}

    public function getTeacherReviews(int $teacherId): array
    {
        try {
            return $this->reviews->findByTeacher($teacherId);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getStats(int $teacherId): array
    {
        try {
            return [
                'average' => $this->reviews->getAverageRating($teacherId),
                'count' => $this->reviews->getRatingCount($teacherId),
                'distribution' => $this->reviews->getRatingDistribution($teacherId),
            ];
        } catch (Throwable $e) {
            return ['average' => 0, 'count' => 0, 'distribution' => []];
        }
    }

    public function addResponse(int $reviewId, int $teacherId, string $response): array
    {
        try {
            if (empty(trim($response))) {
                return $this->error('La réponse ne peut pas être vide.');
            }

            $updated = $this->reviews->addResponse($reviewId, $teacherId, trim($response));
            if ($updated) {
                return $this->success('Réponse ajoutée avec succès.');
            }
            return $this->error('Avis introuvable ou vous n\'avez pas les droits.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    private function success(string $message): array
    {
        return [true, $message];
    }

    private function error(string $message): array
    {
        return [false, $message];
    }
}

