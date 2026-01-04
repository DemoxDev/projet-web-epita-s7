<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Redirect based on user role
if ($_SESSION['user_role'] === 'teacher') {
    header('Location: teacher_dashboard.php');
    exit;
}

if ($_SESSION['user_role'] === 'student') {
    header('Location: student_dashboard.php');
    exit;
}

// Fallback for any other roles (e.g., admin)
$pageTitle = 'Tableau de bord';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-12">
        <div class="alert alert-info">
            <strong>Bonjour <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur', ENT_QUOTES, 'UTF-8'); ?> !</strong>
            <br>
            Ce tableau de bord servira à afficher les créneaux, les absences et les commentaires. Branchez vos futurs contrôleurs/calendriers ici.
        </div>

        <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
            <div class="mb-3">
                <div class="card border-danger shadow-sm">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="text-danger mb-0">
                                <i class="fas fa-user-shield me-2"></i>Espace Administration
                            </h5>
                            <p class="text-muted mb-0 small">Gérer les utilisateurs et modérer les avis.</p>
                        </div>
                        <a href="admin.php" class="btn btn-danger">Accéder au panel</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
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
<?php
require_once __DIR__ . '/../includes/footer.php';

