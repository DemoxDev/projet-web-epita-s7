<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

// --- SÉCURITÉ ---
// Redirection immédiate si l'utilisateur n'est pas connecté OU n'est pas admin

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}


$controller = new AdminController();
$message = null;
$isSuccess = false;

// --- ACTIONS POST (Suppressions) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Action: Supprimer un avis
    if (isset($_POST['action']) && $_POST['action'] === 'delete_review') {
        $reviewId = (int) ($_POST['review_id'] ?? 0);
        [$isSuccess, $message] = $controller->deleteReview($reviewId);
    }
    // Action: Supprimer un cours
    elseif (isset($_POST['action']) && $_POST['action'] === 'delete_course') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        [$isSuccess, $message] = $controller->deleteCourse($courseId);
    }
    // Action: Supprimer un utilisateur
    elseif (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        // Sécurité : Impossible de se supprimer soi-même
        if ($userId === (int)$_SESSION['user_id']) {
            $isSuccess = false;
            $message = "Impossible de supprimer votre propre compte administrateur.";
        } else {
            [$isSuccess, $message] = $controller->deleteUser($userId);
        }
    }
}

// --- AFFICHAGE & RECHERCHE (GET) ---
$currentView = $_GET['view'] ?? 'reviews'; // Par défaut : onglet avis
$search = trim($_GET['search'] ?? '');

if ($currentView === 'users') {
    $data = $controller->getAllUsers($search);
    $sectionTitle = "Gestion des Utilisateurs";
    $searchPlaceholder = "Rechercher par nom...";
} elseif ($currentView === 'courses') {
    $data = $controller->getAllCourses($search);
    $sectionTitle = "Gestion des Cours";
    $searchPlaceholder = "Titre ou description...";
} else {
    $data = $controller->getAllReviews($search);
    $sectionTitle = "Modération des Avis";
    $searchPlaceholder = "Rechercher dans les commentaires...";
}

$pageTitle = 'Administration';
Layout::renderHeader($pageTitle);
?>

