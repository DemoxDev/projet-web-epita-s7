<?php
echo "DEBUG: Start"; 
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
echo "DEBUG: bootstrap included";

use App\Models\AppointmentModel;

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: login.php');
    exit;
}

$studentId = (int)$_SESSION['user_id'];
$appointmentModel = new AppointmentModel();
echo "DEBUG: model instantiated";

$upcomingAppointments = $appointmentModel->findUpcomingByStudent($studentId, 3);
echo "DEBUG: appointments fetched";

$pageTitle = 'Tableau de bord Étudiant';
include __DIR__ . '/../Includes/header.php';
echo "DEBUG: header included";
die();
?>

<div class="container mt-4">
    <h1 class="mb-4">Tableau de bord</h1>
    <p class="lead">Bonjour <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8'); ?> !</p>

    <div class="row g-4">
        <!-- Upcoming Classes -->
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h2 class="h5 mb-0">Mes prochains cours</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($upcomingAppointments)): ?>
                        <p>Vous n'avez aucun cours à venir.</p>
                    <?php else: ?>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Professeur</th>
                                    <th>Date et heure</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingAppointments as $appointment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($appointment['teacher_name']); ?></td>
                                        <td><?php echo date('d/m/Y à H:i', strtotime($appointment['start_time'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                    <a href="my_schedule.php" class="btn btn-secondary mt-2">Voir tout mon planning</a>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center text-center">
                    <h5 class="card-title">Explorer</h5>
                    <p class="card-text">Trouvez le professeur parfait pour vous.</p>
                    <a href="teachers_list.php" class="btn btn-primary stretched-link">Voir les professeurs</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center text-center">
                    <h5 class="card-title">Mon Planning</h5>
                    <p class="card-text">Consultez tous vos cours passés et à venir.</p>
                    <a href="my_schedule.php" class="btn btn-outline-primary stretched-link">Gérer mon planning</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include __DIR__ . '/../Includes/footer.php';
?>
