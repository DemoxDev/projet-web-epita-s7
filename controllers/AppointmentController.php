<?php

namespace App\Controllers;

use App\Models\AppointmentModel;
use InvalidArgumentException;
use Throwable;

class AppointmentController
{
    public function __construct(private readonly AppointmentModel $appointments = new AppointmentModel()) {}

    public function getTeacherAppointments(int $teacherId, ?string $status = null, ?int $courseId = null): array
    {
        try {
            return $this->appointments->findByTeacher($teacherId, $status, $courseId);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getUpcoming(int $teacherId, int $limit = 10): array
    {
        try {
            return $this->appointments->findUpcoming($teacherId, $limit);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getStats(int $teacherId): array
    {
        try {
            return $this->appointments->getStats($teacherId);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function create(array $payload, int $teacherId): array
    {
        try {
            $this->assertCreatePayload($payload);
            
            $startTime = $payload['start_time'];
            $endTime = $payload['end_time'];

            if (strtotime($endTime) <= strtotime($startTime)) {
                throw new InvalidArgumentException('L\'heure de fin doit être après l\'heure de début.');
            }

            $this->appointments->create([
                'teacher_id' => $teacherId,
                'course_id' => !empty($payload['course_id']) ? (int) $payload['course_id'] : null,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'max_students' => !empty($payload['max_students']) ? (int) $payload['max_students'] : null,
                'status' => 'open',
            ]);

            return $this->success('Créneau créé avec succès.');
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function cancel(int $appointmentId, int $teacherId): array
    {
        try {
            $this->appointments->updateStatus($appointmentId, 'cancelled');
            return $this->success('Créneau annulé.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function delete(int $appointmentId, int $teacherId): array
    {
        try {
            $deleted = $this->appointments->delete($appointmentId, $teacherId);
            if ($deleted) {
                return $this->success('Créneau supprimé.');
            }
            return $this->error('Créneau introuvable ou vous n\'avez pas les droits.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    private function assertCreatePayload(array $payload): void
    {
        if (empty($payload['start_time']) || empty($payload['end_time'])) {
            throw new InvalidArgumentException('Les dates de début et de fin sont requises.');
        }

        if (!strtotime($payload['start_time']) || !strtotime($payload['end_time'])) {
            throw new InvalidArgumentException('Format de date invalide.');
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

