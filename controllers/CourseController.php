<?php

namespace App\Controllers;

use App\Models\CourseModel;
use InvalidArgumentException;
use Throwable;

class CourseController
{
    public function __construct(private readonly CourseModel $courses = new CourseModel()) {}

    public function getTeacherCourses(int $teacherId, bool $publishedOnly = false): array
    {
        try {
            return $this->courses->findByTeacher($teacherId, $publishedOnly);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function create(array $payload, int $teacherId): array
    {
        try {
            $this->assertCreatePayload($payload);

            $courseId = $this->courses->create([
                'teacher_id' => $teacherId,
                'title' => trim($payload['title']),
                'description' => trim($payload['description'] ?? ''),
                'level' => $payload['level'],
                'duration' => (int) $payload['duration'],
                'price' => (float) $payload['price'],
                'lesson_type' => $payload['lesson_type'],
                'max_students' => $payload['lesson_type'] === 'group' ? (int) ($payload['max_students'] ?? null) : null,
                'required_material' => trim($payload['required_material'] ?? ''),
                'is_published' => isset($payload['is_published']) && $payload['is_published'] === '1',
            ]);

            return $this->success('Cours créé avec succès.', ['course_id' => $courseId]);
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function update(int $courseId, int $teacherId, array $payload): array
    {
        try {
            $data = [];
            if (isset($payload['title'])) $data['title'] = trim($payload['title']);
            if (isset($payload['description'])) $data['description'] = trim($payload['description']);
            if (isset($payload['level'])) $data['level'] = $payload['level'];
            if (isset($payload['duration'])) $data['duration'] = (int) $payload['duration'];
            if (isset($payload['price'])) $data['price'] = (float) $payload['price'];
            if (isset($payload['lesson_type'])) $data['lesson_type'] = $payload['lesson_type'];
            if (isset($payload['max_students'])) {
                $data['max_students'] = $payload['lesson_type'] === 'group' ? (int) $payload['max_students'] : null;
            }
            if (isset($payload['required_material'])) $data['required_material'] = trim($payload['required_material']);
            if (isset($payload['is_published'])) $data['is_published'] = $payload['is_published'] === '1';

            $updated = $this->courses->update($courseId, $teacherId, $data);
            if ($updated) {
                return $this->success('Cours mis à jour avec succès.');
            }
            return $this->error('Aucune modification effectuée.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function delete(int $courseId, int $teacherId): array
    {
        try {
            $deleted = $this->courses->delete($courseId, $teacherId);
            if ($deleted) {
                return $this->success('Cours supprimé.');
            }
            return $this->error('Cours introuvable ou vous n\'avez pas les droits.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function duplicate(int $courseId, int $teacherId): array
    {
        try {
            $newCourseId = $this->courses->duplicate($courseId, $teacherId);
            if ($newCourseId) {
                return $this->success('Cours dupliqué avec succès.', ['course_id' => $newCourseId]);
            }
            return $this->error('Impossible de dupliquer le cours.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    private function assertCreatePayload(array $payload): void
    {
        if (empty($payload['title'])) {
            throw new InvalidArgumentException('Le titre du cours est requis.');
        }
        if (empty($payload['duration']) || (int) $payload['duration'] <= 0) {
            throw new InvalidArgumentException('La durée doit être supérieure à 0.');
        }
        if (empty($payload['price']) || (float) $payload['price'] < 0) {
            throw new InvalidArgumentException('Le prix doit être positif.');
        }
        if (!in_array($payload['level'] ?? '', ['beginner', 'intermediate', 'advanced'])) {
            throw new InvalidArgumentException('Niveau invalide.');
        }
        if (!in_array($payload['lesson_type'] ?? '', ['individual', 'group'])) {
            throw new InvalidArgumentException('Type de cours invalide.');
        }
        if ($payload['lesson_type'] === 'group' && (empty($payload['max_students']) || (int) $payload['max_students'] < 2)) {
            throw new InvalidArgumentException('Les cours en groupe nécessitent au moins 2 étudiants.');
        }
    }

    private function success(string $message, array $data = []): array
    {
        return [true, $message, $data];
    }

    private function error(string $message): array
    {
        return [false, $message];
    }
}

