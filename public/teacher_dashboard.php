<?php
declare(strict_types=1);

use App\Controllers\AppointmentController;
use App\Controllers\CourseController;
use App\Controllers\EnrollmentController;
use App\Controllers\MessageController;
use App\Controllers\ReviewController;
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
$enrollmentController = new EnrollmentController();
$messageController = new MessageController();
$reviewController = new ReviewController();

// Get stats
$appointmentStats = $appointmentController->getStats($teacherId);
$upcomingAppointments = $appointmentController->getUpcoming($teacherId, 5);
$courses = $courseController->getTeacherCourses($teacherId, true);
$pendingEnrollments = $enrollmentController->getPendingCount($teacherId);
$unreadMessages = $messageController->getUnreadCount($teacherId);
$reviewStats = $reviewController->getStats($teacherId);

$pageTitle = 'Tableau de bord - Professeur';
Layout::renderHeader($pageTitle);
?>

<div class="row g-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Bonjour <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Professeur', ENT_QUOTES, 'UTF-8'); ?> !</h1>
        <p class="text-muted">Vue d'ensemble de votre activité</p>
    </div>

    <!-- Stats Cards -->
    <div class="col-md-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-calendar-check fa-2x text-primary"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Créneaux à venir</h6>
                        <h3 class="mb-0"><?php echo $appointmentStats['upcoming_count'] ?? 0; ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-users fa-2x text-info"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Inscriptions en attente</h6>
                        <h3 class="mb-0"><?php echo $pendingEnrollments; ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-envelope fa-2x text-warning"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Messages non lus</h6>
                        <h3 class="mb-0"><?php echo $unreadMessages; ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-star fa-2x text-success"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Note moyenne</h6>
                        <h3 class="mb-0"><?php echo number_format((float) ($reviewStats['average'] ?? 0), 1); ?>/5</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Actions rapides</h2>
                <div class="d-flex flex-wrap gap-2">
                    <a href="teacher_courses.php" class="btn btn-primary">
                        <i class="fas fa-book me-2"></i>Gérer mes cours
                    </a>
                    <a href="teacher_calendar.php" class="btn btn-success">
                        <i class="fas fa-calendar me-2"></i>Créer un créneau
                    </a>
                    <a href="teacher_enrollments.php" class="btn btn-info">
                        <i class="fas fa-user-check me-2"></i>Inscriptions
                    </a>
                    <a href="teacher_reviews.php" class="btn btn-warning">
                        <i class="fas fa-star me-2"></i>Avis des élèves
                    </a>
                    <a href="teacher_messages.php" class="btn btn-secondary">
                        <i class="fas fa-comments me-2"></i>Messages
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Appointments -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Prochains créneaux</h2>
                <?php if (empty($upcomingAppointments)): ?>
                    <p class="text-muted">Aucun créneau à venir.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcomingAppointments as $apt): ?>
                            <?php
                            $start = new DateTime($apt['start_time']);
                            $end = new DateTime($apt['end_time']);
                            ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($apt['course_title'] ?? 'Cours', ENT_QUOTES, 'UTF-8'); ?></h6>
                                        <small class="text-muted">
                                            <?php echo $start->format('d/m/Y à H:i'); ?> - <?php echo $end->format('H:i'); ?>
                                        </small>
                                    </div>
                                    <span class="badge bg-<?php echo $apt['status'] === 'booked' ? 'info' : 'success'; ?>">
                                        <?php echo $apt['status'] === 'booked' ? 'Réservé' : 'Libre'; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-3">
                        <a href="teacher_calendar.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Courses Overview -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Mes cours (<?php echo count($courses); ?>)</h2>
                <?php if (empty($courses)): ?>
                    <p class="text-muted">Aucun cours créé.</p>
                    <a href="teacher_courses.php" class="btn btn-primary btn-sm">Créer mon premier cours</a>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach (array_slice($courses, 0, 5) as $course): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8'); ?></h6>
                                        <small class="text-muted">
                                            <?php echo ucfirst($course['level']); ?> - 
                                            <?php echo $course['duration']; ?>min - 
                                            <?php echo number_format((float) $course['price'], 2); ?>€
                                        </small>
                                    </div>
                                    <span class="badge bg-<?php echo $course['is_published'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $course['is_published'] ? 'Publié' : 'Brouillon'; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-3">
                        <a href="teacher_courses.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Reviews Summary -->
    <?php if ($reviewStats['count'] > 0): ?>
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Avis des élèves</h2>
                <div class="row">
                    <div class="col-md-4 text-center">
                        <h2 class="display-4 mb-0"><?php echo number_format((float) $reviewStats['average'], 1); ?></h2>
                        <div class="mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= round($reviewStats['average']) ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-muted mb-0"><?php echo $reviewStats['count']; ?> avis</p>
                    </div>
                    <div class="col-md-8">
                        <div class="d-flex align-items-center gap-3">
                            <?php foreach ($reviewStats['distribution'] as $dist): ?>
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center mb-1">
                                        <small class="me-2"><?php echo $dist['rating']; ?>★</small>
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $reviewStats['count'] > 0 ? ($dist['count'] / $reviewStats['count'] * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="teacher_reviews.php" class="btn btn-sm btn-outline-primary">Voir tous les avis</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php Layout::renderFooter(); ?>

