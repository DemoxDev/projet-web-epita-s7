<?php

namespace App\Controllers;

use App\Models\EnrollmentModel;
use InvalidArgumentException;
use Throwable;

class EnrollmentController
{
    public function __construct(private readonly EnrollmentModel $enrollments = new EnrollmentModel()) {}

    public function getAppointmentEnrollments(int $appointmentId): array
    {
        try {
            return $this->enrollments->findByAppointment($appointmentId);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getTeacherEnrollments(int $teacherId, ?string $status = null): array
    {
        try {
            return $this->enrollments->findByTeacher($teacherId, $status);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function approve(int $enrollmentId): array
    {
        try {
            $this->enrollments->updateStatus($enrollmentId, 'approved');
            return $this->success('Inscription approuvée.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function reject(int $enrollmentId): array
    {
        try {
            $this->enrollments->updateStatus($enrollmentId, 'rejected');
            return $this->success('Inscription rejetée.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function markAttendance(int $enrollmentId, string $attendanceStatus, ?string $notes = null): array
    {
        try {
            if (!in_array($attendanceStatus, ['present', 'absent', 'pending'])) {
                throw new InvalidArgumentException('Statut de présence invalide.');
            }
            $this->enrollments->updateAttendance($enrollmentId, $attendanceStatus, $notes);
            return $this->success('Présence mise à jour.');
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function updateNotes(int $enrollmentId, string $notes): array
    {
        try {
            $this->enrollments->updateNotes($enrollmentId, $notes);
            return $this->success('Notes mises à jour.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function remove(int $enrollmentId): array
    {
        try {
            $deleted = $this->enrollments->delete($enrollmentId);
            if ($deleted) {
                return $this->success('Étudiant retiré du créneau.');
            }
            return $this->error('Inscription introuvable.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function getPendingCount(int $teacherId): int
    {
        try {
            return $this->enrollments->getPendingCount($teacherId);
        } catch (Throwable $e) {
            return 0;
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

