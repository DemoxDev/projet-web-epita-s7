<?php
declare(strict_types=1);

use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Redirect teachers to their dashboard
if ($_SESSION['user_role'] === 'teacher') {
    header('Location: teacher_dashboard.php');
    exit;
}

$pageTitle = 'Tableau de bord';
Layout::renderHeader($pageTitle);
?>
<div class="row g-4">
    <div class="col-12">
        <div class="alert alert-info">
            <strong>Bonjour <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8'); ?> !</strong>
            <br>
            Ce tableau de bord servira à afficher les créneaux, les absences et les commentaires. Branchez vos futurs contrôleurs/calendriers ici.
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h2 class="h5">Votre rôle</h2>
                <p class="fs-4 mb-0 text-uppercase text-secondary"><?php echo htmlspecialchars($_SESSION['user_role'], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h2 class="h5">Prochaines étapes</h2>
                <ol class="mb-0">
                    <li>Brancher FullCalendar pour la gestion des créneaux.</li>
                    <li>Créer les modèles Appointment/Review.</li>
                    <li>Ajouter le panneau d'administration pour la modération.</li>
                </ol>
            </div>
        </div>
    </div>
</div>
<?php Layout::renderFooter(); ?>
