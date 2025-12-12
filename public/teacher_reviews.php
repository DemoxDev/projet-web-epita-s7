<?php
declare(strict_types=1);

use App\Controllers\ReviewController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$teacherId = (int) $_SESSION['user_id'];
$controller = new ReviewController();
$message = null;
$isSuccess = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_response') {
    [$isSuccess, $message] = $controller->addResponse(
        (int) ($_POST['review_id'] ?? 0),
        $teacherId,
        $_POST['response'] ?? ''
    );
}

$reviews = $controller->getTeacherReviews($teacherId);
$stats = $controller->getStats($teacherId);

$pageTitle = 'Avis des élèves';
Layout::renderHeader($pageTitle);
?>

<div class="row g-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0">Avis des élèves</h1>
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

    <!-- Stats Summary -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-4">
                        <h2 class="display-4 mb-0"><?php echo number_format((float) $stats['average'], 1); ?></h2>
                        <p class="text-muted mb-0">Note moyenne</p>
                        <div class="mt-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= round($stats['average']) ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <h2 class="display-4 mb-0"><?php echo $stats['count']; ?></h2>
                        <p class="text-muted mb-0">Total d'avis</p>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex flex-column align-items-center">
                            <?php foreach ($stats['distribution'] as $dist): ?>
                                <div class="d-flex align-items-center mb-2 w-100">
                                    <small class="me-2" style="width: 30px;"><?php echo $dist['rating']; ?>★</small>
                                    <div class="progress flex-grow-1" style="height: 20px;">
                                        <div class="progress-bar" role="progressbar" 
                                             style="width: <?php echo $stats['count'] > 0 ? ($dist['count'] / $stats['count'] * 100) : 0; ?>%">
                                            <?php echo $dist['count']; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reviews List -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Tous les avis (<?php echo count($reviews); ?>)</h2>
                
                <?php if (empty($reviews)): ?>
                    <p class="text-muted">Aucun avis pour le moment.</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($reviews as $review): ?>
                            <?php
                            $date = new DateTime($review['created_at']);
                            ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($review['student_name'], ENT_QUOTES, 'UTF-8'); ?></h6>
                                        <small class="text-muted"><?php echo $date->format('d/m/Y à H:i'); ?></small>
                                    </div>
                                    <div>
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8')); ?></p>
                                
                                <?php if ($review['teacher_response']): ?>
                                    <div class="alert alert-info mb-0">
                                        <strong>Votre réponse:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($review['teacher_response'], ENT_QUOTES, 'UTF-8')); ?>
                                    </div>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            type="button" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#responseModal_<?php echo $review['id']; ?>">
                                        Répondre
                                    </button>
                                <?php endif; ?>
                            </div>

                            <!-- Response Modal -->
                            <div class="modal fade" id="responseModal_<?php echo $review['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Répondre à l'avis</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="action" value="add_response">
                                                <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">Votre réponse</label>
                                                    <textarea class="form-control" name="response" rows="4" required></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                <button type="submit" class="btn btn-primary">Envoyer la réponse</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php Layout::renderFooter(); ?>

