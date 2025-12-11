<?php
declare(strict_types=1);

use App\Controllers\MessageController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$teacherId = (int) $_SESSION['user_id'];
$controller = new MessageController();
$message = null;
$isSuccess = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send') {
    [$isSuccess, $message] = $controller->send($_POST, $teacherId);
}

$messages = $controller->getUserMessages($teacherId);
$unreadCount = $controller->getUnreadCount($teacherId);

$pageTitle = 'Messages';
Layout::renderHeader($pageTitle);
?>

<div class="row g-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0">Messages <?php if ($unreadCount > 0): ?><span class="badge bg-warning"><?php echo $unreadCount; ?></span><?php endif; ?></h1>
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

    <!-- Messages List -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Mes messages (<?php echo count($messages); ?>)</h2>
                
                <?php if (empty($messages)): ?>
                    <p class="text-muted">Aucun message.</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($messages as $msg): ?>
                            <?php
                            $date = new DateTime($msg['created_at']);
                            $isFromMe = $msg['sender_id'] == $teacherId;
                            $otherUser = $isFromMe ? $msg['receiver_name'] : $msg['sender_name'];
                            ?>
                            <div class="list-group-item <?php echo !$msg['is_read'] && !$isFromMe ? 'list-group-item-warning' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-1">
                                            <h6 class="mb-0 me-2">
                                                <?php if ($isFromMe): ?>
                                                    <i class="fas fa-arrow-right text-primary me-1"></i>
                                                    À: <?php echo htmlspecialchars($otherUser, ENT_QUOTES, 'UTF-8'); ?>
                                                <?php else: ?>
                                                    <i class="fas fa-arrow-left text-success me-1"></i>
                                                    De: <?php echo htmlspecialchars($otherUser, ENT_QUOTES, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </h6>
                                            <?php if (!$msg['is_read'] && !$isFromMe): ?>
                                                <span class="badge bg-warning">Non lu</span>
                                            <?php endif; ?>
                                            <?php if ($msg['is_announcement']): ?>
                                                <span class="badge bg-info">Annonce</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($msg['subject']): ?>
                                            <strong><?php echo htmlspecialchars($msg['subject'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                        <?php endif; ?>
                                        <p class="mb-1"><?php echo nl2br(htmlspecialchars($msg['content'], ENT_QUOTES, 'UTF-8')); ?></p>
                                        <small class="text-muted"><?php echo $date->format('d/m/Y à H:i'); ?></small>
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

