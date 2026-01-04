<?php
require_once __DIR__ . '/../bootstrap.php';

use App\Models\AppointmentModel;

header('Content-Type: application/json');

$teacherId = filter_input(INPUT_GET, 'teacher_id', FILTER_VALIDATE_INT);

if (!$teacherId) {
    echo json_encode([]);
    exit;
}

$appointmentModel = new AppointmentModel();
$appointments = $appointmentModel->findByTeacher($teacherId);

$events = [];
foreach ($appointments as $appointment) {
    // For student view, we only care about 'open' vs 'booked'
    $isAvailable = $appointment['status'] === 'open' && (is_null($appointment['student_id']) || $appointment['student_id'] === '');

    $events[] = [
        'id' => $appointment['id'],
        'title' => $isAvailable ? 'Disponible' : 'Réservé',
        'start' => $appointment['start_time'],
        'end' => $appointment['end_time'],
        'extendedProps' => [
            'status' => $isAvailable ? 'available' : 'booked'
        ]
    ];
}

echo json_encode($events);
