<?php
declare(strict_types=1);

use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

$pageTitle = 'Accueil | Music School';
Layout::renderHeader($pageTitle);
?>
<div class="py-5">
    <div class="row align-items-center">
        <div class="col-lg-6 mb-4 mb-lg-0">
            <h1 class="display-5 fw-bold mb-3">Plateforme de gestion pour professeurs de musique</h1>
            <p class="lead text-secondary">Organisez vos cours, suivez les absences et recueillez les avis des élèves au sein d'une interface unique. Ce squelette MVC vous permet de démarrer rapidement sans framework lourd.</p>
            <div class="d-flex gap-3 mt-4">
                <a class="btn btn-primary btn-lg" href="register.php">S'inscrire</a>
                <a class="btn btn-outline-secondary btn-lg" href="login.php">Se connecter</a>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h4">Fonctionnalités prévues</h2>
                    <ul class="list-unstyled mt-3 mb-0">
                        <li class="mb-2"><i class="fa-solid fa-calendar-check me-2 text-primary"></i>Calendrier des créneaux prof → élève</li>
                        <li class="mb-2"><i class="fa-solid fa-user-graduate me-2 text-primary"></i>Système d'inscription élève & enseignant</li>
                        <li class="mb-2"><i class="fa-solid fa-ban me-2 text-primary"></i>Signalement des absences en un clic</li>
                        <li class="mb-2"><i class="fa-solid fa-star me-2 text-primary"></i>Notes & commentaires pour les professeurs</li>
                        <li class="mb-2"><i class="fa-solid fa-gavel me-2 text-primary"></i>Panel d'administration pour la modération</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php Layout::renderFooter(); ?>
