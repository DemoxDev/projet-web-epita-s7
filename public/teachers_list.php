<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../bootstrap.php';

use App\Models\UserModel;
use App\Includes\Layout;

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userModel = new UserModel();
$teachers = $userModel->findByRole('teacher');

$pageTitle = 'Nos professeurs';
Layout::renderHeader($pageTitle);
?>

<div class="container mt-5">
    <h1 class="mb-4">Nos professeurs</h1>
    <div class="row">
        <?php if (empty($teachers)): ?>
            <div class="col">
                <p>Aucun professeur disponible pour le moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($teachers as $teacher): ?>
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($teacher['name']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars(substr($teacher['bio'] ?? '', 0, 100)) . '...'; ?></p>
                            <a href="teacher_profile.php?id=<?php echo $teacher['id']; ?>" class="btn btn-primary">Voir le profil</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php
Layout::renderFooter();
?>