<div class="row g-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Administration</h1>
                <p class="text-secondary mb-0">Panneau de contrôle global</p>
            </div>
        </div>
    </div>

    <div class="col-12">
        <ul class="nav nav-pills">
            <li class="nav-item">
                <a class="nav-link <?php echo $currentView === 'reviews' ? 'active' : 'text-secondary'; ?>" 
                   href="?view=reviews">
                    <i class="fas fa-star me-2"></i>Avis
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentView === 'courses' ? 'active' : 'text-secondary'; ?>" 
                   href="?view=courses">
                    <i class="fas fa-book me-2"></i>Cours
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentView === 'users' ? 'active' : 'text-secondary'; ?>" 
                   href="?view=users">
                    <i class="fas fa-users me-2"></i>Utilisateurs
                </a>
            </li>
        </ul>
    </div>

    <?php if ($message !== null): ?>
        <div class="col-12">
            <div class="alert <?php echo $isSuccess ? 'alert-success' : 'alert-danger'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0"><?php echo $sectionTitle; ?> (<?php echo count($data); ?>)</h5>
                    </div>
                    <div class="col-md-6">
                        <form method="GET" class="d-flex gap-2 justify-content-md-end">
                            <input type="hidden" name="view" value="<?php echo htmlspecialchars($currentView); ?>">
                            
                            <input type="text" name="search" class="form-control form-control-sm" 
                                   style="max-width: 250px;"
                                   placeholder="<?php echo htmlspecialchars($searchPlaceholder); ?>" 
                                   value="<?php echo htmlspecialchars($search); ?>">
                                   
                            <button class="btn btn-sm btn-outline-primary" type="submit" title="Rechercher">
                                <i class="fas fa-search"></i>
                            </button>
                            
                            <?php if (!empty($search)): ?>
                                <a href="?view=<?php echo htmlspecialchars($currentView); ?>" 
                                   class="btn btn-sm btn-outline-secondary" title="Effacer la recherche">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <?php if (empty($data)): ?>
                    <div class="p-4 text-center text-muted">
                        <?php if (!empty($search)): ?>
                            <i class="fas fa-search fa-2x mb-3 text-secondary opacity-50"></i>
                            <p>Aucun résultat trouvé pour "<?php echo htmlspecialchars($search); ?>".</p>
                        <?php else: ?>
                            <p>Aucune donnée disponible.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    
                    <?php if ($currentView === 'reviews'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Date</th>
                                        <th>Auteur (Élève)</th>
                                        <th>Destinataire (Prof)</th>
                                        <th>Note</th>
                                        <th>Commentaire</th>
                                        <th class="text-end pe-3">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data as $review): ?>
                                        <?php $date = new DateTime($review['created_at']); ?>
                                        <tr>
                                            <td class="ps-3 text-nowrap">
                                                <?php echo $date->format('d/m/Y'); ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($review['student_name'] ?? 'Inconnu', ENT_QUOTES, 'UTF-8'); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($review['teacher_name'] ?? 'Inconnu', ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td>
                                                <span class="text-warning fw-bold"><?php echo $review['rating']; ?>/5</span>
                                            </td>
                                            <td style="max-width: 300px;">
                                                <div class="text-truncate" title="<?php echo htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?php echo htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                            </td>
                                            <td class="text-end pe-3">
                                                <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet avis définitivement ?');">
                                                    <input type="hidden" name="action" value="delete_review">
                                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                                    <button class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($currentView === 'courses'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Créé le</th>
                                        <th>Titre</th>
                                        <th>Description</th>
                                        <th>Professeur</th>
                                        <th>Niveau</th>
                                        <th>Prix</th>
                                        <th class="text-end pe-3">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data as $course): ?>
                                        <?php $date = new DateTime($course['created_at']); ?>
                                        <tr>
                                            <td class="ps-3 text-nowrap">
                                                <?php echo $date->format('d/m/Y'); ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <?php if (!$course['is_published']): ?>
                                                    <span class="badge bg-secondary ms-1">Brouillon</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="max-width: 250px;">
                                                <small class="text-muted">
                                                    <?php
                                                    $desc = $course['description'] ?? '';
                                                    echo htmlspecialchars(mb_strimwidth($desc, 0, 50, "..."), ENT_QUOTES, 'UTF-8');
                                                    ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($course['teacher_name'] ?? 'Inconnu', ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td>
                                                <?php echo ucfirst($course['level']); ?>
                                            </td>
                                            <td>
                                                <?php echo number_format((float)$course['price'], 2); ?>€
                                            </td>
                                            <td class="text-end pe-3">
                                                <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce cours ?\nAttention : Cela détachera les rendez-vous existants de ce cours.');">
                                                    <input type="hidden" name="action" value="delete_course">
                                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                    <button class="btn btn-sm btn-outline-danger" title="Supprimer le cours">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($currentView === 'users'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Inscription</th>
                                        <th>Nom</th>
                                        <th>Email</th>
                                        <th>Rôle</th>
                                        <th class="text-end pe-3">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data as $user): ?>
                                        <?php $date = new DateTime($user['created_at']); ?>
                                        <tr>
                                            <td class="ps-3 text-nowrap">
                                                <?php echo $date->format('d/m/Y'); ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td>
                                                <?php if ($user['role'] === 'admin'): ?>
                                                    <span class="badge bg-dark">Admin</span>
                                                <?php elseif ($user['role'] === 'teacher'): ?>
                                                    <span class="badge bg-info">Professeur</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Élève</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-3">
                                                <?php if ($user['role'] !== 'admin'): ?>
                                                    <form method="POST" onsubmit="return confirm('ATTENTION : Supprimer cet utilisateur enverra un mail de notification et effacera toutes ses données. Continuer ?');">
                                                        <input type="hidden" name="action" value="delete_user">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <button class="btn btn-sm btn-outline-danger" title="Supprimer et notifier">
                                                            <i class="fas fa-user-times"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-outline-secondary" disabled title="Impossible de supprimer un admin ici">
                                                        <i class="fas fa-lock"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php Layout::renderFooter(); ?>
