<?php
require_once __DIR__ . '/../bootstrap.php';

use App\Models\UserModel;

$userModel = new UserModel();
$teachers = $userModel->findByRole('teacher');

$pageTitle = 'Nos professeurs';
include __DIR__ . '/../Includes/header.php';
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
include __DIR__ . '/../Includes/footer.php';
?>
