<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../bootstrap.php';

use App\Models\AppointmentModel;
use App\Includes\Layout;

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$studentId = (int)$_SESSION['user_id'];
$appointmentModel = new AppointmentModel();

// Handle absence signal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signal_absence'])) {
    $appointmentId = (int)$_POST['appointment_id'];
    // Basic check to ensure the student owns this appointment
    $appointments = $appointmentModel->findByStudent($studentId);
    $isOwner = false;
    foreach($appointments as $appointment) {
        if($appointment['id'] == $appointmentId) {
            $isOwner = true;
            break;
        }
    }

    if ($isOwner) {
        $appointmentModel->updateStatus($appointmentId, 'absent');
    }
    // Redirect to the same page to prevent form resubmission
    header('Location: my_schedule.php');
    exit;
}

$appointments = $appointmentModel->findByStudent($studentId);

$pageTitle = 'Mon planning';
Layout::renderHeader($pageTitle);
?>

<div class="container mt-5">
    <h1 class="mb-4">Mon planning</h1>

    <div class="card">
        <div class="card-header">
            Mes cours
        </div>
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Professeur</th>
                        <th>Date et heure</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appointments)): ?>
                        <tr>
                            <td colspan="4" class="text-center">Vous n'avez aucun cours programmé.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($appointment['teacher_name']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($appointment['start_time'])); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        switch ($appointment['status']) {
                                            case 'booked': echo 'success'; break;
                                            case 'cancelled': echo 'danger'; break;
                                            case 'absent': echo 'warning'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>">
                                        <?php echo htmlspecialchars($appointment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($appointment['status'] === 'booked' && new DateTime($appointment['start_time']) > new DateTime()): ?>
                                        <form method="POST" action="my_schedule.php" onsubmit="return confirm('Êtes-vous sûr de vouloir signaler votre absence ?');">
                                            <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                            <button type="submit" name="signal_absence" class="btn btn-sm btn-warning">Signaler une absence</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
Layout::renderFooter();
?>
