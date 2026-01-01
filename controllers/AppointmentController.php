<?php

namespace App\Controllers;

use App\Models\AppointmentModel;
use App\Models\CourseModel;
use InvalidArgumentException;
use Throwable;

class AppointmentController
{
    public function __construct(
        private readonly AppointmentModel $appointments = new AppointmentModel(),
        private readonly CourseModel $courses = new CourseModel()
    ) {}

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

            // Calculate duration to maintain it across recurrences
            $startDateTime = new \DateTime($startTime);
            $endDateTime = new \DateTime($endTime);
            $duration = $startDateTime->diff($endDateTime);

            // Get max_students from course if course is selected and max_students not provided
            $maxStudents = null;
            if (!empty($payload['course_id'])) {
                $courseId = (int) $payload['course_id'];
                $course = $this->courses->findById($courseId, $teacherId);
                if ($course && $course['lesson_type'] === 'group') {
                    $maxStudents = $course['max_students'] ?? null;
                }
            }
            // Allow override if max_students is explicitly provided (for backwards compatibility)
            if (!empty($payload['max_students'])) {
                $maxStudents = (int) $payload['max_students'];
            }

            $appointmentData = [
                'teacher_id' => $teacherId,
                'course_id' => !empty($payload['course_id']) ? (int) $payload['course_id'] : null,
                'max_students' => $maxStudents,
                'status' => 'open',
            ];

            // Check if recurrence is enabled
            $repeats = !empty($payload['repeats']) && $payload['repeats'] === '1';
            
            if ($repeats) {
                // Generate a unique recurrence group ID for this recurrence series
                $recurrenceGroupId = bin2hex(random_bytes(32)); // 64 character hex string
                $appointmentData['recurrence_group_id'] = $recurrenceGroupId;
                
                $occurrences = $this->generateRecurringDates($startDateTime, $payload);
                $createdCount = 0;
                
                foreach ($occurrences as $occurrenceStart) {
                    $occurrenceEnd = clone $occurrenceStart;
                    $occurrenceEnd->add($duration);
                    
                    $this->appointments->create(array_merge($appointmentData, [
                        'start_time' => $occurrenceStart->format('Y-m-d H:i:s'),
                        'end_time' => $occurrenceEnd->format('Y-m-d H:i:s'),
                    ]));
                    $createdCount++;
                }
                
                return $this->success(sprintf('%d créneau(x) créé(s) avec succès.', $createdCount));
            } else {
                // Single appointment (no recurrence group)
                $this->appointments->create(array_merge($appointmentData, [
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                ]));
                
                return $this->success('Créneau créé avec succès.');
            }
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

