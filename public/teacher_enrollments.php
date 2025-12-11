<?php
declare(strict_types=1);

use App\Controllers\AppointmentController;
use App\Controllers\EnrollmentController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$teacherId = (int) $_SESSION['user_id'];
$enrollmentController = new EnrollmentController();
$appointmentController = new AppointmentController();
$message = null;
$isSuccess = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'approve':
                [$isSuccess, $message] = $enrollmentController->approve((int) ($_POST['enrollment_id'] ?? 0));
                break;
            case 'reject':
                [$isSuccess, $message] = $enrollmentController->reject((int) ($_POST['enrollment_id'] ?? 0));
                break;
            case 'mark_attendance':
                [$isSuccess, $message] = $enrollmentController->markAttendance(
                    (int) ($_POST['enrollment_id'] ?? 0),
                    $_POST['attendance_status'] ?? 'pending',
                    $_POST['notes'] ?? null
                );
                break;
            case 'update_notes':
                [$isSuccess, $message] = $enrollmentController->updateNotes(
                    (int) ($_POST['enrollment_id'] ?? 0),
                    $_POST['notes'] ?? ''
                );
                break;
            case 'remove':
                [$isSuccess, $message] = $enrollmentController->remove((int) ($_POST['enrollment_id'] ?? 0));
                break;
        }
    }
}

$appointmentId = isset($_GET['appointment_id']) ? (int) $_GET['appointment_id'] : null;
$appointments = $appointmentController->getTeacherAppointments($teacherId);

if ($appointmentId) {
    $enrollments = $enrollmentController->getAppointmentEnrollments($appointmentId);
    $selectedAppointment = null;
    foreach ($appointments as $apt) {
        if ($apt['id'] == $appointmentId) {
            $selectedAppointment = $apt;
            break;
        }
    }
} else {
    $enrollments = $enrollmentController->getTeacherEnrollments($teacherId);
    $selectedAppointment = null;
}

$pageTitle = 'Inscriptions des élèves';
Layout::renderHeader($pageTitle);
?>

<div class="row g-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0">Inscriptions des élèves</h1>
            <a href="teacher_dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>
    </div>

    <?php if ($message !== null): ?>
        <div class="col-12">
            <div class="alert <?php echo $isSuccess ? 'alert-success' : 'alert-danger'; ?>" data-flash>
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter by Appointment -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Filtrer par créneau</label>
                        <select class="form-select" name="appointment_id" onchange="this.form.submit()">
                            <option value="">Tous les créneaux</option>
                            <?php foreach ($appointments as $apt): ?>
                                <?php
                                $start = new DateTime($apt['start_time']);
                                ?>
                                <option value="<?php echo $apt['id']; ?>" <?php echo $appointmentId == $apt['id'] ? 'selected' : ''; ?>>
                                    <?php echo $start->format('d/m/Y H:i'); ?> - 
                                    <?php echo htmlspecialchars($apt['course_title'] ?? 'Cours', ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($appointmentId): ?>
                        <div class="col-md-6">
                            <a href="teacher_enrollments.php" class="btn btn-outline-secondary">Réinitialiser</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Enrollments List -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <?php if ($selectedAppointment): ?>
                    <?php
                    $start = new DateTime($selectedAppointment['start_time']);
                    $end = new DateTime($selectedAppointment['end_time']);
                    ?>
                    <h2 class="h5 mb-3">
                        Inscriptions pour: <?php echo $start->format('d/m/Y H:i'); ?> - 
                        <?php echo htmlspecialchars($selectedAppointment['course_title'] ?? 'Cours', ENT_QUOTES, 'UTF-8'); ?>
                    </h2>
                <?php else: ?>
                    <h2 class="h5 mb-3">Toutes les inscriptions (<?php echo count($enrollments); ?>)</h2>
                <?php endif; ?>

                <?php if (empty($enrollments)): ?>
                    <p class="text-muted">Aucune inscription trouvée.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Étudiant</th>
                                    <th>Email</th>
                                    <?php if (!$selectedAppointment): ?>
                                        <th>Créneau</th>
                                    <?php endif; ?>
                                    <th>Statut</th>
                                    <th>Présence</th>
                                    <th>Notes</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($enrollments as $enrollment): ?>
                                    <?php
                                    $statusLabels = [
                                        'pending' => ['En attente', 'warning'],
                                        'approved' => ['Approuvé', 'success'],
                                        'rejected' => ['Rejeté', 'danger'],
                                        'attended' => ['Présent', 'info'],
                                        'absent' => ['Absent', 'secondary'],
                                    ];
                                    $statusInfo = $statusLabels[$enrollment['status']] ?? ['Inconnu', 'secondary'];
                                    $attendanceLabels = [
                                        'present' => ['Présent', 'success'],
                                        'absent' => ['Absent', 'danger'],
                                        'pending' => ['En attente', 'secondary'],
                                    ];
                                    $attendanceInfo = $attendanceLabels[$enrollment['attendance_status']] ?? ['En attente', 'secondary'];
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($enrollment['student_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($enrollment['student_email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php if (!$selectedAppointment): ?>
                                            <td>
                                                <?php if (isset($enrollment['start_time'])): ?>
                                                    <?php
                                                    $start = new DateTime($enrollment['start_time']);
                                                    ?>
                                                    <?php echo $start->format('d/m/Y H:i'); ?>
                                                    <?php if ($enrollment['course_title']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($enrollment['course_title'], ENT_QUOTES, 'UTF-8'); ?></small>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                        <td>
                                            <span class="badge bg-<?php echo $statusInfo[1]; ?>">
                                                <?php echo $statusInfo[0]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $attendanceInfo[1]; ?>">
                                                <?php echo $attendanceInfo[0]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($enrollment['notes']): ?>
                                                <small><?php echo htmlspecialchars(substr($enrollment['notes'], 0, 30), ENT_QUOTES, 'UTF-8'); ?>...</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($enrollment['status'] === 'pending'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="approve">
                                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                                        <button class="btn btn-outline-success" type="submit" title="Approuver">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="reject">
                                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                                        <button class="btn btn-outline-danger" type="submit" title="Rejeter">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-info" type="button" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#modal_<?php echo $enrollment['id']; ?>"
                                                        title="Gérer">
                                                    <i class="fas fa-cog"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Modal for managing enrollment -->
                                    <div class="modal fade" id="modal_<?php echo $enrollment['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Gérer l'inscription</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <form method="POST" id="form_<?php echo $enrollment['id']; ?>">
                                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Présence</label>
                                                            <select class="form-select" name="attendance_status">
                                                                <option value="pending" <?php echo $enrollment['attendance_status'] === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                                                <option value="present" <?php echo $enrollment['attendance_status'] === 'present' ? 'selected' : ''; ?>>Présent</option>
                                                                <option value="absent" <?php echo $enrollment['attendance_status'] === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                                            </select>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label">Notes privées</label>
                                                            <textarea class="form-control" name="notes" rows="3"><?php echo htmlspecialchars($enrollment['notes'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                        </div>
                                                    </form>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                    <button type="submit" form="form_<?php echo $enrollment['id']; ?>" 
                                                            name="action" value="mark_attendance" class="btn btn-primary">
                                                        Enregistrer
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php Layout::renderFooter(); ?>

