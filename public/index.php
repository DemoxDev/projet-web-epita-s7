<?php
declare(strict_types=1);

use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (!empty($_SESSION['user_role'])) {
    $role = $_SESSION['user_role'];
    if ($role === 'admin') {
        header('Location: admin.php');
        exit;
    }
    if ($role === 'teacher') {
        header('Location: teacher_dashboard.php');
        exit;
    }
    if ($role === 'student') {
        header('Location: student_dashboard.php');
        exit;
    }
}

$pageTitle = 'Accueil | Music School';
Layout::renderHeader($pageTitle);
?>
<div class="py-5">
    <div class="row align-items-center">
        <div class="col-lg-6 mb-4 mb-lg-0">
            <h1 class="display-5 fw-bold mb-3">Une plateforme unique pour vos cours de musique</h1>
            <p class="lead text-secondary">Planifiez vos cours, suivez la présence des élèves, échangez avec eux et valorisez votre expertise grâce à des avis vérifiés. Tout est centralisé dans une interface claire, prête pour vos besoins quotidiens et vos clients professionnels.</p>
            <div class="d-flex gap-3 mt-4">
                <a class="btn btn-primary btn-lg" href="register.php">S'inscrire</a>
                <a class="btn btn-outline-secondary btn-lg" href="login.php">Se connecter</a>
            </div>
        </div>
    </div>
</div>
<?php Layout::renderFooter(); ?>