    public function deleteRecurrenceGroup(string $recurrenceGroupId, int $teacherId): array
    {
        try {
            // Verify the recurrence group exists and belongs to this teacher
            $count = $this->appointments->countByRecurrenceGroup($recurrenceGroupId, $teacherId);
            if ($count === 0) {
                return $this->error('Aucun créneau trouvé pour cette série de récurrence.');
            }
            
            $deleted = $this->appointments->deleteByRecurrenceGroup($recurrenceGroupId, $teacherId);
            if ($deleted > 0) {
                return $this->success(sprintf('%d créneau(x) supprimé(s).', $deleted));
            }
            return $this->error('Aucun créneau n\'a pu être supprimé.');
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    /**
     * Generate recurring dates based on recurrence rules
     * 
     * @param \DateTime $startDate The starting date
     * @param array $payload The form payload containing recurrence parameters
     * @return \DateTime[] Array of DateTime objects for each occurrence
     */
    private function generateRecurringDates(\DateTime $startDate, array $payload): array
    {
        $frequency = $payload['repeat_frequency'] ?? 'week';
        $interval = isset($payload['repeat_interval']) ? (int) $payload['repeat_interval'] : 1;
        $endType = $payload['repeat_end_type'] ?? 'never';
        
        $occurrences = [];
        
        // Determine end condition
        $maxDate = null;
        $maxCount = null;
        
        if ($endType === 'on' && !empty($payload['repeat_end_date'])) {
            $maxDate = new \DateTime($payload['repeat_end_date']);
            $maxDate->setTime(23, 59, 59);
        } elseif ($endType === 'after' && !empty($payload['repeat_end_count'])) {
            $maxCount = (int) $payload['repeat_end_count'];
        }
        
        // For weekly recurrence, get selected days
        $selectedDays = [];
        if ($frequency === 'week' && !empty($payload['repeat_days'])) {
            $selectedDays = array_map('intval', (array) $payload['repeat_days']);
        }
        
        if ($frequency === 'day') {
            // Daily recurrence
            $currentDate = clone $startDate;
            
            while (count($occurrences) < 1000) {
                // Calculate days since start
                $daysSinceStart = (int) $startDate->diff($currentDate)->days;
                if ($daysSinceStart % $interval === 0) {
                    if ($maxDate && $currentDate > $maxDate) break;
                    if ($maxCount !== null && count($occurrences) >= $maxCount) break;
                    $occurrences[] = clone $currentDate;
                }
                $currentDate->modify('+1 day');
            }
            
        } elseif ($frequency === 'week') {
            // Weekly recurrence
            if (!empty($selectedDays)) {
                // Recur on specific days of the week
                // Start from the beginning of the week containing the start date
                $weekStart = clone $startDate;
                $dayOfWeek = (int) $weekStart->format('w'); // 0 = Sunday, 1 = Monday, etc.
                
                // Calculate days to go back to Sunday (start of week)
                $daysToSunday = $dayOfWeek;
                $weekStart->modify('-' . $daysToSunday . ' days');
                $weekStart->setTime(0, 0, 0);
                
                // Look ahead up to 2 years (104 weeks)
                for ($weekNum = 0; $weekNum < 104; $weekNum++) {
                    // Check if this week falls within the interval
                    if ($weekNum > 0 && ($weekNum % $interval !== 0)) {
                        continue;
                    }
                    
                    // Check each selected day in this week
                    foreach ($selectedDays as $targetDayOfWeek) {
                        $targetDate = clone $weekStart;
                        // Move to the target day of week
                        $targetDate->modify('+' . $targetDayOfWeek . ' days');
                        
                        // Add weeks for interval
                        if ($weekNum > 0) {
                            $targetDate->modify('+' . ($weekNum * 7) . ' days');
                        }
                        
                        // Copy time from start date
                        $targetDate->setTime(
                            (int) $startDate->format('H'),
                            (int) $startDate->format('i'),
                            (int) $startDate->format('s')
                        );
                        
                        // Skip if this date is before the start date
                        if ($targetDate < $startDate) {
                            continue;
                        }
                        
                        // Check end conditions
                        if ($maxDate && $targetDate > $maxDate) {
                            continue;
                        }
                        if ($maxCount !== null && count($occurrences) >= $maxCount) {
                            break 2;
                        }
                        
                        // Avoid duplicates
                        $key = $targetDate->format('Y-m-d H:i:s');
                        $isDuplicate = false;
                        foreach ($occurrences as $existing) {
                            if ($existing->format('Y-m-d H:i:s') === $key) {
                                $isDuplicate = true;
                                break;
                            }
                        }
                        if (!$isDuplicate) {
                            $occurrences[] = clone $targetDate;
                        }
                    }
                }
            } else {
                // No days selected, repeat every N weeks on the same day
                $currentDate = clone $startDate;
                // Include start date
                if ($maxDate === null || $currentDate <= $maxDate) {
                    if ($maxCount === null || count($occurrences) < $maxCount) {
                        $occurrences[] = clone $currentDate;
                    }
                }
                
                for ($i = 1; $i < 1000; $i++) {
                    $currentDate->modify('+' . ($interval * 7) . ' days');
                    
                    if ($maxDate && $currentDate > $maxDate) break;
                    if ($maxCount !== null && count($occurrences) >= $maxCount) break;
                    
                    $occurrences[] = clone $currentDate;
                }
            }
            
        } elseif ($frequency === 'month') {
            // Monthly recurrence
            $currentDate = clone $startDate;
            // Include start date
            if ($maxDate === null || $currentDate <= $maxDate) {
                if ($maxCount === null || count($occurrences) < $maxCount) {
                    $occurrences[] = clone $currentDate;
                }
            }
            
            for ($i = 1; $i < 1000; $i++) {
                $currentDate->modify('+' . $interval . ' month');
                
                if ($maxDate && $currentDate > $maxDate) break;
                if ($maxCount !== null && count($occurrences) >= $maxCount) break;
                
                $occurrences[] = clone $currentDate;
            }
            
        } elseif ($frequency === 'year') {
            // Yearly recurrence
            $currentDate = clone $startDate;
            // Include start date
            if ($maxDate === null || $currentDate <= $maxDate) {
                if ($maxCount === null || count($occurrences) < $maxCount) {
                    $occurrences[] = clone $currentDate;
                }
            }
            
            for ($i = 1; $i < 1000; $i++) {
                $currentDate->modify('+' . $interval . ' year');
                
                if ($maxDate && $currentDate > $maxDate) break;
                if ($maxCount !== null && count($occurrences) >= $maxCount) break;
                
                $occurrences[] = clone $currentDate;
            }
        }
        
        // Sort by date
        usort($occurrences, function($a, $b) {
            return $a <=> $b;
        });
        
        // Remove duplicates
        $uniqueOccurrences = [];
        $seen = [];
        foreach ($occurrences as $occurrence) {
            $key = $occurrence->format('Y-m-d H:i:s');
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $uniqueOccurrences[] = $occurrence;
            }
        }
        
        return array_slice($uniqueOccurrences, 0, $maxCount ?: 1000);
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

