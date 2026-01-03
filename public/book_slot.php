<?php
require_once __DIR__ . '/../bootstrap.php';

use App\Models\AppointmentModel;

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$studentId = $_SESSION['user_id'] ?? null;
if (!$studentId) {
    $response['message'] = 'You must be logged in to book a slot.';
    echo json_encode($response);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$appointmentId = $data['appointment_id'] ?? null;

if (!$appointmentId) {
    $response['message'] = 'Appointment ID is required.';
    echo json_encode($response);
    exit;
}

try {
    $appointmentModel = new AppointmentModel();
    $success = $appointmentModel->book((int)$appointmentId, (int)$studentId);

    if ($success) {
        $response['success'] = true;
        $response['message'] = 'Slot booked successfully.';
    } else {
        $response['message'] = 'This slot is no longer available.';
    }
} catch (Exception $e) {
    // In a real app, you would log this error.
    $response['message'] = 'A server error occurred. Please try again later.';
}

echo json_encode($response);
