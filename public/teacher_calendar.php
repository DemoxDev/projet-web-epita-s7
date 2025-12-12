<?php
declare(strict_types=1);

use App\Controllers\AppointmentController;
use App\Controllers\CourseController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$teacherId = (int) $_SESSION['user_id'];
$appointmentController = new AppointmentController();
$courseController = new CourseController();
$message = null;
$isSuccess = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                [$isSuccess, $message] = $appointmentController->create($_POST, $teacherId);
                break;
            case 'cancel':
                [$isSuccess, $message] = $appointmentController->cancel(
                    (int) ($_POST['appointment_id'] ?? 0),
                    $teacherId
                );
                break;
            case 'delete':
                [$isSuccess, $message] = $appointmentController->delete(
                    (int) ($_POST['appointment_id'] ?? 0),
                    $teacherId
                );
                break;
        }
    }
}

$appointments = $appointmentController->getTeacherAppointments($teacherId);
$courses = $courseController->getTeacherCourses($teacherId, true);
$filterStatus = $_GET['status'] ?? null;
$filterCourse = isset($_GET['course_id']) ? (int) $_GET['course_id'] : null;

if ($filterStatus) {
    $appointments = array_filter($appointments, fn($a) => $a['status'] === $filterStatus);
}
if ($filterCourse) {
    $appointments = array_filter($appointments, fn($a) => $a['course_id'] == $filterCourse);
}

$pageTitle = 'Calendrier - Créneaux';
Layout::renderHeader($pageTitle);
?>

<div class="row g-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0">Calendrier - Créneaux</h1>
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

    <!-- Create Appointment Form -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Créer un créneau</h2>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="action" value="create">

                    <div class="col-12">
                        <label class="form-label">Cours (optionnel)</label>
                        <select class="form-select" name="course_id">
                            <option value="">Aucun cours spécifique</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Date et heure de début *</label>
                        <input class="form-control" type="datetime-local" name="start_time" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Date et heure de fin *</label>
                        <input class="form-control" type="datetime-local" name="end_time" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Nombre max d'étudiants (optionnel)</label>
                        <input class="form-control" type="number" name="max_students" min="1"
                               placeholder="Laisser vide pour illimité">
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary w-100" type="submit">Créer le créneau</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Filters -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Filtres</h2>
                <form method="GET" class="row g-2">
                    <div class="col-12">
                        <label class="form-label">Statut</label>
                        <select class="form-select" name="status" onchange="this.form.submit()">
                            <option value="">Tous</option>
                            <option value="open" <?php echo $filterStatus === 'open' ? 'selected' : ''; ?>>Libre</option>
                            <option value="booked" <?php echo $filterStatus === 'booked' ? 'selected' : ''; ?>>Réservé</option>
                            <option value="cancelled" <?php echo $filterStatus === 'cancelled' ? 'selected' : ''; ?>>Annulé</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Cours</label>
                        <select class="form-select" name="course_id" onchange="this.form.submit()">
                            <option value="">Tous</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>" <?php echo $filterCourse == $course['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($filterStatus || $filterCourse): ?>
                        <div class="col-12">
                            <a href="teacher_calendar.php" class="btn btn-outline-secondary w-100">Réinitialiser</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Appointments List -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Mes créneaux (<?php echo count($appointments); ?>)</h2>
                
                <?php if (empty($appointments)): ?>
                    <p class="text-muted">Aucun créneau trouvé.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date/Heure</th>
                                    <th>Cours</th>
                                    <th>Statut</th>
                                    <th>Inscrits</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $apt): ?>
                                    <?php
                                    $start = new DateTime($apt['start_time']);
                                    $end = new DateTime($apt['end_time']);
                                    $statusLabels = [
                                        'open' => ['Libre', 'success'],
                                        'booked' => ['Réservé', 'info'],
                                        'cancelled' => ['Annulé', 'secondary'],
                                        'absent' => ['Absent', 'warning'],
                                    ];
                                    $statusInfo = $statusLabels[$apt['status']] ?? ['Inconnu', 'secondary'];
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $start->format('d/m/Y'); ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo $start->format('H:i'); ?> - <?php echo $end->format('H:i'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($apt['course_title']): ?>
                                                <?php echo htmlspecialchars($apt['course_title'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $statusInfo[1]; ?>">
                                                <?php echo $statusInfo[0]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $apt['enrolled_count'] ?? 0; ?>
                                            <?php if ($apt['max_students']): ?>
                                                / <?php echo $apt['max_students']; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="teacher_enrollments.php?appointment_id=<?php echo $apt['id']; ?>" 
                                                   class="btn btn-outline-info" title="Voir les inscriptions">
                                                    <i class="fas fa-users"></i>
                                                </a>
                                                <?php if ($apt['status'] === 'open' || $apt['status'] === 'booked'): ?>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Annuler ce créneau ?');">
                                                        <input type="hidden" name="action" value="cancel">
                                                        <input type="hidden" name="appointment_id" value="<?php echo $apt['id']; ?>">
                                                        <button class="btn btn-outline-warning" type="submit" title="Annuler">
                                                            <i class="fas fa-ban"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($apt['status'] === 'open'): ?>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer ce créneau ?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="appointment_id" value="<?php echo $apt['id']; ?>">
                                                        <button class="btn btn-outline-danger" type="submit" title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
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

